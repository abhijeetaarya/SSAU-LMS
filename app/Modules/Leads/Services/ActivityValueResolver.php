<?php namespace Modules\Leads\Services;

use CodeIgniter\Database\BaseConnection;

class ActivityValueResolver
{
    protected array $cache = [];

    public function __construct(protected BaseConnection $db) {}
	
    protected function cached(string $key, callable $fn)
    {
        if (array_key_exists($key, $this->cache)) return $this->cache[$key];
        return $this->cache[$key] = $fn();
    }

    // -------------------------
    // Lookups (ID -> label)
    // -------------------------

    public function product(?int $pid): ?array
    {
        $pid = (int)($pid ?? 0);
        if ($pid <= 0) return null;

        return $this->cached("product:$pid", function () use ($pid) {
            return $this->db->table('tbl_product')
                ->select('id, name, unit')
                ->where('id', $pid)
                ->get()->getRowArray() ?: null;
        });
    }

    public function productName(?int $pid): ?string
    {
        $p = $this->product($pid);
        return $p['name'] ?? null; // Panel / Inverter / Battery
    }

    public function productUnit(?int $pid): ?string
    {
        $p = $this->product($pid);
        return $p['unit'] ?? null; // W / kW / kWh
    }

    public function brandName(?int $pbid): ?string
    {
        $pbid = (int)($pbid ?? 0);
        if ($pbid <= 0) return null;

        return $this->cached("brand:$pbid", function () use ($pbid) {
            $row = $this->db->table('tbl_product_brand')
                ->select('brand')
                ->where('id', $pbid)
                ->get()->getRowArray();

            return $row['brand'] ?? null;
        });
    }

    public function sizeValue(?int $psid): ?string
    {
        $psid = (int)($psid ?? 0);
        if ($psid <= 0) return null;

        return $this->cached("size:$psid", function () use ($psid) {
            $row = $this->db->table('tbl_product_size')
                ->select('size')
                ->where('id', $psid)
                ->get()->getRowArray();

            return isset($row['size']) ? (string)$row['size'] : null; // 440 / 20 / 32.4
        });
    }

    public function modelName(?int $pmid): ?string
    {
        $pmid = (int)($pmid ?? 0);
        if ($pmid <= 0) return null;

        return $this->cached("model:$pmid", function () use ($pmid) {
            $row = $this->db->table('tbl_product_model')
                ->select('model')
                ->where('id', $pmid)
                ->get()->getRowArray();

            return $row['model'] ?? null;
        });
    }

    // -------------------------
    // Formatting helpers
    // -------------------------

    protected function trimNumber($v): ?string
    {
        if ($v === null || $v === '') return null;
        if (!is_numeric($v)) return (string)$v;
        return rtrim(rtrim((string)$v, '0'), '.');
    }

    /**
     * Turn psid->size into size+unit:
     * - Panel size 440 + unit W => "440 W"
     * - Inverter size 6 + unit kW => "6 kW"
     * - Battery size 10.24 + unit kWh => "10.24 kWh"
     */
    public function sizeLabel(?int $pid, ?int $psid): ?string
    {
        $size = $this->sizeValue($psid);
        if ($size === null) return null;

        $unit = $this->productUnit($pid);
        $size = $this->trimNumber($size);

        return $unit ? "{$size} {$unit}" : $size;
    }

    /**
     * Main function to build human label for a lead product row
     * from tbl_lead_product_detail fields: pid/pbid/psid/pmid/sid/system_size/product_no
     */
    public function resolveLeadProductRowHuman(array $row): array
    {
        $pid  = isset($row['pid'])  ? (int)$row['pid']  : 0;
        $pbid = isset($row['pbid']) ? (int)$row['pbid'] : 0;
        $psid = isset($row['psid']) ? (int)$row['psid'] : 0;
        $pmid = isset($row['pmid']) ? (int)$row['pmid'] : 0;

        return [
            'pid'         => $pid ?: null,
            'pbid'        => $pbid ?: null,
            'psid'        => $psid ?: null,
            'pmid'        => $pmid ?: null,

            'product'     => $this->productName($pid) ?? 'Product',     // Panel / Inverter / Battery
            'brand'       => $this->brandName($pbid),
            'size_label'  => $this->sizeLabel($pid, $psid),             // "440 W" / "6 kW" / "10.24 kWh"
            'model'       => $this->modelName($pmid),

            'sid'         => isset($row['sid']) ? (int)$row['sid'] : 1,
            'system_size' => $row['system_size'] ?? null,
            'product_no'  => $row['product_no'] ?? null,
        ];
    }

    /**
     * Compact display for titles/UI:
     * "Panel - Jinko Solar Co., Ltd. - 440 W - JKM440N-54HL4"
     */
    public function leadProductDisplayLabel(array $row): string
    {
        $r = $this->resolveLeadProductRowHuman($row);

        $parts = [];
        $parts[] = $r['product'] ?? 'Product';
        if (!empty($r['brand']))      $parts[] = $r['brand'];
        if (!empty($r['size_label'])) $parts[] = $r['size_label'];
        if (!empty($r['model']))      $parts[] = $r['model'];

        return implode(' - ', $parts);
    }
	
