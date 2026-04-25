<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Modules\Salesform\Models\LeadFileModel;

class LeadDocumentService
{
    protected BaseConnection $db;
    protected LeadFileModel $model;
    protected DocAccessService $access;
    protected S3Service $s3;

    public function __construct(
        BaseConnection $db,
        LeadFileModel $model,
        DocAccessService $access,
        S3Service $s3
    ) {
        $this->db     = $db;
        $this->model  = $model;
        $this->access = $access;
        $this->s3     = $s3;
    }

    public function allowedDocTypesForUser(int $userId, array $allDocTypeIds): array
    {
        $allowed = [];
        foreach ($allDocTypeIds as $catId) {
            if ($this->access->canView((int)$catId, $userId)) {
                $allowed[] = (int)$catId;
            }
        }
        return $allowed;
    }

    public function listLeadFiles(int $leadId, int $userId, array $allDocTypeIds): array
    {
        $allowedTypes = $this->allowedDocTypesForUser($userId, $allDocTypeIds);
        return $this->model->listForLead($leadId, $allowedTypes);
    }

    public function deleteFiles(int $leadId, int $userId, array $ids): array
    {
        $rows = $this->model->byIdsForLead($leadId, $ids);
        if (!$rows) return ['error' => 'Yes', 'msg' => 'No files found.'];

        // permission
        foreach ($rows as $r) {
            $catId = (int)($r['doc_type'] ?? 0);
            if ($catId && !$this->access->canDelete($catId, $userId)) {
                return ['error' => 'Yes', 'msg' => 'No delete access for one or more selected files.'];
            }
        }

        $this->db->transBegin();

        foreach ($rows as $r) {
            $key = (string)($r['filepath'] ?? '');
            if ($key !== '') {
                $this->s3->delete_file_aws_s3(['s3_key' => $key]);
            }

            // soft delete using status
            $this->model->update((int)$r['id'], ['status' => 0]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['error' => 'Yes', 'msg' => 'Database error while deleting files.'];
        }

        $this->db->transCommit();
        return ['error' => 'No', 'msg' => 'Selected files deleted successfully.'];
    }

    public function renameFile(int $leadId, int $userId, int $id, string $newBaseName): array
	{
		$row = $this->model->where(['id' => $id, 'lead_id' => $leadId, 'status' => 1])->first();
		if (!$row) return ['error' => 'Yes', 'msg' => 'File not found.'];

		$catId = (int)($row['doc_type'] ?? 0);
		// Rename = copy+delete → treat as delete permission
		if ($catId && !$this->access->canDelete($catId, $userId)) {
			return ['error' => 'Yes', 'msg' => 'You do not have permission to rename this file.'];
		}

		$newBaseName = trim($newBaseName);
		if ($newBaseName === '') return ['error' => 'Yes', 'msg' => 'Invalid filename.'];

		$oldKey  = (string)($row['filepath'] ?? '');
		$oldName = (string)($row['filename'] ?? '');
		if ($oldKey === '' || $oldName === '') {
			return ['error' => 'Yes', 'msg' => 'Invalid file record.'];
		}

		// Keep original extension
		$ext = strtolower((string) pathinfo($oldName, PATHINFO_EXTENSION));
		$extWithDot = $ext !== '' ? ('.' . $ext) : '';

		// Sanitize new base
		$safe = preg_replace('/[^a-zA-Z0-9\-\_\s]/', '', $newBaseName);
		$safe = trim(preg_replace('/\s+/', ' ', $safe));
		$safe = str_replace(' ', '_', $safe);
		if ($safe === '') $safe = 'doc';

		// Keep same folder
		$dir = rtrim(str_replace(basename($oldKey), '', $oldKey), '/');

		// Candidate new filename (no uniqid)
		$candidateName = $safe . $extWithDot;
		$candidateKey  = $dir . '/' . $candidateName;

		// If another file in DB already has same final name for this lead, suffix _2, _3...
		$baseNoExt = $safe;
		$counter   = 1;

		while (
			$this->model->where('lead_id', $leadId)
				->where('status', 1)
				->where('id !=', $id)
				->where('filename', $candidateName)
				->countAllResults() > 0
		) {
			$counter++;
			$candidateName = $baseNoExt . '_' . $counter . $extWithDot;
			$candidateKey  = $dir . '/' . $candidateName;
		}

		// If same key already (no change), stop
		if ($candidateKey === $oldKey) {
			return ['error' => 'No', 'msg' => 'Filename is already the same.'];
		}

		// Copy then delete
		$copy = $this->s3->copy_file_aws_s3([
			'from_key' => $oldKey,
			'to_key'   => $candidateKey,
		]);

		if (($copy['error'] ?? 'Yes') === 'Yes') {
			return ['error' => 'Yes', 'msg' => $copy['msg'] ?? $copy['message'] ?? 'Rename failed (copy step).'];
		}

		// Delete old object (best-effort)
		$this->s3->delete_file_aws_s3(['s3_key' => $oldKey]);

		// Build new URL (prefer returned URL, else compute)
		$newUrl = $copy['file_url'] ?? $copy['url'] ?? $this->s3->publicUrl($candidateKey);

		$this->model->update($id, [
			'filename' => $candidateName,
			'filetype' => $ext,
			'filepath' => $candidateKey,
			'fileurl'  => $newUrl,   // ✅ do NOT set null
		]);

		return ['error' => 'No', 'msg' => 'File renamed successfully.'];
	}

    public function updateDocType(int $leadId, int $userId, array $ids, int $docType): array
    {
        if (!$this->access->canUpload($docType, $userId)) {
            return ['error' => 'Yes', 'msg' => 'You do not have permission to set this document type.'];
        }

        $rows = $this->model->byIdsForLead($leadId, $ids);
        if (!$rows) return ['error' => 'Yes', 'msg' => 'No files found.'];

        foreach ($rows as $r) {
            $this->model->update((int)$r['id'], ['doc_type' => $docType]);
        }

        return ['error' => 'No', 'msg' => 'Document type updated successfully.'];
    }

    public function shareWithCustomer(int $leadId, int $userId, array $ids): array
	{
		$rows = $this->model->byIdsForLead($leadId, $ids);
		if (!$rows) return ['error' => 'Yes', 'msg' => 'No files found.'];

		// Permission check (kept same rule)
		foreach ($rows as $r) {
			$catId = (int)($r['doc_type'] ?? 0);
			if ($catId && !$this->access->canUpload($catId, $userId)) {
				return ['error' => 'Yes', 'msg' => 'No permission to share one or more selected files.'];
			}
		}

		$sharedModel = new \Modules\Salesform\Models\DocumentSharedModel();

		$this->db->transBegin();

		try {
			$newShared = 0;
			$reactivated = 0;

			foreach ($rows as $r) {
				$docType = (string)($r['doc_type'] ?? '');
				$fileUrl = (string)($r['fileurl'] ?? '');

				// If fileurl missing, regenerate from filepath
				if ($fileUrl === '') {
					$key = (string)($r['filepath'] ?? '');
					if ($key !== '') $fileUrl = $this->s3->publicUrl($key);
				}

				if ($docType === '' || $fileUrl === '') {
					// Skip invalid record rather than failing whole batch
					continue;
				}

				$existing = $sharedModel->findByLeadTypeUrl($leadId, $docType, $fileUrl);

				if ($existing) {
					if ((int)$existing['is_revoked'] === 1) {
						// Reactivate share (unrevoke)
						$sharedModel->unrevokeById((int)$existing['id']);
						$reactivated++;
					}
					// else: already shared and active → do nothing
					continue;
				}

				// Insert new share record
				$sharedModel->insert([
					'lead_id'    => $leadId,
					'doc_type'   => $docType,
					'fileurl'    => $fileUrl,
					'shared_by'  => $userId,
					// shared_on default = current_timestamp()
					'is_revoked' => 0,
				]);

				$newShared++;
			}

			if ($this->db->transStatus() === false) {
				$this->db->transRollback();
				return ['error' => 'Yes', 'msg' => 'Database error while sharing files.'];
			}

			$this->db->transCommit();

			if ($newShared === 0 && $reactivated === 0) {
				return ['error' => 'No', 'msg' => 'Files already shared (no new changes).'];
			}

			$msgParts = [];
			if ($newShared > 0) $msgParts[] = "{$newShared} shared";
			if ($reactivated > 0) $msgParts[] = "{$reactivated} re-shared";

			return ['error' => 'No', 'msg' => 'Customer sharing updated: ' . implode(', ', $msgParts) . '.'];

		} catch (\Throwable $e) {
			$this->db->transRollback();
			return ['error' => 'Yes', 'msg' => 'Sharing failed: ' . $e->getMessage()];
		}
	}
	
	public function listSharedWithCustomer(int $leadId): array
	{
		$sharedModel = new \Modules\Salesform\Models\DocumentSharedModel();

		$rows = $sharedModel->forLead($leadId, true);

		return [
			'error' => 'No',
			'data'  => $rows,
		];
	}
	
	public function listActiveSharedWithCustomer(int $leadId): array
	{
		$sharedModel = new \Modules\Salesform\Models\DocumentSharedModel();

		return [
			'error' => 'No',
			'data'  => $sharedModel->activeForLead($leadId),
		];
	}
	
	public function revokeShare(int $leadId, int $userId, array $shareIds): array
	{
		if (empty($shareIds)) {
			return ['error' => 'Yes', 'msg' => 'No share records selected.'];
		}

		$sharedModel = new \Modules\Salesform\Models\DocumentSharedModel();

		$rows = $sharedModel->where('lead_id', $leadId)
			->whereIn('id', $shareIds)
			->findAll();

		if (!$rows) {
			return ['error' => 'Yes', 'msg' => 'No share records found.'];
		}

		$this->db->transBegin();

		try {
			$revoked = 0;

			foreach ($rows as $r) {
				if ((int)$r['is_revoked'] === 1) continue;

				$sharedModel->revokeById((int)$r['id'], $userId);
				$revoked++;
			}

			if ($this->db->transStatus() === false) {
				$this->db->transRollback();
				return ['error' => 'Yes', 'msg' => 'Database error while revoking share.'];
			}

			$this->db->transCommit();

			return ['error' => 'No', 'msg' => ($revoked > 0) ? 'Share revoked successfully.' : 'Already revoked.'];

		} catch (\Throwable $e) {
			$this->db->transRollback();
			return ['error' => 'Yes', 'msg' => 'Revoke failed: ' . $e->getMessage()];
		}
	}

	
}