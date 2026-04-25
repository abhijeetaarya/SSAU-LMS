<?php

namespace Modules\Calendar\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class InstallationCalendar extends BaseController
{
	protected $calendarModel;

    protected function getInstallerSchedule(): array
    {
        $ctx = $this->ctx();

        if (! in_array(($ctx['group_name'] ?? ''), ['superadmin', 'manager', 'admin', 'installer'], true)) {
            return [];
        }

        return $this->db->query("
            SELECT i.id, i.alias_name, i.unique_url,
                COUNT(sl.lead_id) as pending_count
            FROM tbl_installer i
            LEFT JOIN tbl_sale_lead sl ON sl.installer_id = i.id
                AND sl.install_date IS NULL
                AND sl.status NOT IN (2,3)
            WHERE i.status = 1
                AND i.unique_url IS NOT NULL
                AND i.unique_url != ''
            GROUP BY i.id, i.alias_name, i.unique_url
            ORDER BY i.alias_name ASC
        ")->getResultArray();
    }
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->calendarModel 	= model('\Modules\Calendar\Models\InstallationCalendarModel');
		
	}
	
    public function index()
    {
        $this->data['installerSchedule'] = $this->getInstallerSchedule();

        return view('\Modules\Calendar\Views\InstallationCalendar\index', $this->data);
    }

    public function events()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonResponse(['status' => false, 'message' => 'Invalid request.'], 400);
        }

        $events = $this->calendarModel->getCalendarEvents($this->ctx());

        // Events array is returned directly for FullCalendar — inject CSRF as a custom header
        return $this->response->setJSON($events)
            ->setHeader('X-CSRF-NAME', csrf_token())
            ->setHeader('X-CSRF-VALUE', csrf_hash());
    }

    public function eventDetail()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonResponse(['status' => false, 'message' => 'Invalid request.'], 400);
        }

        $leadId    = (int) $this->request->getPost('lead_id');
        $eventType = trim((string) $this->request->getPost('event_type'));
        $eventDate = trim((string) $this->request->getPost('event_date'));

        if ($leadId <= 0 || $eventType === '') {
            return $this->jsonResponse([
                'status'  => false,
                'message' => 'Lead ID and event type are required.',
            ]);
        }

        $detail = $this->calendarModel->getEventDetail($leadId, $eventType, $eventDate);

        if (! $detail) {
            return $this->jsonResponse([
                'status'  => false,
                'message' => 'Event not found.',
            ]);
        }

        return $this->jsonResponse([
            'status' => true,
            'data'   => $detail,
        ]);
    }

    public function saveRemark()
    {
        if (! $this->request->isAJAX()) {
            return $this->jsonResponse(['status' => false, 'message' => 'Invalid request.'], 400);
        }

        $leadId    = (int) $this->request->getPost('lead_id');
        $eventType = trim((string) $this->request->getPost('event_type'));
        $eventDate = trim((string) $this->request->getPost('event_date'));
        $remark    = trim((string) $this->request->getPost('remark'));

        if ($leadId <= 0 || $eventType === '' || $remark === '') {
            return $this->jsonResponse([
                'status'  => false,
                'message' => 'Lead, event type and remark are required.',
            ]);
        }

        $ctx    = $this->ctx();
        $userId = (int) ($ctx['user_id'] ?? 0);

        if ($userId <= 0) {
            return $this->jsonResponse([
                'status'  => false,
                'message' => 'User not found.',
            ]);
        }

        $saved = $this->calendarModel->saveRemark([
            'lead_id'    => $leadId,
            'event_type' => $eventType,
            'event_date' => $eventDate ?: null,
            'remark'     => $remark,
            'created_by' => $userId,
        ]);

        return $this->jsonResponse([
            'status'  => (bool) $saved,
            'message' => $saved ? 'Remark saved successfully.' : 'Unable to save remark.',
        ]);
    }
	
}
