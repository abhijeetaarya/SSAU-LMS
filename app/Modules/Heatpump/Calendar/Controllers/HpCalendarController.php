<?php

namespace Modules\Heatpump\Calendar\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;

class HpCalendarController extends HpBaseController
{
    /**
     * Installation calendar page.
     */
    public function index()
    {
        return view('Modules\Heatpump\Calendar\Views\index', $this->data);
    }

    /**
     * AJAX: Return calendar events for FullCalendar.
     */
    public function events()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $start  = $this->request->getPost('start');
        $end    = $this->request->getPost('end');
        $types  = $this->request->getPost('types') ?? [];

        $events   = [];
        $colorMap = [
            'elec_scheduled' => ['color' => '#42a5f5', 'label' => 'Elec. Scheduled'],
            'elec_install'   => ['color' => '#66bb6a', 'label' => 'Elec. Installed'],
            'plumb_scheduled'=> ['color' => '#ffa726', 'label' => 'Plumb. Scheduled'],
            'plumb_install'  => ['color' => '#26a69a', 'label' => 'Plumb. Installed'],
            'sale_date'      => ['color' => '#ab47bc', 'label' => 'Sale Date'],
        ];

        $dateFields = [
            'elec_scheduled'  => 'electrician_scheduled_date',
            'elec_install'    => 'electrician_install_date',
            'plumb_scheduled' => 'plumber_scheduled_date',
            'plumb_install'   => 'plumber_install_date',
            'sale_date'       => 'sale_date',
        ];

        // If no types selected, show all
        if (empty($types)) {
            $types = array_keys($dateFields);
        }

        foreach ($types as $type) {
            if (! isset($dateFields[$type])) continue;

            $field = $dateFields[$type];
            $meta  = $colorMap[$type];

            $rows = $this->hpDb->table('leads l')
                ->select("l.id, l.ref_no, l.first_name, l.last_name, l.{$field} AS event_date,
                          l.suburb, l.state, hp.name AS plumber_name, he.name AS electrician_name")
                ->join('tbl_heatpump_users hp', 'hp.id = l.plumber', 'left')
                ->join('tbl_heatpump_users he', 'he.id = l.electrician', 'left')
                ->where("l.{$field} IS NOT NULL", null, false)
                ->where("l.{$field} >=", $start)
                ->where("l.{$field} <=", $end)
                ->get()->getResultArray();

            foreach ($rows as $r) {
                $title = ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '');
                if ($type === 'elec_scheduled' || $type === 'elec_install') {
                    $title .= ' [E: ' . ($r['electrician_name'] ?? '?') . ']';
                } elseif ($type === 'plumb_scheduled' || $type === 'plumb_install') {
                    $title .= ' [P: ' . ($r['plumber_name'] ?? '?') . ']';
                }

                $events[] = [
                    'id'              => $type . '_' . $r['id'],
                    'title'           => $title,
                    'start'           => $r['event_date'],
                    'backgroundColor' => $meta['color'],
                    'borderColor'     => $meta['color'],
                    'extendedProps'   => [
                        'lead_id' => (int) $r['id'],
                        'type'    => $type,
                        'label'   => $meta['label'],
                    ],
                ];
            }
        }

        return $this->response->setJSON($events);
    }

    /**
     * AJAX: Lead detail popup for calendar event click.
     */
    public function leadInfo()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $leadId = (int) $this->request->getPost('lead_id');

        $lead = $this->hpDb->table('leads l')
            ->select('l.id, l.ref_no, l.first_name, l.last_name, l.phone_no, l.mobile_no,
                      l.address, l.suburb, l.state, l.postcode,
                      l.electrician_scheduled_date, l.electrician_install_date,
                      l.plumber_scheduled_date, l.plumber_install_date, l.sale_date,
                      hp.name AS plumber_name, hp.contact_no AS plumber_contact,
                      he.name AS electrician_name, he.contact_no AS electrician_contact')
            ->join('tbl_heatpump_users hp', 'hp.id = l.plumber', 'left')
            ->join('tbl_heatpump_users he', 'he.id = l.electrician', 'left')
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        if (! $lead) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);
        }

        // Sales rep name from primary DB
        $lead['sales_rep_name'] = '';
        $srId = (int) ($this->hpDb->table('leads')->select('sales_rep_id')->where('id', $leadId)->get()->getRowArray()['sales_rep_id'] ?? 0);
        if ($srId > 0) {
            $u = $this->db->table('users_list')->select('alias_name')->where('id', $srId)->get()->getRowArray();
            $lead['sales_rep_name'] = $u['alias_name'] ?? '';
        }

        return $this->jsonResponse(['error' => 'No', 'lead' => $lead]);
    }
}
