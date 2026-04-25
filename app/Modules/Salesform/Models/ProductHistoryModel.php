<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;

/**
 * ProductHistoryModel
 *
 * Provides system product history logs for a lead + sid.
 *
 * IMPORTANT:
 * - Supports legacy history format: serialize($rowSnapshot)
 * - Supports diff format for updates: serialize(['before'=>..., 'after'=>...])
 *
 * This model also hydrates product identity fields (pid/pbid/psid/pmid) into
 * human-readable labels by looking up the `product_detail` materialized view/table.
 */
class ProductHistoryModel extends Model
{
    protected $table            = 'tbl_lead_product_history';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    // NOTE: keep allowedFields minimal; this model is used mainly for reads.
    protected $allowedFields = ['lead_id','sid','product_detail','action','added_by','created_at'];

    /**
     * Fields that are generally noisy inside snapshots/diffs.
     * (View will hide these by default.)
     */
    protected array $hideFields = [
        'id','lead_id','sid',
        'created_at','updated_at','deleted_at',
        'added_by','updated_by','deleted_by',
    ];

    /** float comparison tolerance */
    protected float $eps = 0.0001;

    /**
     * Controller calls this: product_history($lead_id, $sid)
     * Returns: ['arLogs'=> [...], 'counts'=>..., 'meta'=>...]
     */
    public function product_history(int $lead_id, int $sid): array
    {
        $rows = $this->db->table($this->table)
            ->where('lead_id', $lead_id)
            ->where('sid', $sid)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        $cache = []; // combo cache for product_detail lookups

        $logs = [];
        foreach ($rows as $r) {
            $raw = $this->safeUnserialize($r['product_detail'] ?? null);
            $action = (string)($r['action'] ?? '');

            // Normalize to before/after envelopes
            $before = null;
            $after  = null;

            if (is_array($raw) && array_key_exists('before', $raw) && array_key_exists('after', $raw)) {
                $before = is_array($raw['before']) ? $raw['before'] : null;
                $after  = is_array($raw['after'])  ? $raw['after']  : null;
            } elseif (is_array($raw)) {
                // legacy snapshot
                if ($action === 'A') $after = $raw;
                elseif ($action === 'D') $before = $raw;
                else $before = $raw; // fallback
            }

            // Hydrate display blocks
            $beforeDisp = $this->decorateSnapshot($before, $cache);
            $afterDisp  = $this->decorateSnapshot($after,  $cache);

            $diff = [];
            if ($action === 'U' && is_array($before) && is_array($after)) {
                $diff = $this->computeDiff($before, $after, $cache);
            }

            $summary = $this->buildSummary($action, $diff, $beforeDisp, $afterDisp);

            $logs[] = [
                'id'         => (int)($r['id'] ?? 0),
                'action'     => $action ?: '-',
                'action_text'=> $this->actionText($action),
                'created_at' => $r['created_at'] ?? null,
                'added_by'   => $r['added_by'] ?? '',
                'before'     => $beforeDisp,
                'after'      => $afterDisp,
                'diff'       => $diff,         // [['field'=>, 'label'=>, 'before'=>, 'after'=>]]
                'summary'    => $summary,      // string
                'hide_fields'=> $this->hideFields,
            ];
        }

        return [
            'arLogs' => $logs,
            'meta'   => [
                'lead_id' => $lead_id,
                'sid'     => $sid,
            ],
        ];
    }

    protected function actionText(string $a): string
    {
        return match ($a) {
            'A' => 'Added',
            'U' => 'Updated',
            'D' => 'Deleted',
            default => $a ?: '-',
        };
    }

