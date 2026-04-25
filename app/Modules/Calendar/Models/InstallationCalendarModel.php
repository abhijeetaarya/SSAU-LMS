<?php

namespace Modules\Calendar\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;
use CodeIgniter\I18n\Time;
use Modules\Leads\Services\LeadVisibilityService;

class InstallationCalendarModel extends BaseModel
{
	protected $fCond;
	protected string $remarksTable = 'installation_calendar_remarks';
	protected array $visibilityCtx = [];

	protected function initialize(): void
    {
        parent::initialize();
    }

	public function getCalendarEvents(array $ctx = []): array
    {
		$this->visibilityCtx = $ctx;
        $request = service('request');

        $start = trim((string) $request->getPost('start'));
        $end   = trim((string) $request->getPost('end'));

        $startDate = $start ? Time::parse($start)->toDateString() : null;
        $endDate   = $end ? Time::parse($end)->toDateString() : null;

        $eventTypes = $request->getPost('event_types');
        $eventTypes = is_array($eventTypes) ? array_values(array_filter($eventTypes)) : ['scheduled'];

        $salesRepId  = (int) $request->getPost('sales_rep_id');
        $search      = trim((string) $request->getPost('search'));
        $overdueOnly = (int) $request->getPost('overdue_only');

        $events = [];

        if (in_array('sale', $eventTypes, true)) {
            $events = array_merge(
                $events,
                $this->fetchEventsByType('sale', 'sl.sale_date', $startDate, $endDate, $salesRepId, $search, 0)
            );
        }

        if (in_array('scheduled', $eventTypes, true)) {
            $events = array_merge(
                $events,
                $this->fetchEventsByType('scheduled', 'sl.scheduled_install_date', $startDate, $endDate, $salesRepId, $search, $overdueOnly)
            );
        }

        if (in_array('installed', $eventTypes, true)) {
            $events = array_merge(
                $events,
                $this->fetchEventsByType('installed', 'sl.install_date', $startDate, $endDate, $salesRepId, $search, 0)
            );
        }

        return $events;
    }

