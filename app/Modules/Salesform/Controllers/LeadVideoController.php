<?php

namespace Modules\Salesform\Controllers;

use App\Services\DocAccessService;
use App\Services\VideoLibraryService;

class LeadVideoController extends SalesformController
{
    public function create(int $leadId, string $mode)
    {
        $sourceType = $this->normalizeMode($mode);
        $docTypes = $this->allowedUploadDocTypes((int) user_id());

        $this->data['pageTitle'] = ucfirst($sourceType) . ' Video for Lead #' . $leadId;
        $this->data['routeBase'] = 'salesform-video';
        $this->data['sourceType'] = $sourceType;
        $this->data['showDownload'] = false;
        $this->data['leadMode'] = true;
        $this->data['leadId'] = $leadId;
        $this->data['docTypes'] = $docTypes;

        return view('\Modules\VideoLibrary\Views\workspace', $this->data);
    }

    public function save()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $leadId = (int) $this->request->getPost('lead_id');
        $docType = (int) $this->request->getPost('doc_type');
        $access = new DocAccessService($this->db);
        if (!$leadId || !$docType || !$access->canUpload($docType, (int) user_id())) {
            return $this->response->setJSON([
                'error' => 'Yes',
                'message' => 'You do not have permission to upload this lead video.',
            ]);
        }

        $service = new VideoLibraryService($this->db, service('s3'));
        return $this->response->setJSON($service->saveLeadVideo([
            'lead_id' => $leadId,
            'doc_type' => $docType,
            'title' => (string) $this->request->getPost('title'),
            'description' => (string) $this->request->getPost('description'),
            'source_type' => $this->normalizeMode((string) $this->request->getPost('source_type')),
        ], $this->request->getFile('video_file'), (int) user_id()));
    }

    protected function allowedUploadDocTypes(int $userId): array
    {
        $allDocTypes = $this->opt->getDocCategory() ?? [];
        $access = new DocAccessService($this->db);
        $allowed = [];

        foreach ($allDocTypes as $row) {
            $id = (int) ($row['id'] ?? 0);
            if (!$id || (int) ($row['status'] ?? 1) !== 1) {
                continue;
            }
            if ($access->canUpload($id, $userId)) {
                $allowed[] = $row;
            }
        }

        return $allowed;
    }

    protected function normalizeMode(string $mode): string
    {
        return in_array($mode, ['webcam', 'upload', 'screen'], true) ? $mode : 'upload';
    }
}
