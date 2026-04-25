<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use App\Services\DocCategoryProduct;

class DocumentCategoryProducts extends BaseController
{
    
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

	}

    public function edit(int $catId)
    {
        
        $svc = new DocCategoryProduct($this->db);

        $cat = $this->db->table('tbl_doc_cat')
            ->select('id, name, status')
            ->where('id', $catId)
            ->get()->getRowArray();

        if (!$cat) {
            return $this->response->setStatusCode(404)->setBody('Category not found');
        }

        $products = $this->db->table('tbl_product')
            ->select('id, name')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        
        $map = $svc->mappingsForCategory($catId);

        return view('\Modules\Master\Views\doc_access\doc_cat_products_edit', array_merge( $this->data, [
            'cat'      => $cat,
            'products' => $products,
            'map'      => $map,
        ]));
    }

    public function update(int $catId)
    {
        $svc = new DocCategoryProduct($this->db);

        $pids = (array) $this->request->getPost('pid');

        $required = (array) $this->request->getPost('required');

        $rows = [];
        foreach ($pids as $pid) {
            $pid = (int) $pid;
            if ($pid <= 0) continue;

            $rows[] = [
                'pid'         => $pid,
                'is_required' => (isset($required[$pid]) && (int)$required[$pid] === 1) ? 1 : 0,
            ];
        }

        $svc->saveMappings($catId, $rows);

        return redirect()->to(site_url("master/document-category/{$catId}/products"))
            ->with('message', 'Product mappings saved successfully');
    }

    /**
     * POST /master/document-category/{id}/sample-image
     * Upload a sample/reference image for this document category
     */
    public function uploadSampleImage(int $catId)
    {
        $cat = $this->db->table('tbl_doc_cat')->where('id', $catId)->get()->getRowArray();
        if (!$cat) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Category not found.']);
        }

        $file = $this->request->getFile('sample_image');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'No valid file uploaded.']);
        }

        // Validate: images only, max 2MB
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, $allowed, true)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Only image files allowed (jpg, png, gif, webp).']);
        }
        if ($file->getSize() > 2 * 1024 * 1024) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'File too large. Maximum 2MB.']);
        }

        // Delete old image from S3 if exists
        $s3 = service('s3');
        if (!empty($cat['sample_image_key'])) {
            try { $s3->delete($cat['sample_image_key']); } catch (\Throwable $e) {}
        }

        // Upload to S3
        $fileName = $catId . '_' . time() . '.' . $ext;
        $result   = $s3->upload($file->getTempName(), $fileName, 'master/doc-category-samples');

        if (empty($result['status'])) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Upload failed: ' . ($result['error'] ?? 'Unknown error')]);
        }

        $url   = $result['url'];
        $s3Key = $result['key'];

        // Update DB
        $this->db->table('tbl_doc_cat')->where('id', $catId)->update([
            'sample_image'     => $url,
            'sample_image_key' => $s3Key,
        ]);

        return $this->response->setJSON([
            'error'   => 'No',
            'message' => 'Sample image uploaded.',
            'url'     => $url,
        ]);
    }

    /**
     * POST /master/document-category/{id}/remove-sample-image
     * Remove the sample image for this document category
     */
    public function removeSampleImage(int $catId)
    {
        $cat = $this->db->table('tbl_doc_cat')->where('id', $catId)->get()->getRowArray();
        if (!$cat) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Category not found.']);
        }

        // Delete from S3
        if (!empty($cat['sample_image_key'])) {
            try { service('s3')->delete($cat['sample_image_key']); } catch (\Throwable $e) {}
        }

        $this->db->table('tbl_doc_cat')->where('id', $catId)->update([
            'sample_image'     => null,
            'sample_image_key' => null,
        ]);

        return $this->response->setJSON([
            'error'   => 'No',
            'message' => 'Sample image removed.',
        ]);
    }

}
