<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Database;
use Modules\Salesform\Models\LeadFileModel;
use Modules\VideoLibrary\Models\VideoLibraryModel;

class VideoLibraryService
{
    protected const ALLOWED_EXTENSIONS = ['webm', 'mp4', 'mov'];
    protected const ALLOWED_MIME_TYPES = [
        'video/webm',
        'video/mp4',
        'video/quicktime',
        'audio/webm',
    ];
    protected const MAX_FILE_SIZE = 104857600;

    protected BaseConnection $db;
    protected S3Service $s3;
    protected VideoLibraryModel $videoLibraryModel;
    protected LeadFileModel $leadFileModel;

    public function __construct(
        ?BaseConnection $db = null,
        ?S3Service $s3 = null,
        ?VideoLibraryModel $videoLibraryModel = null,
        ?LeadFileModel $leadFileModel = null
    ) {
        $this->db = $db ?? Database::connect();
        $this->s3 = $s3 ?? service('s3');
        $this->videoLibraryModel = $videoLibraryModel ?? new VideoLibraryModel();
        $this->leadFileModel = $leadFileModel ?? new LeadFileModel();
    }

    public function listStandaloneVideos(int $userId, string $sourceType): array
    {
        return $this->videoLibraryModel
            ->where('uploaded_by', $userId)
            ->where('source_type', $sourceType)
            ->where('status', 1)
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    public function getStandaloneVideo(int $id, int $userId): ?array
    {
        return $this->videoLibraryModel
            ->where('id', $id)
            ->where('uploaded_by', $userId)
            ->where('status', 1)
            ->first();
    }

    public function deleteStandaloneVideo(int $id, int $userId): array
    {
        $row = $this->getStandaloneVideo($id, $userId);
        if (!$row) {
            return ['error' => 'Yes', 'message' => 'Video not found.'];
        }

        $this->db->transBegin();
        $this->videoLibraryModel->update($id, ['status' => 0]);
        if (!empty($row['filepath'])) {
            $this->s3->delete_file_aws_s3(['s3_key' => $row['filepath']]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['error' => 'Yes', 'message' => 'Unable to delete video.'];
        }

        $this->db->transCommit();
        return ['error' => 'No', 'message' => 'Video deleted successfully.'];
    }

    public function saveStandaloneVideo(array $payload, UploadedFile $file, int $userId): array
    {
        $validated = $this->validateVideoFile($file);
        if ($validated['error'] === 'Yes') {
            return $validated;
        }

        $sourceType = $this->normalizeSourceType((string) ($payload['source_type'] ?? 'upload'));
        $finalName = $this->buildUniqueFilename(
            $this->videoLibraryModel,
            ['uploaded_by' => $userId, 'status' => 1],
            (string) ($payload['title'] ?? ''),
            $validated['extension']
        );
        $s3Key = 'uploads/video/library/' . $sourceType . '/' . $userId . '/' . date('Y/m') . '/' . $finalName;

        $upload = $this->s3->upload_file_aws_s3([
            'file' => $file->getTempName(),
            's3_key' => $s3Key,
            'contentType' => $validated['mime_type'],
        ]);
        if (($upload['error'] ?? 'Yes') !== 'No') {
            return ['error' => 'Yes', 'message' => $upload['message'] ?? 'Upload failed.'];
        }

        $insert = [
            'title' => trim((string) ($payload['title'] ?? '')),
            'description' => trim((string) ($payload['description'] ?? '')),
            'source_type' => $sourceType,
            'mime_type' => $validated['mime_type'],
            'file_size' => $validated['size'],
            'filename' => $finalName,
            'filepath' => $s3Key,
            'fileurl' => $upload['file_url'] ?? $this->s3->publicUrl($s3Key),
            'uploaded_by' => $userId,
            'uploaded_on' => date('Y-m-d H:i:s'),
            'status' => 1,
        ];

        $this->db->transBegin();
        $this->videoLibraryModel->insert($insert);
        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            $this->s3->delete_file_aws_s3(['s3_key' => $s3Key]);
            return ['error' => 'Yes', 'message' => 'Unable to save video details.'];
        }

        $this->db->transCommit();
        return ['error' => 'No', 'message' => 'Video uploaded successfully.'];
    }

    public function saveLeadVideo(array $payload, UploadedFile $file, int $userId): array
    {
        $validated = $this->validateVideoFile($file);
        if ($validated['error'] === 'Yes') {
            return $validated;
        }

        $leadId = (int) ($payload['lead_id'] ?? 0);
        $docType = (int) ($payload['doc_type'] ?? 0);
        if (!$leadId || !$docType) {
            return ['error' => 'Yes', 'message' => 'Lead and document type are required.'];
        }

        $sourceType = $this->normalizeSourceType((string) ($payload['source_type'] ?? 'upload'));
        $finalName = $this->buildUniqueFilename(
            $this->leadFileModel,
            ['lead_id' => $leadId, 'status' => 1],
            (string) ($payload['title'] ?? ''),
            $validated['extension']
        );
        $s3Key = 'uploads/video/lead/' . $leadId . '/' . $sourceType . '/' . date('Y/m') . '/' . $finalName;

        $upload = $this->s3->upload_file_aws_s3([
            'file' => $file->getTempName(),
            's3_key' => $s3Key,
            'contentType' => $validated['mime_type'],
        ]);
        if (($upload['error'] ?? 'Yes') !== 'No') {
            return ['error' => 'Yes', 'message' => $upload['message'] ?? 'Upload failed.'];
        }

        $insert = [
            'lead_id' => $leadId,
            'doc_type' => $docType,
            'title' => trim((string) ($payload['title'] ?? '')),
            'description' => trim((string) ($payload['description'] ?? '')),
            'filename' => $finalName,
            'filetype' => $validated['extension'],
            'filepath' => $s3Key,
            'fileurl' => $upload['file_url'] ?? $this->s3->publicUrl($s3Key),
            'mime_type' => $validated['mime_type'],
            'source_type' => $sourceType,
            'file_size' => $validated['size'],
            'uploaded_by' => $userId,
            'uploaded_on' => date('Y-m-d H:i:s'),
            'status' => 1,
        ];

        $this->db->transBegin();
        $this->leadFileModel->insert($insert);
        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            $this->s3->delete_file_aws_s3(['s3_key' => $s3Key]);
            return ['error' => 'Yes', 'message' => 'Unable to save lead video.'];
        }

        $this->db->transCommit();
        return ['error' => 'No', 'message' => 'Lead video uploaded successfully.'];
    }