    protected function fetchEventsByType(
        string $type,
        string $dateColumn,
        ?string $startDate,
        ?string $endDate,
        int $salesRepId = 0,
        string $search = '',
        int $overdueOnly = 0
    ): array {
		
        $builder = $this->db->table('leads l');

        $builder->select("
            l.id,
            CONCAT_WS(' ', l.title, l.first_name, l.last_name) AS customer_name,
            l.phone_no,
            l.mobile_no,
            l.email,
            l.address,
            l.suburb,
            l.state,
            l.postcode,
            l.sales_rep_id,
            IFNULL(sr.alias_name, '') AS salesrep,
            CONCAT_WS(' ', inst.first_name, inst.last_name) AS installer_name,
            sl.sale_date,
            sl.scheduled_install_date,
            sl.install_date,
            sl.pre_approval_export_limit,
            sl.pre_approval_approved_size,
            {$dateColumn} AS event_date
        ", false);

        $builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left');
        $builder->join('users sr', 'sr.id = l.sales_rep_id', 'left');
        $builder->join('tbl_installer inst', 'inst.id = sl.installer_id', 'left');

        $builder->where("{$dateColumn} IS NOT NULL", null, false);
        $builder->where("{$dateColumn} !=", '');

        if ($startDate) {
            $builder->where($dateColumn . ' >=', $startDate);
        }

        if ($endDate) {
            $builder->where($dateColumn . ' <=', $endDate);
        }

        if ($salesRepId > 0) {
            $builder->where('l.sales_rep_id', $salesRepId);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('l.id', $search)
                ->orLike("CONCAT_WS(' ', l.first_name, l.last_name)", $search, 'both', false)
                ->orLike('l.phone_no', $search)
                ->orLike('l.mobile_no', $search)
                ->orLike('l.suburb', $search)
                ->groupEnd();
        }

        if ($type === 'scheduled' && $overdueOnly === 1) {
            $builder->where($dateColumn . ' <', date('Y-m-d'));
            $builder->groupStart()
                ->where('sl.install_date IS NULL', null, false)
                ->orWhere('sl.install_date', '')
                ->groupEnd();
        }

        // Apply role-based lead visibility
        if (!empty($this->visibilityCtx)) {
            (new LeadVisibilityService())->apply($builder, $this->visibilityCtx);
        }
		//$sql = $builder->getCompiledSelect();
		//echo $sql;die;
        $rows = $builder->get()->getResultArray();
        $rows = $this->hydrateEventRows($rows);
        $events = [];

        foreach ($rows as $row) {
            $eventDate = $row['event_date'] ?? '';
            if ($eventDate === '') {
                continue;
            }

            $style = $this->resolveEventStyle($type, $row);

            $events[] = [
                'id'              => (string) $row['id'],
                'title'           => trim((string) ($row['customer_name'] ?? '')),
                'start'           => $eventDate,
                'end'             => $eventDate,
                'allDay'          => true,
                'backgroundColor' => $style['backgroundColor'],
                'borderColor'     => $style['borderColor'],
                'textColor'       => $style['textColor'],
                'extendedProps'   => [
                    'lead_id'                => (int) $row['id'],
                    'type'                   => $type,
                    'is_overdue'             => $style['is_overdue'],
                    'customer_name'          => $row['customer_name'] ?? '',
                    'salesrep'               => $row['salesrep'] ?? '',
                    'installer_name'         => $row['installer_name'] ?? '',
                    'phone_no'               => $row['phone_no'] ?? '',
                    'mobile_no'              => $row['mobile_no'] ?? '',
                    'email'                  => $row['email'] ?? '',
                    'address'                => $row['address'] ?? '',
                    'suburb'                 => $row['suburb'] ?? '',
                    'state'                  => $row['state'] ?? '',
                    'postcode'               => $row['postcode'] ?? '',
                    'panel'                  => $row['panel'] ?? '',
                    'inverter'               => $row['inverter'] ?? '',
                    'battery'                => $row['battery'] ?? '',
                    'roof_type'              => $row['roof_type'] ?? '',
                    'surface'                => $row['surface'] ?? '',
                    'pre_approval_export_limit'  => $row['pre_approval_export_limit'] ?? '',
                    'pre_approval_approved_size' => $row['pre_approval_approved_size'] ?? '',
                    'sale_date'              => $row['sale_date'] ?? '',
                    'scheduled_install_date' => $row['scheduled_install_date'] ?? '',
                    'install_date'           => $row['install_date'] ?? '',
                    'event_date'             => $eventDate,
                ],
            ];
        }

        return $events;
    }

    protected function hydrateEventRows(array $rows): array
    {
        if (empty($rows)) {
            return $rows;
        }

        $leadIds = array_values(array_unique(array_map('intval', array_column($rows, 'id'))));
        if (empty($leadIds)) {
            return $rows;
        }

        $productMap = [];
        $productRows = $this->db->table('lead_product_detail')
            ->select('lead_id, pid, brand, size, model, product_no')
            ->whereIn('lead_id', $leadIds)
            ->orderBy('lead_id', 'ASC')
            ->orderBy('pid', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($productRows as $product) {
            $leadId = (int) ($product['lead_id'] ?? 0);
            if ($leadId <= 0) {
                continue;
            }

            $pid = (int) ($product['pid'] ?? 0);
            $line = '';

            if ($pid === 1) {
                $line = 'Panel-' . "\t"
                    . trim((string) ($product['brand'] ?? ''))
                    . ' ' . trim((string) ($product['product_no'] ?? ''))
                    . ' x ' . trim((string) ($product['size'] ?? ''))
                    . ' w';
                $productMap[$leadId]['panel'][] = trim($line);
            } elseif ($pid === 2) {
                $line = 'Inverter-' . "\t"
                    . trim((string) ($product['brand'] ?? '')) . '\\'
                    . trim((string) ($product['size'] ?? '')) . '\\'
                    . trim((string) ($product['model'] ?? '')) . '\\'
                    . trim((string) ($product['product_no'] ?? ''));
                $productMap[$leadId]['inverter'][] = trim($line);
            } elseif ($pid === 3) {
                $line = 'Battery-' . "\t"
                    . trim((string) ($product['brand'] ?? '')) . '\\'
                    . trim((string) ($product['size'] ?? '')) . '\\'
                    . trim((string) ($product['model'] ?? '')) . '\\'
                    . trim((string) ($product['product_no'] ?? ''));
                $productMap[$leadId]['battery'][] = trim($line);
            }
        }

        $customFieldMap = [];
        $customFieldRows = $this->db->table('custom_field_values')
            ->select('record_id, field_id, value')
            ->where('module_key', 'installation_detail')
            ->whereIn('record_id', $leadIds)
            ->whereIn('field_id', [3, 6])
            ->get()
            ->getResultArray();

        foreach ($customFieldRows as $field) {
            $leadId = (int) ($field['record_id'] ?? 0);
            $fieldId = (int) ($field['field_id'] ?? 0);
            if ($leadId <= 0) {
                continue;
            }

            if ($fieldId === 3) {
                $customFieldMap[$leadId]['roof_type'] = (string) ($field['value'] ?? '');
            } elseif ($fieldId === 6) {
                $customFieldMap[$leadId]['surface'] = (string) ($field['value'] ?? '');
            }
        }

        foreach ($rows as &$row) {
            $leadId = (int) ($row['id'] ?? 0);
            $products = $productMap[$leadId] ?? [];
            $customs  = $customFieldMap[$leadId] ?? [];

            $row['panel'] = !empty($products['panel']) ? implode(",\t", array_values(array_unique(array_filter($products['panel'])))) : '';
            $row['inverter'] = !empty($products['inverter']) ? implode(",\t", array_values(array_unique(array_filter($products['inverter'])))) : '';
            $row['battery'] = !empty($products['battery']) ? implode(",\t", array_values(array_unique(array_filter($products['battery'])))) : '';
            $row['roof_type'] = (string) ($customs['roof_type'] ?? '');
            $row['surface'] = (string) ($customs['surface'] ?? '');
        }
        unset($row);

        return $rows;
    }

    protected function resolveEventStyle(string $type, array $row): array
    {
        $today     = date('Y-m-d');
        $eventDate = $row['event_date'] ?? null;

        if ($type === 'sale') {
            return [
                'backgroundColor' => '#e8f1ff',
                'borderColor'     => '#3b82f6',
                'textColor'       => '#0f172a',
                'is_overdue'      => 0,
            ];
        }

        if ($type === 'installed') {
            return [
                'backgroundColor' => '#eaf8ef',
                'borderColor'     => '#22c55e',
                'textColor'       => '#14532d',
                'is_overdue'      => 0,
            ];
        }

        $isOverdue = ($eventDate && $eventDate < $today && empty($row['install_date'])) ? 1 : 0;

        return [
            'backgroundColor' => $isOverdue ? '#fdecec' : '#fff6df',
            'borderColor'     => $isOverdue ? '#ef4444' : '#f59e0b',
            'textColor'       => $isOverdue ? '#7f1d1d' : '#78350f',
            'is_overdue'      => $isOverdue,
        ];
    }

    public function getEventDetail(int $leadId, string $eventType, ?string $eventDate = null): ?array
    {
        $builder = $this->db->table('leads l');

        $builder->select("
            l.id,
            CONCAT_WS(' ', l.title, l.first_name, l.last_name) AS customer_name,
            l.phone_no,
            l.mobile_no,
            l.email,
            l.address,
            l.suburb,
            l.state,
            l.postcode,
            IFNULL(sr.alias_name, '') AS salesrep,
            CONCAT_WS(' ', inst.first_name, inst.last_name) AS installer_name,
            sl.pre_approval_export_limit,
            sl.pre_approval_approved_size,
            sl.sale_date,
            sl.scheduled_install_date,
            sl.install_date,
            IFNULL(prod.panel, '') AS panel,
            IFNULL(prod.inverter, '') AS inverter,
            IFNULL(prod.battery, '') AS battery,
            IFNULL(cf.roof_type, '') AS roof_type,
            IFNULL(cf.surface, '') AS surface
        ", false);

        $builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left');
        $builder->join('users sr', 'sr.id = l.sales_rep_id', 'left');
        $builder->join('tbl_installer inst', 'inst.id = sl.installer_id', 'left');
        $builder->join("(
            SELECT
                lead_id,
                GROUP_CONCAT(DISTINCT CASE
                    WHEN pid = 1 THEN CONCAT('Panel-\t', brand, ' ', product_no, ' x ', size, ' w')
                    ELSE NULL
                END SEPARATOR ',\t') AS panel,
                GROUP_CONCAT(DISTINCT CASE
                    WHEN pid = 2 THEN CONCAT('Inverter-\t', brand, '\\\\', size, '\\\\', model, '\\\\', product_no)
                    ELSE NULL
                END SEPARATOR ',\t') AS inverter,
                GROUP_CONCAT(DISTINCT CASE
                    WHEN pid = 3 THEN CONCAT('Battery-\t', brand, '\\\\', size, '\\\\', model, '\\\\', product_no)
                    ELSE NULL
                END SEPARATOR ',\t') AS battery
            FROM lead_product_detail
            GROUP BY lead_id
        ) prod", 'prod.lead_id = l.id', 'left', false);
        $builder->join("(
            SELECT
                record_id,
                MAX(CASE WHEN field_id = 3 THEN value END) AS roof_type,
                MAX(CASE WHEN field_id = 6 THEN value END) AS surface
            FROM custom_field_values
            WHERE module_key = 'installation_detail'
              AND field_id IN (3, 6)
            GROUP BY record_id
        ) cf", 'cf.record_id = l.id', 'left', false);
        $builder->where('l.id', $leadId);

        $lead = $builder->get()->getRowArray();

        if (! $lead) {
            return null;
        }

        $products = $this->db->table('lead_product_detail')
            ->select('id, sid, pid, product, brand, size, model, product_no, system_size, product_unit')
            ->where('lead_id', $leadId)
            ->orderBy('sid', 'ASC')
            ->orderBy('pid', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $panelLayouts = $this->db->table('tbl_lead_panel_layout')
            ->select('id, sid, file_name, file_url, created_at')
            ->where('lead_id', $leadId)
            ->orderBy('sid', 'ASC')
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        $installationFields = $this->db->table('custom_field_values cfv')
            ->select('cf.name, cf.label, cfv.value')
            ->join('custom_fields cf', 'cf.id = cfv.field_id', 'inner')
            ->join('custom_modules cm', "cm.id = cf.module_id AND cm.module_key = 'installation_detail'", 'inner', false)
            ->where('cfv.module_key', 'installation_detail')
            ->where('cfv.record_id', $leadId)
            ->where('cfv.value IS NOT NULL', null, false)
            ->where('cfv.value !=', '')
            ->where('cf.status', 1)
            ->orderBy('cf.id', 'ASC')
            ->get()->getResultArray();

        $remarksBuilder = $this->db->table($this->remarksTable . ' r');
        $remarksBuilder->select("
            r.*,
            IFNULL(u.alias_name, CONCAT('User #', r.created_by)) AS created_by_name
        ", false);
        $remarksBuilder->join('users u', 'u.id = r.created_by', 'left');
        $remarksBuilder->where('r.lead_id', $leadId);
        $remarksBuilder->where('r.event_type', $eventType);

        if (! empty($eventDate)) {
            $remarksBuilder->where('r.event_date', $eventDate);
        }

        $remarks = $remarksBuilder
            ->orderBy('r.id', 'DESC')
            ->get()
            ->getResultArray();

        return [
            'lead'                => $lead,
            'event_type'          => $eventType,
            'event_date'          => $eventDate,
            'products'            => $products,
            'panel_layouts'       => $panelLayouts,
            'installation_fields' => $installationFields,
            'remarks'             => $remarks,
        ];
    }

    public function saveRemark(array $data): bool
    {
        return (bool) $this->db->table($this->remarksTable)->insert([
            'lead_id'    => (int) $data['lead_id'],
            'event_type' => (string) $data['event_type'],
            'event_date' => $data['event_date'],
            'remark'     => (string) $data['remark'],
            'created_by' => (int) $data['created_by'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
	
}
