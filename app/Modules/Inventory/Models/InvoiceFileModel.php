<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class InvoiceFileModel extends Model
{
    protected $table         = 'tbl_stock_order_files';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_id', 'filename', 'filepath', 'fileurl',
        'file_size', 'mime_type', 'added_by', 'added_on',
    ];
    protected $useTimestamps = false;

    /**
     * Get all files for an order.
     */
    public function getByOrderId(int $orderId): array
    {
        return $this->where('order_id', $orderId)
            ->orderBy('added_on', 'DESC')
            ->findAll();
    }
}
