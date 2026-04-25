<?php

namespace Modules\Inventory\Models;

use CodeIgniter\Model;

class InvoiceFileModel extends Model
{
    protected $table         = 'inv_stock_order_files';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_id', 'filename', 'filepath', 'fileurl', 'added_by', 'added_on',
    ];
    protected $useTimestamps = false;

    public function getByOrderId(int $orderId): array
    {
        return $this->where('order_id', $orderId)
            ->orderBy('added_on', 'DESC')
            ->findAll();
    }
}