    public function validateVideoFile(?UploadedFile $file): array
    {
        if (!$file || !$file->isValid()) {
            return ['error' => 'Yes', 'message' => 'Please provide a valid video file.'];
        }

        $size = (int) $file->getSize();
        if ($size < 1 || $size > self::MAX_FILE_SIZE) {
            return ['error' => 'Yes', 'message' => 'Video must be smaller than 100 MB.'];
        }

        $extension = strtolower((string) ($file->getClientExtension() ?: pathinfo($file->getClientName(), PATHINFO_EXTENSION)));
        $mimeType = strtolower((string) ($file->getClientMimeType() ?: $file->getMimeType()));

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return ['error' => 'Yes', 'message' => 'Only WEBM, MP4, and MOV videos are allowed.'];
        }

        if ($mimeType !== '' && !in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            return ['error' => 'Yes', 'message' => 'Unsupported video MIME type.'];
        }

        return [
            'error' => 'No',
            'mime_type' => $mimeType ?: 'video/webm',
            'extension' => $extension,
            'size' => $size,
        ];
    }

    protected function buildUniqueFilename($model, array $conditions, string $title, string $extension): string
    {
        $base = trim($title) !== '' ? $title : 'video_recording';
        $base = preg_replace('/[^a-zA-Z0-9\-\_\s]/', '', $base);
        $base = str_replace(' ', '_', trim((string) preg_replace('/\s+/', ' ', $base)));
        if ($base === '') {
            $base = 'video_recording';
        }

        $filename = $base . '.' . $extension;
        $counter = 1;

        while ($model->where($conditions)->where('filename', $filename)->countAllResults() > 0) {
            $counter++;
            $filename = $base . '_' . $counter . '.' . $extension;
        }

        return $filename;
    }

    protected function normalizeSourceType(string $sourceType): string
    {
        $allowed = ['webcam', 'upload', 'screen'];
        return in_array($sourceType, $allowed, true) ? $sourceType : 'upload';
    }
}
