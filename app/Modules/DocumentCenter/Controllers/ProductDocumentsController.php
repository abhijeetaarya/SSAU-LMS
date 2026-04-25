<?php

namespace Modules\DocumentCenter\Controllers;

use App\Controllers\BaseController;
use Modules\DocumentCenter\Models\ProductDocumentModel;

class ProductDocumentsController extends BaseController
{
    protected ProductDocumentModel $docModel;

    public function __construct()
    {
        $this->docModel = new ProductDocumentModel();
    }

    /**
     * Main page — DataTable listing with filters
     */
    public function index()
    {
        $filterOptions = $this->docModel->filterOptions();

        return view('Modules\DocumentCenter\Views\product_documents\index', array_merge($this->data, [
            'title'     => 'Product Documents',
            'products'  => $filterOptions['products'],
            'brands'    => $filterOptions['brands'],
            'sizes'     => $filterOptions['sizes'],
            'models'    => $filterOptions['models'],
            'docTypes'  => $filterOptions['docTypes'],
        ]));
    }

    /**
     * Server-side DataTable AJAX
     */
    public function datatable()
    {
        $params = [
            'search'     => $this->request->getPost('search')['value'] ?? '',
            'start'      => (int) ($this->request->getPost('start') ?? 0),
            'length'     => (int) ($this->request->getPost('length') ?? 25),
            'order_col'  => (int) ($this->request->getPost('order')[0]['column'] ?? 0),
            'order_dir'  => $this->request->getPost('order')[0]['dir'] ?? 'asc',
            'product_id' => $this->request->getPost('product_id') ?? '',
            'brand_id'   => $this->request->getPost('brand_id') ?? '',
            'size_id'    => $this->request->getPost('size_id') ?? '',
            'model_id'   => $this->request->getPost('model_id') ?? '',
            'doc_type'   => $this->request->getPost('doc_type') ?? '',
        ];

        $result = $this->docModel->datatableQuery($params);

        $data = [];
        foreach ($result['rows'] as $row) {
            $fileExt  = strtolower(pathinfo($row['document_name'] ?? '', PATHINFO_EXTENSION));
            $isImage  = in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
            $isPdf    = $fileExt === 'pdf';

            $data[] = [
                'product'   => esc($row['product_name'] ?? '-'),
                'brand'     => esc($row['brand_name'] ?? '-'),
                'size'      => esc(($row['size_value'] ?? '-') . ' ' . ($row['product_unit'] ?? '')),
                'model'     => esc($row['model_name'] ?? '-'),
                'doc_type'  => '<span class="badge bg-secondary-subtle text-secondary rounded-pill">' . esc($row['doc_type'] ?? '-') . '</span>',
                'file_name' => '<div class="d-flex align-items-center gap-2"><i class="ri-file-' . ($isPdf ? 'pdf' : ($isImage ? 'image' : 'text')) . '-line text-' . ($isPdf ? 'danger' : ($isImage ? 'info' : 'secondary')) . '"></i><span class="text-truncate" style="max-width:200px;" title="' . esc($row['document_name'] ?? '') . '">' . esc($row['document_name'] ?? '-') . '</span></div>',
                'actions'   => $this->buildActions((int) $row['id'], $row['fileurl'] ?? '', $isImage, $isPdf),
            ];
        }

        return $this->response->setJSON([
            'draw'            => (int) ($this->request->getPost('draw') ?? 1),
            'recordsTotal'    => $result['total'],
            'recordsFiltered' => $result['filtered'],
            'data'            => $data,
        ]);
    }

    /**
     * Preview document (inline display for images/PDFs)
     */
    public function preview(int $id)
    {
        $doc = $this->docModel->findWithHierarchy($id);
        if (!$doc) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->setJSON([
            'id'        => $doc['id'],
            'name'      => $doc['document_name'],
            'url'       => $doc['fileurl'],
            'doc_type'  => $doc['doc_type'],
            'product'   => $doc['product_name'],
            'brand'     => $doc['brand_name'],
            'model'     => $doc['model_name'],
            'size'      => $doc['size_value'],
        ]);
    }

    /**
     * Download document (redirect to S3 URL)
     */
    public function download(int $id)
    {
        $doc = $this->docModel->findWithHierarchy($id);
        if (!$doc || empty($doc['fileurl'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return redirect()->to($doc['fileurl']);
    }

    /**
     * Cascading filter options (AJAX)
     */
    public function filters()
    {
        return $this->response->setJSON($this->docModel->filterOptions());
    }

    /**
     * Build action buttons HTML
     */
    protected function buildActions(int $id, string $url, bool $isImage, bool $isPdf): string
    {
        $previewBtn = '';
        if ($isImage || $isPdf) {
            $previewBtn = '<button type="button" class="btn btn-sm btn-outline-info js-preview-doc" data-id="' . $id . '" title="Preview"><i class="ri-eye-line"></i></button>';
        }

        return '<div class="btn-group btn-group-sm">'
            . $previewBtn
            . '<a href="' . esc($url) . '" target="_blank" class="btn btn-sm btn-outline-primary" title="Download"><i class="ri-download-line"></i></a>'
            . '</div>';
    }
}
