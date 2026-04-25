<?php

namespace App\Controllers\Webhook;

use CodeIgniter\Controller;
use Modules\Salesform\Models\OpenSolarProjectsModel;

class OpenSolarWebhook extends Controller
{
    public function receive()
    {
        
		// $secret = $this->request->getHeaderLine('X-OS-Webhook-Token');
		// if ($secret !== env('OPENSOLAR_WEBHOOK_SECRET')) {
			// return $this->response->setStatusCode(401)->setJSON(['ok'=>false]);
		// }

		$payload = $this->request->getJSON(true);
		log_message('debug', 'OpenSolar webhook hit: ' . json_encode($payload));

		if (!is_array($payload)) {
			return $this->response->setStatusCode(400)->setJSON(['ok'=>false]);
		}

		$leadId    = (int)($payload['identifier'] ?? 0);
		$projectId = (int)($payload['model_id'] ?? 0);
		if (!$leadId || !$projectId) {
			return $this->response->setJSON(['ok'=>true]);
		}

		// Detect system changes using events_data
		$needsSystemSync = false;
		$eventsData = $payload['fields']['events_data'] ?? [];

		if (is_array($eventsData)) {
			foreach ($eventsData as $ev) {
				if ((int)($ev['event_type_id'] ?? 0) === 44) {
					$needsSystemSync = true;
					break;
				}
			}
		}

		$db = db_connect();
		$table = $db->table('opensolar_projects'); // full table name

		// Upsert by lead_id (MySQL)
		$data = [
		  'lead_id'             => $leadId,
		  'opensolar_project_id' => $projectId,
		  'webhook_payload_json' => json_encode($payload),
		  'last_webhook_at'      => date('Y-m-d H:i:s'),
		  'last_event'           => (string)($payload['event'] ?? 'UPDATE'),
		  'needs_project_sync'   => 1,
		  'needs_system_sync'    => $needsSystemSync ? 1 : 0,
		  'updated_at'           => date('Y-m-d H:i:s'),
		];

		// If your table has created_at too, set it only for insert:
		$sql = "
		INSERT INTO opensolar_projects
		(lead_id, opensolar_project_id, webhook_payload_json, last_webhook_at, last_event,
		 needs_project_sync, needs_system_sync, updated_at, created_at)
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
		ON DUPLICATE KEY UPDATE
		opensolar_project_id = VALUES(opensolar_project_id),
		webhook_payload_json = VALUES(webhook_payload_json),
		last_webhook_at = VALUES(last_webhook_at),
		last_event = VALUES(last_event),
		needs_project_sync = VALUES(needs_project_sync),
		needs_system_sync = VALUES(needs_system_sync),
		updated_at = VALUES(updated_at)
		";

		$now = date('Y-m-d H:i:s');
		$db->query($sql, [
		  $leadId,
		  $projectId,
		  json_encode($payload),
		  $now,
		  (string)($payload['event'] ?? 'UPDATE'),
		  1,
		  $needsSystemSync ? 1 : 0,
		  $now,
		  $now,
		]);

		return $this->response->setJSON([
			'ok' => true,
			'needs_system_sync' => $needsSystemSync
		]);
		
    }
}
