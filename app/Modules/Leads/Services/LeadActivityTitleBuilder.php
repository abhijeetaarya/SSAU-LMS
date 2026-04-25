<?php namespace Modules\Leads\Services;

class LeadActivityTitleBuilder
{
    public function __construct(protected ActivityValueResolver $r) {}

    public function build(array $payload): array
    {
        $module = (string)($payload['module'] ?? '');
        $action = (string)($payload['action'] ?? '');
        $name = $this->actorLabel($payload);

        $old = $payload['old_data'] ?? [];
        $new = $payload['new_data'] ?? [];
        $meta = $this->meta($payload);

        if ($module === 'lead') {
            $module = 'leads';
            $payload['module'] = 'leads';
        }

        if ($module === 'leads' && $action === 'created') {
            $payload['title'] = "Lead has been created by {$name}";
            return $payload;
        }

        if ($module === 'leads' && $action === 'updated') {
            $payload['title'] = "Lead has been updated by {$name}";
            return $payload;
        }

        if ($module === 'leads' && $action === 'deleted') {
            $payload['title'] = "Lead has been deleted by {$name}";
            return $payload;
        }

        if ($module === 'follow_up') {
            $status = (string)($meta['follow_status'] ?? '');

            if ($action === 'closed' || $status === 'Close') {
                $out = (string)($meta['output'] ?? '');
                $payload['title'] = $out
                    ? "Follow-up closed ({$out}) by {$name}"
                    : "Follow-up closed by {$name}";
                return $payload;
            }

            if ($action === 'reopened') {
                $payload['title'] = "Follow-up reopened by {$name}";
                return $payload;
            }

            if ($action === 'updated') {
                $payload['title'] = $status
                    ? "Follow-up updated ({$status}) by {$name}"
                    : "Follow-up updated by {$name}";
                return $payload;
            }

            $payload['title'] = $status
                ? "Follow-up added ({$status}) by {$name}"
                : "Follow-up added by {$name}";

            return $payload;
        }

        if ($module === 'quotation') {
            $status = (string) ($meta['quotation_status'] ?? '');
            $statusText = $status !== '' ? " ({$status})" : '';

            if ($action === 'sent') {
                $payload['title'] = "Quotation sent to customer by {$name}";
                return $payload;
            }

            if ($action === 'resent') {
                $payload['title'] = "Quotation reminder sent by {$name}";
                return $payload;
            }

            if ($action === 'viewed') {
                $payload['title'] = "Quotation viewed by {$name}";
                return $payload;
            }

            if ($action === 'approved') {
                $payload['title'] = "Quotation approved by {$name}{$statusText}";
                return $payload;
            }

            if ($action === 'rejected') {
                $payload['title'] = "Quotation rejected by {$name}";
                return $payload;
            }

            if ($action === 'expired') {
                $payload['title'] = "Quotation expired{$statusText} by {$name}";
                return $payload;
            }

            if ($action === 'reopen_requested') {
                $payload['title'] = "Quotation reopen requested by {$name}";
                return $payload;
            }
        }

        if ($module === 'consent') {
            $status = (string) ($meta['consent_status'] ?? '');
            $statusText = $status !== '' ? " ({$status})" : '';

            if ($action === 'sent') {
                $payload['title'] = "Consent sent to customer by {$name}";
                return $payload;
            }

            if ($action === 'resent') {
                $payload['title'] = "Consent resent by {$name}";
                return $payload;
            }

            if (in_array($action, ['viewed', 'opened'], true)) {
                $payload['title'] = "Consent viewed by {$name}";
                return $payload;
            }

            if (in_array($action, ['approved', 'signed'], true)) {
                $payload['title'] = "Consent signed by {$name}{$statusText}";
                return $payload;
            }

            if (in_array($action, ['declined', 'revoked'], true)) {
                $payload['title'] = "Consent revoked by {$name}";
                return $payload;
            }

            if ($action === 'expired') {
                $payload['title'] = "Consent expired by {$name}";
                return $payload;
            }
        }

        if ($module === 'salesform') {
            $titles = [
                'department_changed'        => 'Department changed',
                'individual_status_changed' => 'Department status changed',
                'pit_assigned'              => 'Post installer assigned',
                'pit_unassigned'            => 'Post installer unassigned',
                'pit_completed'             => 'Post install marked completed',
            ];

            $payload['title'] = ($titles[$action] ?? 'Salesform updated') . " by {$name}";
            return $payload;
        }

        if ($module === 'communication') {
            $titles = [
                'email_sent'        => 'Email sent',
                'email_opened'      => 'Email opened',
                'sms_sent'          => 'SMS sent',
                'notification_sent' => 'Notification sent',
            ];

            $payload['title'] = ($titles[$action] ?? 'Communication recorded') . " by {$name}";
            return $payload;
        }
		
		if ($module === 'leads_product' && $action === 'created') {
			$rowOrList = $new ?? ($meta ?? []);

			// Bulk create (new_data is list)
			if (is_array($rowOrList) && isset($rowOrList[0]) && is_array($rowOrList[0])) {
				$first = $rowOrList[0];
				$sid   = (int)($first['sid'] ?? 1);
				$count = count($rowOrList);

				$payload['title'] = "{$count} products added to System {$sid} by {$name}";
				return $payload;
			}

			// Single row
			$row  = is_array($rowOrList) ? $rowOrList : [];
			$sid  = (int)($row['sid'] ?? 1);

			$label = $this->r->leadProductDisplayLabel($row);

			$qty = $row['product_no'] ?? null;
			$qty = (is_numeric($qty) ? rtrim(rtrim((string)$qty,'0'),'.') : null);

			$qtyText = $qty ? " (qty {$qty})" : "";

			$payload['title'] = "{$label}{$qtyText} added to System {$sid} by {$name}";
			return $payload;

		}
		
		if ($module === 'leads_product' && $action === 'updated') {

			$meta = $this->meta($payload);

			// system context (prefer meta/new/old)
			$sid = (int)($meta['sid'] ?? $new['sid'] ?? $old['sid'] ?? 1);

			// Determine row context (pid/pbid/psid/pmid) for better resolution
			$ctxRow = [];
			if (is_array($old)) $ctxRow = $old;
			if (is_array($new)) $ctxRow = array_merge($ctxRow, $new);

			$productLabel = $this->r->leadProductDisplayLabel($ctxRow);

			// Changes list from your trait: meta['changes'] = [ ['field','old_value','new_value'], ...]
			$changes = $meta['changes'] ?? [];

			// If no changes, fallback
			if (empty($changes) || !is_array($changes)) {
				$payload['title'] = "{$productLabel} updated in System {$sid} by {$name}";
				return $payload;
			}

			// Pick the "best" field to show in title (priority order)
			$priority = ['pmid','psid','pbid','pid','system_size','product_no'];

			$best = null;
			foreach ($priority as $f) {
				foreach ($changes as $c) {
					if (($c['field'] ?? '') === $f) { $best = $c; break 2; }
				}
			}
			if (!$best) $best = $changes[0];

			$r = $this->r->resolveLeadProductChange($best, $ctxRow);

			$oldTxt = $r['old_h'] ?? '—';
			$newTxt = $r['new_h'] ?? '—';

			// Example: "Panel ... model updated in System 1 (A → B) by X"
			$payload['title'] = sprintf(
				'%s %s updated in System %d (%s → %s) by %s',
				$productLabel,
				$r['field_h'],
				$sid,
				$oldTxt,
				$newTxt,
				$name
			);
			
			$lines = [];
			foreach ($changes as $c) {
				$rc = $this->r->resolveLeadProductChange($c, $ctxRow);
				$lines[] = "{$rc['field_h']}: {$rc['old_h']} → {$rc['new_h']}";
			}
			$payload['description'] = implode("\n", $lines);
			
			return $payload;
		}
		
		if ($module === 'leads_product' && $action === 'deleted') {

			// Deleted row is always in OLD
			$row = is_array($old) ? $old : [];

			$sid = (int)($row['sid'] ?? 1);

			// Human label (Panel / Brand / Size / Model)
			$label = $this->r->leadProductDisplayLabel($row);

			$qty = $row['product_no'] ?? null;
			$qty = is_numeric($qty) ? rtrim(rtrim((string)$qty,'0'),'.') : null;
			$qtyText = $qty ? " (qty {$qty})" : "";

			$payload['title'] = "{$label}{$qtyText} removed from System {$sid} by {$name}";
			return $payload;
		}
		
		
        // default fallback
        $payload['title'] ??= ucfirst($module) . " " . ucfirst($action) . " by {$name}";
        return $payload;
    }
	
	
	/**
     * Decode meta from payload safely.
     * Supports meta being: array OR JSON string OR null.
     */
    protected function meta(array $payload): array
    {
        $m = $payload['meta'] ?? [];

        if (is_array($m)) return $m;

        if (is_string($m) && $m !== '') {
            $j = json_decode($m, true);
            return is_array($j) ? $j : [];
        }

        return [];
    }

    protected function actorLabel(array $payload): string
    {
        $actorType = strtolower((string) ($payload['actor_type'] ?? ''));
        $actorName = trim((string) ($payload['actor_name'] ?? ''));

        if ($actorName !== '') {
            return $actorName;
        }

        $userId = $payload['performed_by'] ?? $payload['actor_id'] ?? (function_exists('user_id') ? user_id() : null);
        $userId = $userId ? (int) $userId : null;

        if ($actorType === 'customer') {
            return 'Customer';
        }

        if ($actorType === 'system') {
            return 'System';
        }

        if ($userId) {
            $resolved = trim((string) $this->r->userName($userId));
            if ($resolved !== '') {
                return $resolved;
            }
        }

        return 'System';
    }
	
}
