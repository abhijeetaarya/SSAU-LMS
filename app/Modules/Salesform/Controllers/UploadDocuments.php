<?php

namespace Modules\Salesform\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Salesform\Models\LeadFileModel;
use App\Services\DocAccessService;
use App\Services\LeadDocumentService;
use App\Services\S3Service;

class UploadDocuments extends SalesformController
{

	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
    }
	
    protected function service(): LeadDocumentService
    {
        return new LeadDocumentService(
            $this->db,
            new LeadFileModel(),
            new DocAccessService($this->db),
            service('s3')
        );
    }
	
	public function upload_form()
	{
		if ($resp = $this->isAjaxCall()) {
			return $resp;
		}

		$leadId = (int) $this->request->getPost('lead_id');
		if (!$leadId) {
			return $this->jsonResponse([
				'error'   => 'Yes',
				'message' => 'Missing lead_id',
			]);
		}
		
		$docType = (int)($this->request->getPost('doc_type') ?? 0);
		$this->data['defaultDocType'] = $docType;
		
		$allDocTypes = $this->opt->getDocCategory();
		
		$access = new \App\Services\DocAccessService($this->db);

		$allowedDocTypes = [];
		foreach ($allDocTypes as $row) {
			$id = (int)($row['id'] ?? 0);
			if (!$id) continue;
			
			if (isset($row['status']) && (int)$row['status'] !== 1) {
				continue;
			}

			if ($access->canUpload($id, user_id())) {
				$allowedDocTypes[] = $row;
			}
		}

		$this->data['lead_id']   = $leadId;
		$this->data['arDocType'] = $allowedDocTypes;

		return view("\Modules\Salesform\Views\partial\upload_document_form", $this->data);
	}
	
	public function upload_files()
	{
		$document_type = (int) $this->request->getPost('document_type');
		$lead_id       = (int) $this->request->getPost('lead_id');

		$final_result = [];

		if (!$lead_id || !$document_type) {
			return $this->response->setJSON([[
				'error' => 'Yes',
				'msg'   => 'Missing lead_id or document_type',
			]]);
		}

		// Permission check
		$docAccess = new \App\Services\DocAccessService($this->db);
		if (!$docAccess->canUpload($document_type, user_id())) {
			return $this->response->setJSON([[
				'error' => 'Yes',
				'msg'   => 'You do not have permission to upload for this document type.',
			]]);
		}

		$files = $this->request->getFileMultiple('fileuploads');
		if (empty($files)) {
			return $this->response->setJSON([[
				'error' => 'Yes',
				'msg'   => 'Please select file to upload',
			]]);
		}

		$s3 = service('s3');

		// Local folder (if you need it for any temp usage / consistency)
		$upload_folder = 'uploads/document/' . $lead_id;
		$filePath      = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . $upload_folder;
		if (!is_dir($filePath)) {
			mkdir($filePath, 0755, true);
		}

		// S3 base folder
		$baseKey = 'uploads/document/' . $lead_id;

		$leadFileModel = new LeadFileModel();

		foreach ($files as $file) {

			if (!$file || !$file->isValid()) {
				$final_result[] = [
					'error' => 'Yes',
					'msg'   => 'Invalid file.',
				];
				continue;
			}

			// Use ORIGINAL client filename (Screenshot-2025.png)
			$origName = (string) $file->getClientName();
			$origName = trim($origName);

			// Extract filename/ext safely
			$origBase = pathinfo($origName, PATHINFO_FILENAME);
			$origExt  = strtolower((string) pathinfo($origName, PATHINFO_EXTENSION));

			// Fallback to CI extension if needed
			if ($origExt === '') {
				$origExt = strtolower((string) $file->getClientExtension());
			}

			// Sanitize base: keep letters/numbers/_/-/space only
			$safeBase = preg_replace('/[^a-zA-Z0-9\-\_\s]/', '', $origBase);
			$safeBase = trim(preg_replace('/\s+/', ' ', $safeBase));
			$safeBase = str_replace(' ', '_', $safeBase);

			if ($safeBase === '') {
				$safeBase = 'doc';
			}

			// Final desired filename (NO timestamp/random)
			$finalName = $safeBase . ($origExt ? '.' . $origExt : '');

			// Prevent overwriting: if same filename already exists for this lead, auto-suffix _2, _3...
			$baseNoExt = pathinfo($finalName, PATHINFO_FILENAME);
			$finalExt  = pathinfo($finalName, PATHINFO_EXTENSION);

			$candidate = $finalName;
			$counter   = 1;

			while (
				$leadFileModel
					->where('lead_id', $lead_id)
					->where('filename', $candidate)
					->countAllResults() > 0
			) {
				$counter++;
				$candidate = $baseNoExt . '_' . $counter . ($finalExt ? '.' . $finalExt : '');
			}

			$finalName = $candidate;

			// S3 key => uploads/document/{lead_id}/{finalName}
			$s3Key = rtrim($baseKey, '/') . '/' . $finalName;

			$tmpPath = $file->getTempName();

			$uploaded = $s3->upload_file_aws_s3([
				'file'         => $tmpPath,
				's3_key'       => $s3Key,         // MUST be respected by S3Service
				'upload_folder'=> $upload_folder, // kept for backward compatibility
				'contentType'  => $file->getClientMimeType(),
			]);

			if (($uploaded['error'] ?? 'Yes') !== 'No') {
				$final_result[] = [
					'error' => 'Yes',
					'msg'   => $uploaded['msg'] ?? $uploaded['message'] ?? 'Upload failed.',
				];
				continue;
			}

			$fileUrl = $uploaded['file_url'] ?? $uploaded['url'] ?? $s3->publicUrl($s3Key);

			$this->db->transBegin();

			try {
				$leadFileModel->insert([
					'lead_id'     => $lead_id,
					'doc_type'    => $document_type,
					'filename'    => $finalName,
					'filetype'    => $origExt ?: '',
					'filepath'    => $s3Key,
					'fileurl'     => $fileUrl,
					'uploaded_by' => user_id(),
					'status'      => 1,
				]);

				if ($this->db->transStatus() === false) {
					$this->db->transRollback();

					// Remove from S3 if DB failed
					$s3->delete_file_aws_s3(['s3_key' => $s3Key]);

					$final_result[] = [
						'error' => 'Yes',
						'msg'   => 'Database error while saving file.',
					];
					continue;
				}

				$this->db->transCommit();

				$final_result[] = [
					'error' => 'No',
					'msg'   => $finalName . ' uploaded successfully',
				];

			} catch (\Throwable $e) {
				$this->db->transRollback();

				// Remove from S3 if exception occurred
				$s3->delete_file_aws_s3(['s3_key' => $s3Key]);

				$final_result[] = [
					'error' => 'Yes',
					'msg'   => 'Upload saved failed: ' . $e->getMessage(),
				];
			}
		}

		return $this->response->setJSON($final_result);
	}

	protected function docTypeSlug(int $docTypeId): string
	{
		
		$all = $this->opt->getDocCategory() ?? [];
		foreach ($all as $r) {
			if ((int)($r['id'] ?? 0) === $docTypeId) {
				$name = (string)($r['name'] ?? 'document');
				$slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $name), '_'));
				return $slug ?: 'document';
			}
		}
		return 'document';
	}
	
	
    public function delete_files()
    {
        $leadId = (int)$this->request->getPost('lead_id');
        $ids    = (array)$this->request->getPost('selecetd_files'); // your JS uses this typo key
        $ids    = array_values(array_filter(array_map('intval', $ids)));

        return $this->response->setJSON(
            $this->service()->deleteFiles($leadId, (int)user_id(), $ids)
        );
    }

    public function rename_file()
    {
        $leadId  = (int)$this->request->getPost('lead_id');
        $docId   = (int)$this->request->getPost('fid'); // your JS sends fid
        $newName = (string)$this->request->getPost('file_name');

        return $this->response->setJSON(
            $this->service()->renameFile($leadId, (int)user_id(), $docId, $newName)
        );
    }

    public function update_file_type()
    {
        $leadId  = (int)$this->request->getPost('lead_id');
        $docType = (int)$this->request->getPost('doc_type');

        // Your JS sometimes sends fid as array or single. Normalize:
        $fid = $this->request->getPost('fid');
        $ids = is_array($fid) ? $fid : [$fid];
        $ids = array_values(array_filter(array_map('intval', $ids)));

        return $this->response->setJSON(
            $this->service()->updateDocType($leadId, (int)user_id(), $ids, $docType)
        );
    }

    public function share_with_customer()
    {
        $leadId = (int)$this->request->getPost('lead_id');
        $ids    = (array)$this->request->getPost('selecetd_files'); // your JS key
        $ids    = array_values(array_filter(array_map('intval', $ids)));

        return $this->response->setJSON(
            $this->service()->shareWithCustomer($leadId, (int)user_id(), $ids)
        );
    }
	
	
	
}
