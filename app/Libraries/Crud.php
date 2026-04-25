<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;

class Crud
{
    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }
	
	public function is_exist($cond,$table){
		
		$builder = $this->db->table( $table );
		$builder->select('id');
		if(!empty($cond)){
			$builder->where($cond);
		}
		$query = $builder->get();
		$result = $query->getRowArray();
		return (!empty($result) ? true : false);
		
	}
	
    /**
     * Get Query Builder
     */
    protected function table(string $table): BaseBuilder
    {
        return $this->db->table($table);
    }

    /**
     * Insert record
     */
    public function insert(string $table, array $data): int
    {
        $this->table($table)->insert($data);
        return $this->db->insertID();
    }

    /**
     * Update record
     */
    public function update(string $table, array $data, array $where): bool
    {
        return $this->table($table)
            ->where($where)
            ->update($data);
    }

    /**
     * Delete record (hard delete)
     */
    public function delete(string $table, array $where): bool
    {
        return $this->table($table)
            ->where($where)
            ->delete();
    }

    /**
     * Soft delete (status / deleted_at)
     */
    public function softDelete(
        string $table,
        array $where,
        string $field = 'status',
        $value = 0
    ): bool {
        return $this->table($table)
            ->where($where)
            ->update([$field => $value]);
    }

    /**
	 * Get a single row from table
	 *
	 * @param string            $table
	 * @param array|string      $where
	 * @param string|array      $select
	 * @return array|null
	 */
    public function getRow(
		string $table,
		array|string $where = [],
		string|array $select = '*'
	): ?array {

		$builder = $this->table($table)->select($select);

		// Support string and array conditions
		if (is_array($where)) {
			$builder->where($where);
		} elseif (is_string($where) && trim($where) !== '') {
			$builder->where($where);
		}

		return $builder->get()->getRowArray();
	}

    /**
     * Get multiple rows
     */
    public function getResult(
        string $table,
        array $where = [],
        string|array $select = '*',
        array $orderBy = [],
        ?int $limit = null,
        ?int $offset = null
    ): array {
        $builder = $this->table($table)->select($select);

        if ($where) {
            $builder->where($where);
        }

        foreach ($orderBy as $field => $direction) {
            $builder->orderBy($field, $direction);
        }

        if ($limit !== null) {
            $builder->limit($limit, $offset ?? 0);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Get last record
     */
    public function getLastRecord(
        string $table,
        string $orderField = 'id',
        string|array $select = '*'
    ): ?array {
        return $this->table($table)
            ->select($select)
            ->orderBy($orderField, 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();
    }

    /**
     * Get table field names
     */
    public function getFieldNames(string $table): array
    {
        return $this->db->getFieldNames($table);
    }

    /**
     * Count records
     */
    public function count(string $table, array $where = []): int
    {
        return $this->table($table)
            ->where($where)
            ->countAllResults();
    }
	
	public function get_field_value( $cond, $table, $field_name ){
		
		$builder = $this->db->table( $table );
		$builder->select( $field_name );
		if(!empty($cond)){
			$builder->where($cond);
		}
		$query = $builder->get();
		$result = $query->getRowArray();
		return (!empty($result) ? $result[$field_name] : []);
	}
	
}
