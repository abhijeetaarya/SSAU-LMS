<?php

namespace App\Commands;

use App\Services\MailQueueService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Followup\Models\NotificationModel;
use Modules\Followup\Services\NotificationService;

class FollowupNotify extends BaseCommand
{
    protected $group       = 'Followup';
    protected $name        = 'followup:notify';
    protected $description = 'Create in-app notifications for due/overdue followups and daily summary.';

    public function run(array $params)
    {
        $db = db_connect();
        $noti = new NotificationService(new NotificationModel());

        $now 			= date('Y-m-d H:i:s');
        $today 			= date('Y-m-d');
        $timeNow 		= date('H:i:s');
        $timePlus10 	= date('H:i:s', strtotime('+10 minutes'));

        // 1) Reminders: next_action today and within next 10 minutes
        $rows = $db->table('tbl_follow_up fu')
            ->select('fu.id, fu.lead_id, fu.added_by, fu.next_action_date, fu.next_action_time, CONCAT_WS(" ", l.first_name, l.last_name) as customer_name', false)
            ->join('leads l','l.id = fu.lead_id','left')
            ->where('fu.follow_status !=','Close')
            ->where('fu.next_action_date', $today)
            ->where('fu.next_action_time >=', $timeNow)
            ->where('fu.next_action_time <=', $timePlus10)
            ->get()->getResultArray();
		//echo $db->getLastQuery();die;
		//echo "<pre>";print_r($rows);die;
        foreach ($rows as $r) {
            $title = 'Follow-up due soon';
            $name  = ($r['customer_name'] ?: ('Lead #'.$r['lead_id']));
            $msg   = $name.' • '.$r['next_action_date'].' '.$r['next_action_time'];

            $dedupe = 'fu_reminder:'.$r['id'].':'.$today.'_'.$r['next_action_time'];

            $noti->push([
                'user_id'    => (int)$r['added_by'],
                'type'       => 'followup_due',
                'title'      => $title,
                'message'    => $msg,
                'ref_type'   => 'follow_up',
                'ref_id'     => (int)$r['id'],
                'dedupe_key' => $dedupe,
            ]);
        }

        // 2) Daily summary at 09:00 (runs once per user/day)
        if (date('H:i') === '09:00') {
            $users = $db->table('tbl_follow_up')
                ->select('added_by as user_id', false)
                ->groupBy('added_by')
                ->get()->getResultArray();

            foreach ($users as $u) {
                $uid = (int)$u['user_id'];
                if ($uid <= 0) continue;

                $todayCnt = (int)$db->table('tbl_follow_up')
                    ->where('added_by', $uid)
                    ->where('follow_status !=', 'Close')
                    ->where('next_action_date', $today)
                    ->countAllResults();

                $overdueCnt = (int)$db->table('tbl_follow_up')
                    ->where('added_by', $uid)
                    ->where('follow_status !=', 'Close')
                    ->where('next_action_date <', $today)
                    ->countAllResults();

                $dedupe = 'daily_summary:'.$uid.':'.$today;

                $noti->push([
                    'user_id'    => $uid,
                    'type'       => 'daily_summary',
                    'title'      => 'Today’s Follow-up Summary',
                    'message'    => "Today: {$todayCnt} • Overdue: {$overdueCnt}",
                    'ref_type'   => null,
                    'ref_id'     => null,
                    'dedupe_key' => $dedupe,
                ]);
            }
        }

        CLI::write('followup:notify completed at '.$now, 'green');
    }
}