    /**
     * Create a compact summary line.
     * - Updated: show first 3 diffs with "X a→b"
     * - Added/Deleted: show key fields if present, else show product line.
     */
    protected function buildSummary(string $action, array $diff, ?array $beforeDisp, ?array $afterDisp): string
    {
        if ($action === 'U') {
            if (empty($diff)) return 'No material changes';
            $parts = [];
            foreach ($diff as $d) {
                if (count($parts) >= 3) break;
                $b = $this->trimSummaryValue($d['before'] ?? '');
                $a = $this->trimSummaryValue($d['after'] ?? '');
                $label = $d['label'] ?? ($d['field'] ?? '');
                $parts[] = "{$label} {$b}→{$a}";
            }
            $more = count($diff) - count($parts);
            if ($more > 0) $parts[] = "+{$more} more";
            return implode(', ', $parts);
        }

        // Added / Deleted
        $snap = ($action === 'A') ? $afterDisp : $beforeDisp;
        if (!is_array($snap)) return '';
        $keys = ['product_no' => 'Qty', 'system_size' => 'System size', 'pv_stc' => 'PV STC', 'battery_stc' => 'Battery STC'];
        $parts = [];

        foreach ($keys as $k => $label) {
            if (array_key_exists($k, $snap) && $snap[$k] !== '' && $snap[$k] !== null) {
                $v = $this->trimSummaryValue($snap[$k]);
                $parts[] = "{$label} {$v}";
            }
        }

        if (!empty($parts)) return implode(', ', $parts);

        // fallback: show product identity line if available
        if (!empty($snap['_identity_line'])) return $snap['_identity_line'];

        return '';
    }

    protected function trimSummaryValue($v): string
    {
        $s = is_scalar($v) ? (string)$v : '';
        $s = trim($s);
        if (mb_strlen($s) > 24) $s = mb_substr($s, 0, 21) . '...';
        return $s;
    }

    /**
     * Diff that is:
     * - tolerant for numeric formatting (12.6 vs 12.60 not a change)
     * - converts identity ids to names (pid/pbid/psid/pmid)
     */
    protected function computeDiff(array $before, array $after, array &$cache): array
    {
        $fields = array_unique(array_merge(array_keys($before), array_keys($after)));

        // Build identity labels for before/after (to show in diffs)
        $beforeId = $this->identityFromSnapshot($before, $cache);
        $afterId  = $this->identityFromSnapshot($after,  $cache);

        $out = [];
        foreach ($fields as $f) {
            if (in_array($f, $this->hideFields, true)) continue;

            $b = $before[$f] ?? null;
            $a = $after[$f] ?? null;

            // ignore unchanged incl. numeric normalization
            if ($this->valuesEqual($f, $b, $a)) continue;

            // convert id fields to readable labels
            if (in_array($f, ['pid','pbid','psid','pmid'], true)) {
                $label = match ($f) {
                    'pid'  => 'Product',
                    'pbid' => 'Brand',
                    'psid' => 'Size',
                    'pmid' => 'Model',
                };

                $bDisp = $beforeId[$label] ?? ($b ?? '');
                $aDisp = $afterId[$label]  ?? ($a ?? '');
                $out[] = [
                    'field'  => $f,
                    'label'  => $label,
                    'before' => $bDisp,
                    'after'  => $aDisp,
                ];
                continue;
            }

            // default field label (pretty)
            $label = ucwords(str_replace('_',' ', $f));

            $out[] = [
                'field'  => $f,
                'label'  => $label,
                'before' => $this->formatValue($f, $b),
                'after'  => $this->formatValue($f, $a),
            ];
        }

        // Prefer showing identity change first if product changed
        usort($out, function($x, $y){
            $prio = ['Product'=>0,'Brand'=>1,'Size'=>2,'Model'=>3];
            $ax = $prio[$x['label']] ?? 99;
            $ay = $prio[$y['label']] ?? 99;
            return $ax <=> $ay;
        });

        return $out;
    }

    protected function valuesEqual(string $field, $b, $a): bool
    {
        // Treat numeric strings the same within tolerance for these fields
        $numericFields = ['product_no','system_size','pv_stc','battery_stc','panel_stc','inverter_stc'];
        if (in_array($field, $numericFields, true) && $this->isNumericish($b) && $this->isNumericish($a)) {
            return abs(((float)$b) - ((float)$a)) < $this->eps;
        }

        // For system_size in particular, 12.6 vs 12.60 should not count as change
        if ($field === 'system_size' && $this->isNumericish($b) && $this->isNumericish($a)) {
            return abs(((float)$b) - ((float)$a)) < $this->eps;
        }

        // normalize strings
        $bs = is_scalar($b) ? trim((string)$b) : $b;
        $as = is_scalar($a) ? trim((string)$a) : $a;

        return $bs === $as;
    }

    protected function isNumericish($v): bool
    {
        if (is_int($v) || is_float($v)) return true;
        if (!is_string($v)) return false;
        $v = trim($v);
        if ($v === '') return false;
        return is_numeric($v);
    }

