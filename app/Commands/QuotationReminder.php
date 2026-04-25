<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Events\Events;

/**
 * Cron command: Quotation expiry + reminder automation.
 *
 * Usage: php spark quotation:remind
 * Schedule: Run daily at 9 AM
 *
 * Actions:
 * 1. Auto-expire quotations past validity period
 * 2. Send expiry reminders 2 days before expiry
 * 3. Send viewed-not-approved reminders after 5 days
 */
class QuotationReminder extends BaseCommand
{
    protected $group       = 'Quotation';
    protected $name        = 'quotation:remind';
    protected $description = 'Process quotation expiry, send reminders for expiring and viewed-not-approved quotes';

    public function run(array $params)
    {
        $db        = db_connect();
        $appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);
        $validDays = (int)($appConfig->quote_valid_days ?? 14);
        $today     = date('Y-m-d');

        CLI::write('Quotation Reminder Cron - ' . date('d M Y H:i'), 'green');

        // 1. Auto-expire past-due quotations
        $expired = $this->autoExpire($db, $validDays, $today);
        CLI::write("  Expired: {$expired} quotation(s)", 'yellow');

        // 2. Expiry reminders (2 days before)
        $reminded = $this->sendExpiryReminders($db, $validDays, $today);
        CLI::write("  Expiry reminders sent: {$reminded}", 'cyan');

        // 3. Viewed-not-approved reminders (5+ days since first view)
        $nudged = $this->sendViewedNotApproved($db, $today);
        CLI::write("  Viewed-not-approved nudges: {$nudged}", 'cyan');

        CLI::write('Done.', 'green');
    }

    protected function autoExpire($db, int $validDays, string $today): int
    {
        $cutoff = date('Y-m-d', strtotime("-{$validDays} days"));

        $rows = $db->table('tbl_sale_lead')
            ->select('lead_id')
            ->where('quotation_status', 'sent')
            ->orWhere('quotation_status', 'viewed')
            ->where('quotation_sent_on <=', $cutoff)
            ->where('quotation_approved !=', 'Yes')
            ->get()->getResultArray();

        $count = 0;
        foreach ($rows as $r) {
            $sentOn = $db->table('tbl_sale_lead')->select('quotation_sent_on')->where('lead_id', $r['lead_id'])->get()->getRowArray();
            if (empty($sentOn['quotation_sent_on'])) continue;

            $expDate = date('Y-m-d', strtotime($sentOn['quotation_sent_on'] . " +{$validDays} days"));
            if ($today > $expDate) {
                $db->table('tbl_sale_lead')->where('lead_id', $r['lead_id'])->update(['quotation_status' => 'expired']);
                $db->table('tbl_lead_remarks')->insert([
                    'lead_id'  => $r['lead_id'],
                    'added_by' => 0,
                    'remarks'  => 'Quotation auto-expired on ' . date('d-M-Y'),
                ]);
                Events::trigger('lead.activity', [[
                    'lead_id'    => (int) $r['lead_id'],
                    'module'     => 'quotation',
                    'action'     => 'expired',
                    'actor_type' => 'system',
                    'actor_name' => 'Automation',
                    'ref_table'  => 'tbl_sale_lead',
                    'ref_id'     => (int) $r['lead_id'],
                    'meta'       => [
                        'quotation_status' => 'expired',
                        'source'           => 'automation',
                    ],
                ]]);
                $count++;
            }
        }
        return $count;
    }

    protected function sendExpiryReminders($db, int $validDays, string $today): int
    {
        $reminderDate = date('Y-m-d', strtotime("+2 days"));

        // Find quotations expiring in exactly 2 days
        $rows = $db->table('tbl_sale_lead sl')
            ->select('sl.lead_id, sl.quotation_sent_on, l.first_name, l.phone_no, l.mobile_no, l.sales_rep_id')
            ->join('leads l', 'l.id = sl.lead_id')
            ->whereIn('sl.quotation_status', ['sent', 'viewed'])
            ->where('sl.quotation_approved !=', 'Yes')
            ->get()->getResultArray();

        $count = 0;
        foreach ($rows as $r) {
            $expDate = date('Y-m-d', strtotime($r['quotation_sent_on'] . " +{$validDays} days"));
            if ($expDate !== $reminderDate) continue;

            $phone = $r['phone_no'] ?: $r['mobile_no'];
            if (empty($phone)) continue;

            try {
                $mailData = (new \App\Services\MailDataService())->forLead((int)$r['lead_id']);
                $sms = new \App\Services\SMSService();
                $sms->send([
                    'to_phone'      => $phone,
                    'template_code' => 'QUOTATION_EXPIRING',
                    'vars'          => $mailData,
                    'lead_id'       => (int)$r['lead_id'],
                ]);
                $count++;
            } catch (\Throwable $e) {
                CLI::write("  SMS failed for lead {$r['lead_id']}: " . $e->getMessage(), 'red');
            }
        }
        return $count;
    }

    protected function sendViewedNotApproved($db, string $today): int
    {
        $fiveDaysAgo = date('Y-m-d H:i:s', strtotime('-5 days'));

        $rows = $db->table('tbl_sale_lead sl')
            ->select('sl.lead_id, sl.quotation_first_viewed_at, l.first_name, l.phone_no, l.mobile_no')
            ->join('leads l', 'l.id = sl.lead_id')
            ->where('sl.quotation_status', 'viewed')
            ->where('sl.quotation_approved !=', 'Yes')
            ->where('sl.quotation_first_viewed_at <=', $fiveDaysAgo)
            ->where('sl.quotation_first_viewed_at IS NOT NULL')
            ->get()->getResultArray();

        $count = 0;
        foreach ($rows as $r) {
            $phone = $r['phone_no'] ?: $r['mobile_no'];
            if (empty($phone)) continue;

            // Check if we already sent this reminder (avoid duplicates)
            $alreadySent = $db->table('tbl_lead_remarks')
                ->where('lead_id', $r['lead_id'])
                ->like('remarks', 'Auto: Viewed-not-approved reminder')
                ->countAllResults();
            if ($alreadySent > 0) continue;

            try {
                $mailData = (new \App\Services\MailDataService())->forLead((int)$r['lead_id']);
                $sms = new \App\Services\SMSService();
                $sms->send([
                    'to_phone'      => $phone,
                    'template_code' => 'QUOTATION_FOLLOWUP',
                    'vars'          => $mailData,
                    'lead_id'       => (int)$r['lead_id'],
                ]);

                $db->table('tbl_lead_remarks')->insert([
                    'lead_id'  => $r['lead_id'],
                    'added_by' => 0,
                    'remarks'  => 'Auto: Viewed-not-approved reminder sent on ' . date('d-M-Y'),
                ]);
                $count++;
            } catch (\Throwable $e) {
                CLI::write("  SMS failed for lead {$r['lead_id']}: " . $e->getMessage(), 'red');
            }
        }
        return $count;
    }
}
