<?php

namespace Modules\Followup\Services;

class FollowupHealthService
{
    
    public function score(array $latestRow, int $openCount): array
    {
        $score = 100;
        $today = strtotime(date('Y-m-d'));

        $nextDate = $latestRow['next_action_date'] ?? null;
        $interactionAt = $latestRow['interaction_at'] ?? null;

        // overdue penalty
        if ($nextDate) {
            $d = (int) floor((strtotime($nextDate) - $today) / 86400);
            if ($d < 0) {
                $od = abs($d);
                if ($od <= 2) $score -= 15;
                elseif ($od <= 5) $score -= 30;
                else $score -= 45;
            }
        }

        // stale interaction penalty
        if ($interactionAt) {
            $daysSince = (int) floor(($today - strtotime(date('Y-m-d', strtotime($interactionAt)))) / 86400);
            if ($daysSince > 14) $score -= 25;
            elseif ($daysSince > 7) $score -= 15;
        }

        // too many open followups penalty
        if ($openCount > 6) $score -= 20;
        elseif ($openCount > 3) $score -= 10;

        $score = max(0, min(100, $score));

        $label = ($score >= 80) ? 'Healthy' : (($score >= 55) ? 'At risk' : 'Critical');
        $class = ($score >= 80) ? 'bg-success' : (($score >= 55) ? 'bg-warning text-dark' : 'bg-danger');

        return ['score'=>$score,'label'=>$label,'class'=>$class];
    }
}
