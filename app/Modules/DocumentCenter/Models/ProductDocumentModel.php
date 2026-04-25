<?php

namespace Modules\DocumentCenter\Models;

use App\Models\BaseModel;

class ProductDocumentModel extends BaseModel
{
    protected $table      = 'tbl_product_documents';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['pmid', 'product', 'doc_type', 'document_name', 'fileurl', 'status'];

    protected $useTimestamps    = false;
    protected bool $autoUserstamp = false;

    protected function initialize(): void
    {
        parent::initialize();
    }

    /**
     * Base query with full product hierarchy joins
     */
    public function withHierarchy()
    {
        return $this->db->table('tbl_product_documents pd')
            ->select('
                pd.id, pd.pmid, pd.doc_type, pd.document_name, pd.fileurl, pd.status,
                pm.model    AS model_name,
                pm.skus,
                ps.size     AS size_value,
                pb.brand    AS brand_name,
                pb.logo_url AS brand_logo,
                p.id        AS pid,
                p.name      AS product_name,
                p.unit      AS product_unit,
                pb.id       AS pbid,
                ps.id       AS psid
            ')
            ->join('tbl_product_model pm', 'pm.id = pd.pmid', 'left')
            ->join('tbl_product_size ps', 'ps.id = pm.psid', 'left')
            ->join('tbl_product_brand pb', 'pb.id = pm.pbid', 'left')
            ->join('tbl_product p', 'p.id = pm.pid', 'left')
            ->where('pd.status', 1);
    }

    /**
     * Server-side DataTable query with search + filters
     */
    public function datatableQuery(array $params): array
    {
        $builder = $this->withHierarchy();
        $countBuilder = clone $builder;
        $totalRecords = $countBuilder->countAllResults(false);

        // Search
        $search = trim($params['search'] ?? '');
        if ($search !== '') {
            $builder->groupStart()
                ->like('pd.document_name', $search)
                ->orLike('pd.doc_type', $search)
                ->orLike('pm.model', $search)
                ->orLike('pb.brand', $search)
                ->orLike('ps.size', $search)
                ->orLike('p.name', $search)
            ->groupEnd();
        }

        // Filters
        if (!empty($params['product_id'])) {
            $builder->where('p.id', (int) $params['product_id']);
        }
        if (!empty($params['brand_id'])) {
            $builder->where('pb.id', (int) $params['brand_id']);
        }
        if (!empty($params['size_id'])) {
            $builder->where('ps.id', (int) $params['size_id']);
        }
        if (!empty($params['model_id'])) {
            $builder->where('pm.id', (int) $params['model_id']);
        }
        if (!empty($params['doc_type'])) {
            $builder->where('pd.doc_type', $params['doc_type']);
        }

        // Count filtered
        $filteredBuilder = clone $builder;
        $filteredRecords = $filteredBuilder->countAllResults(false);

        // Order
        $orderCol  = (int) ($params['order_col'] ?? 0);
        $orderDir  = strtoupper($params['order_dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';
        $columns   = ['p.name', 'pb.brand', 'ps.size', 'pm.model', 'pd.doc_type', 'pd.document_name'];
        $sortField = $columns[$orderCol] ?? 'p.name';
        $builder->orderBy($sortField, $orderDir);

        // Pagination
        $start  = max(0, (int) ($params['start'] ?? 0));
        $length = min(100, max(1, (int) ($params['length'] ?? 25)));
        $builder->limit($length, $start);

        $rows = $builder->get()->getResultArray();

        return [
            'total'    => $totalRecords,
            'filtered' => $filteredRecords,
            'rows'     => $rows,
        ];
    }

    /**
     * Get a single document with hierarchy
     */
    public function findWithHierarchy(int $id): ?array
    {
        return $this->withHierarchy()
            ->where('pd.id', $id)
            ->get()
            ->getRowArray();
    }

    /**
     * Get distinct doc_type values
     */
    public function distinctDocTypes(): array
    {
        return $this->db->table('tbl_product_documents')
            ->distinct()
            ->select('doc_type')
            ->where('status', 1)
            ->where("doc_type != ''")
            ->orderBy('doc_type', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get filter options (products, brands, sizes, models)
     */
    public function filterOptions(): array
    {
        $products = $this->db->table('tbl_product')
            ->select('id, name')
            ->where('status', 1)
            ->orderBy('display_order', 'ASC')
            ->get()->getResultArray();

        $brands = $this->db->table('tbl_product_brand')
            ->select('id, pid, brand')
            ->where('status', 1)
            ->orderBy('brand', 'ASC')
            ->get()->getResultArray();

        $sizes = $this->db->table('tbl_product_size')
            ->select('id, pid, pbid, size')
            ->where('status', 1)
            ->orderBy('size', 'ASC')
            ->get()->getResultArray();

        $models = $this->db->table('tbl_product_model')
            ->select('id, pid, pbid, psid, model')
            ->where('status', 1)
            ->orderBy('model', 'ASC')
            ->get()->getResultArray();

        $docTypes = $this->distinctDocTypes();

        return compact('products', 'brands', 'sizes', 'models', 'docTypes');
    }
}