	public function humanLeadProductField(string $field): string
	{
		return match ($field) {
			'pid'         => 'product type',
			'pbid'        => 'brand',
			'psid'        => 'size',
			'pmid'        => 'model',
			'product_no'  => 'quantity',
			'system_size' => 'system size',
			default       => str_replace('_', ' ', $field),
		};
	}
	
	public function resolveLeadProductFieldValue(string $field, $value, ?int $pid = null): ?string
	{
		if ($value === null || $value === '') return null;

		switch ($field) {
			case 'pid':
				return $this->productName((int)$value) ?? (string)$value;

			case 'pbid':
				return $this->brandName((int)$value) ?? (string)$value;

			case 'psid':
				// needs pid to format with unit
				$pidInt = (int)($pid ?? 0);
				return $this->sizeLabel($pidInt, (int)$value) ?? (string)$value;

			case 'pmid':
				return $this->modelName((int)$value) ?? (string)$value;

			case 'product_no':
				return $this->trimNumber($value);

			case 'system_size':
				// system_size in your lead_product_detail is more like "system capacity"
				// If you want to use pid-based unit, uncomment:
				// $unit = $this->productUnit((int)$pid) ?: '';
				// return trim($this->trimNumber($value) . ' ' . $unit);
				return $this->trimNumber($value);

			default:
				// default string
				return is_scalar($value) ? (string)$value : null;
		}
	}
	
	public function resolveLeadProductChange(array $change, array $contextRow = []): array
	{
		$field = (string)($change['field'] ?? '');
		$pid   = isset($contextRow['pid']) ? (int)$contextRow['pid'] : null;

		$oldHuman = $this->resolveLeadProductFieldValue($field, $change['old_value'] ?? null, $pid);
		$newHuman = $this->resolveLeadProductFieldValue($field, $change['new_value'] ?? null, $pid);

		// if field itself is pid, update pid context for size later (optional)
		if ($field === 'pid' && is_numeric($change['new_value'] ?? null)) {
			$pid = (int)$change['new_value'];
		}

		return [
			'field'      => $field,
			'field_h'    => $this->humanLeadProductField($field),
			'old_h'      => $oldHuman,
			'new_h'      => $newHuman,
			'pid_ctx'    => $pid,
		];
	}
	
    public function userName(?int $userId): string
    {
        if (!$userId) return 'Unknown';
        $key = "user:$userId";
        if (isset($this->cache[$key])) return $this->cache[$key];

        // Adjust to your user table/view (users_list / users)
        $row = $this->db->table('users_list')
            ->select("alias_name AS name")
            ->where('id', $userId)
            ->get()->getRowArray();

        return $this->cache[$key] = ($row['name'] ?? 'Unknown');
    }

    public function followUpStatusLabel($status): string
    {
        // If you store status as string already (open/appt_booked), just format it
        if ($status === null || $status === '') return 'Unknown';

        if (!is_numeric($status)) {
            return ucwords(str_replace(['_', '-'], ' ', (string)$status));
        }

        $statusId = (int)$status;
        $key = "fu_status:$statusId";
        if (isset($this->cache[$key])) return $this->cache[$key];

        // If you have a master table for statuses:
        // ex: master_followup_status(id, name)
        $row = $this->db->table('master_followup_status')
            ->select('name')
            ->where('id', $statusId)
            ->get()->getRowArray();

        return $this->cache[$key] = ($row['name'] ?? "Status#$statusId");
    }

    public function leadProductTitleFromRef(int $refId): string
    {

        $key = "lead_product_ref:$refId";
        if (isset($this->cache[$key])) return $this->cache[$key];

        $row = $this->db->table('tbl_lead_product_detail lpd')
            ->select("
                lpd.product_type,
                lpd.kw,
                lpd.model,
                p.name AS product_name,
                b.name AS brand_name
            ")
            ->join('master_products p', 'p.id = lpd.product_id', 'left')
            ->join('master_brands b', 'b.id = lpd.brand_id', 'left')
            ->where('lpd.id', $refId)
            ->get()->getRowArray();

        if (!$row) return $this->cache[$key] = "New product added";

        $type  = ucwords(str_replace(['_', '-'], ' ', (string)($row['product_type'] ?? 'Product')));
        $brand = trim((string)($row['brand_name'] ?? ''));
        $name  = trim((string)($row['product_name'] ?? ''));
        $kw    = trim((string)($row['kw'] ?? ''));
        $model = trim((string)($row['model'] ?? ''));

        // Example output: "New product Panel Jinko 240kw model ABC has been added"
        $parts = array_filter([$type, $brand, $name, ($kw ? "{$kw}kw" : ''), ($model ? "model {$model}" : '')]);

        return $this->cache[$key] = "New product " . implode(' ', $parts) . " has been added";
    }
}