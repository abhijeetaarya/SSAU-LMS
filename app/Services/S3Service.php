<?php

namespace App\Services;

use Aws\S3\S3Client;
use Aws\Exception\AwsException;
use Modules\Master\Models\AppSettingModel;

class S3Service
{
    protected S3Client $s3;
    protected string $bucket;
    protected string $region;
    protected string $defaultFolder = 'uploads';

    public function __construct()
    {
        $appConfig = (new AppSettingModel())->find(1);

        if (empty($appConfig)) {
            throw new \RuntimeException('AppSetting not found (id=1).');
        }

        $this->region = (string) $appConfig->s3_region;
        $this->bucket = (string) $appConfig->s3_bucket;

        $this->s3 = new S3Client([
            'version'     => 'latest',
            'region'      => $this->region,
            'credentials' => [
                'key'    => $appConfig->s3_key,
                'secret' => $appConfig->s3_secret,
            ],
        ]);
    }

    // ─── Primary Upload (array-based) ────────────────────

    /**
     * Upload a local file to S3.
     *
     * Accepted keys in $data:
     *   file          – (required) absolute path to a local file
     *   s3_key | key  – full S3 object key (recommended)
     *   upload_folder – fallback folder when no key is given
     *   contentType   – explicit MIME; auto-detected if omitted
     *
     * Returns ['error'=>'No'|'Yes', 'file_url'=>string, 'key'=>string, 'message'=>string]
     */
    public function upload_file_aws_s3(array $data): array
    {
        $localFile = $data['file'] ?? null;
        if (!$localFile || !is_file($localFile)) {
            return ['error' => 'Yes', 'file_url' => '', 'message' => 'Local file not found.'];
        }

        $key = $this->resolveKey($data, $localFile);

        $contentType = (string) ($data['contentType'] ?? '');
        if ($contentType === '') {
            $contentType = mime_content_type($localFile) ?: 'application/octet-stream';
        }

        try {
            $result = $this->s3->putObject([
                'Bucket'      => $this->bucket,
                'Key'         => $key,
                'SourceFile'  => $localFile,
                'ACL'         => 'public-read',
                'ContentType' => $contentType,
            ]);

            return [
                'error'    => 'No',
                'file_url' => $result->get('ObjectURL'),
                'key'      => $key,
                'message'  => 'File uploaded successfully.',
            ];
        } catch (AwsException $e) {
            return [
                'error'    => 'Yes',
                'file_url' => '',
                'message'  => $e->getAwsErrorMessage() ?: $e->getMessage(),
            ];
        }
    }

    // ─── Simple Upload (positional args) ─────────────────

    /**
     * Upload a local file with explicit arguments.
     */
    public function upload(string $localPath, string $fileName, ?string $folder = null, bool $public = true): array
    {
        try {
            $key = trim(($folder ?? $this->defaultFolder) . '/' . $fileName, '/');

            $result = $this->s3->putObject([
                'Bucket'      => $this->bucket,
                'Key'         => $key,
                'SourceFile'  => $localPath,
                'ACL'         => $public ? 'public-read' : 'private',
                'ContentType' => mime_content_type($localPath) ?: 'application/octet-stream',
            ]);

            return [
                'status' => true,
                'key'    => $key,
                'url'    => $public ? $result['ObjectURL'] : null,
            ];
        } catch (AwsException $e) {
            return [
                'status' => false,
                'error'  => $e->getAwsErrorMessage() ?: $e->getMessage(),
            ];
        }
    }

    // ─── Upload from local path (for putBinary callers using local file) ─

    /**
     * Upload a local file by key.
     * Despite the legacy name, $filePathOrBinary must be a local file path.
     */
    public function putBinary(string $key, string $localFilePath, string $contentType): array
    {
        $key = ltrim(str_replace('\\', '/', $key), '/');

        try {
            $this->s3->putObject([
                'Bucket'       => $this->bucket,
                'Key'          => $key,
                'SourceFile'   => $localFilePath,
                'ContentType'  => $contentType,
                'ACL'          => 'public-read',
                'CacheControl' => 'public, max-age=86400',
            ]);

            return [
                'ok'  => true,
                'key' => $key,
                'url' => $this->publicUrl($key),
            ];
        } catch (AwsException $e) {
            return [
                'ok'      => false,
                'key'     => $key,
                'url'     => '',
                'message' => $e->getAwsErrorMessage() ?: $e->getMessage(),
            ];
        }
    }