    protected function formatValue(string $field, $v): string
    {
        if ($v === null) return '';
        if ($this->isNumericish($v)) {
            // Show consistent formatting for common fields
            if (in_array($field, ['system_size','pv_stc','battery_stc','panel_stc','inverter_stc'], true)) {
                return number_format((float)$v, 2, '.', '');
            }
            if ($field === 'product_no') {
                // qty generally integer but keep safe
                $fv = (float)$v;
                return (abs($fv - round($fv)) < $this->eps) ? (string)(int)round($fv) : (string)$fv;
            }
        }
        return is_scalar($v) ? (string)$v : '';
    }

    /**
     * Add readable identity line and replace pid/pbid/psid/pmid with text fields
     * while keeping the raw ids (as *_id) for debugging if needed.
     */
    protected function decorateSnapshot(?array $snap, array &$cache): ?array
    {
        if (!is_array($snap)) return null;

        $id = $this->identityFromSnapshot($snap, $cache);

        // Keep raw ids but move to *_id, and add readable fields.
        foreach (['pid'=>'product_id','pbid'=>'brand_id','psid'=>'size_id','pmid'=>'model_id'] as $k=>$to) {
            if (array_key_exists($k, $snap)) {
                $snap[$to] = $snap[$k];
                unset($snap[$k]);
            }
        }

        if (!empty($id)) {
            $snap['product'] = $id['Product'] ?? ($snap['product'] ?? '');
            $snap['brand']   = $id['Brand']   ?? ($snap['brand'] ?? '');
            $snap['size']    = $id['Size']    ?? ($snap['size'] ?? '');
            $snap['model']   = $id['Model']   ?? ($snap['model'] ?? '');
            $snap['_identity_line'] = trim(
                ($snap['product'] ?? '') .
                (isset($snap['brand']) && $snap['brand'] !== '' ? ' — '.$snap['brand'] : '') .
                (isset($snap['size'])  && $snap['size']  !== '' ? ' • '.$snap['size']  : '') .
                (isset($snap['model']) && $snap['model'] !== '' ? ' • '.$snap['model'] : '')
            );
        }

        // Normalize numeric presentation for display tables
        foreach (['product_no','system_size','pv_stc','battery_stc','panel_stc','inverter_stc'] as $nf) {
            if (array_key_exists($nf, $snap) && $this->isNumericish($snap[$nf])) {
                $snap[$nf] = $this->formatValue($nf, $snap[$nf]);
            }
        }

        return $snap;
    }

    /**
     * Resolve identity names from pid/pbid/psid/pmid using product_detail table.
     */
    protected function identityFromSnapshot(array $snap, array &$cache): array
    {
        $pid  = $snap['pid']  ?? $snap['product_id'] ?? null;
        $pbid = $snap['pbid'] ?? $snap['brand_id']   ?? null;
        $psid = $snap['psid'] ?? $snap['size_id']    ?? null;
        $pmid = $snap['pmid'] ?? $snap['model_id']   ?? null;

        if (!$pid || !$pbid || !$psid || !$pmid) return [];

        $key = "{$pid}|{$pbid}|{$psid}|{$pmid}";
        if (!isset($cache[$key])) {
            $row = $this->db->table('product_detail')
                ->where(['pid'=>$pid,'pbid'=>$pbid,'psid'=>$psid,'pmid'=>$pmid])
                ->get()->getRowArray();
            $cache[$key] = $row ?: [];
        }

        $row = $cache[$key];

        // Best-effort column mapping
        $product = $row['product'] ?? $row['product_name'] ?? $row['pname'] ?? '';
        $brand   = $row['brand']   ?? $row['brand_name']   ?? $row['bname'] ?? '';
        $size    = $row['size']    ?? $row['size_name']    ?? $row['sname'] ?? '';
        $model   = $row['model']   ?? $row['model_name']   ?? $row['mname'] ?? ($row['title'] ?? '');

        return [
            'Product' => (string)$product,
            'Brand'   => (string)$brand,
            'Size'    => (string)$size,
            'Model'   => (string)$model,
        ];
    }

    protected function safeUnserialize($v)
    {
        if (!is_string($v) || trim($v) === '') return null;
        // @ suppress warnings for legacy malformed data
        $out = @unserialize($v);
        return ($out === false && $v !== 'b:0;') ? null : $out;
    }
}
