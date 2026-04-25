<?php

namespace Modules\Master\Config;

use CodeIgniter\Config\BaseConfig;

class CustomFields extends BaseConfig
{
    /**
     * Context (Stage/Category) sources per module.
     *
     * - module_key => [
     *      'label'    => 'Stage'|'Category'|'Context',
     *      'table'    => 'table_name',
     *      'id'       => 'id_column',
     *      'name'     => 'name_column',
     *      'where'    => ['status' => 1],             
     *      'orderBy'  => 'display_order ASC',
     *   ]
     */
    public array $contexts = [
        'installation_detail' => [
            'label'   => 'Product Category',
            'table'   => 'tbl_product', // or tbl_product_category
            'id'      => 'id',
            'name'    => 'name',
            'where'   => ['status' => 1],
            'orderBy' => 'display_order ASC',
        ],
		'consent' => [
            'label'   => 'Consent',
            'table'   => 'consent_types', // or consent_types
            'id'      => 'id',
            'name'    => 'consent_name',
            'where'   => ['status' => 1],
            'orderBy' => 'consent_name ASC',
        ]
    ];
}
