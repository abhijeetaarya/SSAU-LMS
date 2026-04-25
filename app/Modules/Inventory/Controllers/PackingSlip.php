<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\PackingSlipModel;
use Modules\Inventory\Config\InventoryPermissions as Perm;

class PackingSlip extends BaseInventory
{
    protected PackingSlipModel $slipModel;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->slipModel = new PackingSlipModel();
    }

    public function index(int $leadId)
    {
        if ($denied = $this->requirePermission(Perm::PACKINGSLIP_VIEW)) return $denied;

        $this->data['title']         = 'Packing Slip';
        $this->data['invActivePage'] = 'allocated';
        $this->data['leadId']        = $leadId;
        $this->data['user_role']     = $this->userGroupId;
        $this->data['user_name']     = $this->userName;

        $context = $this->slipModel->getPackingSlipContext($leadId);
        $this->data = array_merge($this->data, $context);

        return view('\Modules\Inventory\Views\packingslip\form', $this->data);
    }

    public function saveData()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');

        $post   = $this->request->getPost();
        $leadId = (int) ($post['lead_id'] ?? 0);

        if (! $leadId) {
            return $this->jsonError('Invalid lead ID.');
        }

        $this->slipModel->saveFormData($leadId, [
            'packed_by'   => $post['packed_by'] ?? '',
            'received_by' => $post['received_by'] ?? '',
        ]);

        return $this->jsonSuccess('Data saved.');
    }

    public function saveSignature()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');

        $post     = $this->request->getPost();
        $leadId   = (int) ($post['lead_id'] ?? 0);
        $signFrom = $post['sign_from'] ?? '';
        $signData = $post['sign'] ?? '';
        $signName = $post['sign_name'] ?? '';

        if (! $leadId || ! in_array($signFrom, ['packed_by', 'received_by'])) {
            return $this->jsonError('Invalid request.');
        }

        if (empty($signData)) {
            return $this->jsonError('No signature data provided.');
        }

        // Decode base64 and save to local storage
        $imageData = explode(',', $signData, 2);
        $decoded   = base64_decode($imageData[1] ?? $imageData[0]);

        if (! $decoded) {
            return $this->jsonError('Invalid signature data.');
        }

        $uploadDir = WRITEPATH . 'uploads/packing_slip_signatures/' . $leadId;
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = $signFrom . '_' . time() . '.png';
        $filepath = $uploadDir . '/' . $filename;
        file_put_contents($filepath, $decoded);

        $fileUrl = 'uploads/packing_slip_signatures/' . $leadId . '/' . $filename;

        $this->slipModel->saveSignature($leadId, $signFrom, $fileUrl, $signName);

        $this->auditLog('signature_save', 'packing_slip', $leadId, [
            'metadata' => ['type' => $signFrom, 'name' => $signName],
        ]);

        return $this->jsonSuccess('Signature saved.');
    }

    public function uploadFiles()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');

        $leadId = (int) $this->request->getPost('lead_id');
        if (! $leadId) {
            return $this->jsonError('Invalid lead ID.');
        }

        $files = $this->request->getFileMultiple('files');
        if (empty($files) || ! $files[0]->isValid()) {
            return $this->jsonError('No valid files uploaded.');
        }

        $uploadPath = WRITEPATH . 'uploads/packing_slip_files/' . $leadId;
        if (! is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $db = $this->db;
        $uploaded = 0;

        foreach ($files as $file) {
            if (! $file->isValid() || $file->hasMoved()) continue;

            $safeName = $file->getRandomName();
            $file->move($uploadPath, $safeName);

            $fileUrl = 'uploads/packing_slip_files/' . $leadId . '/' . $safeName;

            $db->table('tbl_stock_packing_slip_files')->insert([
                'lead_id'     => $leadId,
                'filename'    => $file->getClientName(),
                'filepath'    => $uploadPath . '/' . $safeName,
                'fileurl'     => $fileUrl,
                'file_size'   => $file->getSize(),
                'mime_type'   => $file->getClientMimeType(),
                'uploaded_by' => $this->userId,
                'uploaded_on' => date('Y-m-d H:i:s'),
            ]);
            $uploaded++;
        }

        if ($uploaded === 0) {
            return $this->jsonError('No files were uploaded.');
        }

        return $this->jsonSuccess($uploaded . ' file(s) uploaded.');
    }

    public function deleteFile(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');

        $file = $this->db->table('tbl_stock_packing_slip_files')
            ->where('id', $id)
            ->get()->getRowArray();

        if (! $file) {
            return $this->jsonError('File not found.');
        }

        // Delete physical file if exists
        if (! empty($file['filepath']) && is_file($file['filepath'])) {
            @unlink($file['filepath']);
        }

        $this->db->table('tbl_stock_packing_slip_files')
            ->where('id', $id)
            ->delete();

        return $this->jsonSuccess('File deleted.');
    }

    public function generate(int $leadId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::PACKINGSLIP_GENERATE)) return $denied;

        // Verify signatures exist
        $slipData = $this->slipModel->where('lead_id', $leadId)->first();
        if (! $slipData || empty($slipData['packed_by_sign']) || empty($slipData['received_by_sign'])) {
            return $this->jsonError('Both signatures are required before generating.');
        }

        // Mark new assignments as slip_generated
        $this->db->table('tbl_stock_assignments')
            ->where('lead_id', $leadId)
            ->where('slip_generated', 0)
            ->update([
                'slip_generated'    => 1,
                'released_on'       => date('Y-m-d'),
                'packed_by'         => $slipData['packed_by'] ?? '',
                'received_by'       => $slipData['received_by'] ?? '',
                'released_datetime' => date('Y-m-d H:i:s'),
            ]);

        // Update slip status
        $this->slipModel->update($slipData['id'], [
            'status'       => 'generated',
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $this->userId,
        ]);

        $this->auditLog('packing_slip_generate', 'packing_slip', $leadId);

        return $this->jsonSuccess('Packing slip generated successfully.', [
            'redirect' => site_url('inventory/packingslip/' . $leadId),
        ]);
    }

    public function signatureModal()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');

        $this->data['lead_id']   = (int) ($this->request->getPost('lead_id') ?: $this->request->getGet('lead_id'));
        $this->data['sign_from'] = $this->request->getPost('sign_from') ?: $this->request->getGet('sign_from');

        return view('\Modules\Inventory\Views\packingslip\signature_pad', $this->data);
    }
}