    /**
     * Upload raw binary content (string) to S3.
     * Use this for in-memory content like fetched images.
     */
    public function putRawBody(string $key, string $body, string $contentType): array
    {
        $key = ltrim(str_replace('\\', '/', $key), '/');

        try {
            $this->s3->putObject([
                'Bucket'       => $this->bucket,
                'Key'          => $key,
                'Body'         => $body,
                'ContentType'  => $contentType,
                'ACL'          => 'public-read',
                'CacheControl' => 'public, max-age=86400',
            ]);

            return [
                'ok'  => true,
                'key' => $key,
                'url' => $this->publicUrl($key),
            ];
        } catch (AwsException $e) {
            return [
                'ok'      => false,
                'key'     => $key,
                'url'     => '',
                'message' => $e->getAwsErrorMessage() ?: $e->getMessage(),
            ];
        }
    }

    // ─── Delete ──────────────────────────────────────────

    /**
     * Delete by key string.
     */
    public function delete(string $key): bool
    {
        try {
            $this->s3->deleteObject([
                'Bucket' => $this->bucket,
                'Key'    => $key,
            ]);
            return true;
        } catch (AwsException $e) {
            return false;
        }
    }

    /**
     * Delete (array-based, for legacy callers).
     */
    public function delete_file_aws_s3(array $data): array
    {
        try {
            $key = (string) ($data['key'] ?? $data['s3_key'] ?? $data['filepath'] ?? '');
            $key = ltrim(str_replace('\\', '/', $key), '/');

            if ($key === '') {
                return ['error' => 'Yes', 'message' => 'Missing s3_key'];
            }

            $this->s3->deleteObject([
                'Bucket' => $this->bucket,
                'Key'    => $key,
            ]);

            return ['error' => 'No', 'message' => 'Deleted successfully.'];
        } catch (AwsException $e) {
            return ['error' => 'Yes', 'message' => $e->getAwsErrorMessage() ?: $e->getMessage()];
        } catch (\Throwable $e) {
            return ['error' => 'Yes', 'message' => $e->getMessage()];
        }
    }

    // ─── Copy ────────────────────────────────────────────

    public function copy_file_aws_s3(array $data): array
    {
        try {
            $from = ltrim(str_replace('\\', '/', (string) ($data['from_key'] ?? $data['source_key'] ?? '')), '/');
            $to   = ltrim(str_replace('\\', '/', (string) ($data['to_key'] ?? $data['dest_key'] ?? '')), '/');

            if ($from === '' || $to === '') {
                return ['error' => 'Yes', 'message' => 'Missing from_key/to_key'];
            }

            $encodedFrom = str_replace('%2F', '/', rawurlencode($from));
            $copySource  = $this->bucket . '/' . $encodedFrom;

            $args = [
                'Bucket'            => $this->bucket,
                'CopySource'        => $copySource,
                'Key'               => $to,
                'MetadataDirective' => 'COPY',
                'ACL'               => (string) ($data['acl'] ?? '') ?: 'public-read',
            ];

            $this->s3->copyObject($args);

            $url = $this->s3->getObjectUrl($this->bucket, $to);

            return [
                'error'    => 'No',
                'key'      => $to,
                'file_url' => $url,
                'message'  => 'Copied successfully.',
            ];
        } catch (AwsException $e) {
            return [
                'error'   => 'Yes',
                'message' => $e->getAwsErrorMessage() ?: $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            return ['error' => 'Yes', 'message' => $e->getMessage()];
        }
    }

    // ─── URLs ────────────────────────────────────────────

    /**
     * Generate a presigned (temporary) URL for private objects.
     */
    public function getSignedUrl(string $key, int $minutes = 15): string
    {
        $cmd = $this->s3->getCommand('GetObject', [
            'Bucket' => $this->bucket,
            'Key'    => $key,
        ]);

        $request = $this->s3->createPresignedRequest($cmd, "+{$minutes} minutes");

        return (string) $request->getUri();
    }

    /**
     * Get the public URL for an object.
     */
    public function publicUrl(string $key): string
    {
        $key = ltrim(str_replace('\\', '/', $key), '/');
        return $this->s3->getObjectUrl($this->bucket, $key);
    }

    // ─── Helpers ─────────────────────────────────────────

    /**
     * Build an S3 key for OpenSolar panel layout images.
     */
    public function buildKey(int $projectId, string $systemUuid, string $hash, string $ext): string
    {
        return implode('/', [
            'opensolar/panel-layouts',
            'projects',
            (string) $projectId,
            'systems',
            $systemUuid,
            "panel-layout-{$hash}.{$ext}",
        ]);
    }

    /**
     * Resolve the S3 object key from the $data array.
     */
    protected function resolveKey(array $data, string $localFile): string
    {
        $provided = (string) ($data['s3_key'] ?? $data['key'] ?? '');
        $provided = ltrim(str_replace('\\', '/', $provided), '/');

        if ($provided !== '') {
            return $provided;
        }

        $folder = trim($data['upload_folder'] ?? $this->defaultFolder, '/');
        $info   = pathinfo($localFile);
        $name   = ($info['filename'] ?? 'file') . '_' . time() . '.' . ($info['extension'] ?? 'bin');

        return $folder . '/' . $name;
    }
}
