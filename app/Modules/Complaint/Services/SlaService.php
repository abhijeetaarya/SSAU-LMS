<?php

namespace Modules\Complaint\Services;

class SlaService
{
    // Business hours: 9 AM - 5 PM, Mon-Fri
    protected int $startHour = 9;
    protected int $endHour   = 17;

    /**
     * Calculate SLA deadline from a start time, adding business hours only.
     */
    public function addBusinessHours(\DateTime $start, int $hours): \DateTime
    {
        $deadline = clone $start;
        $remaining = $hours;

        while ($remaining > 0) {
            $dayOfWeek = (int)$deadline->format('N'); // 1=Mon, 7=Sun
            $hour      = (int)$deadline->format('G');

            // Skip weekends
            if ($dayOfWeek > 5) {
                $deadline->modify('next Monday');
                $deadline->setTime($this->startHour, 0);
                continue;
            }

            // Before business hours
            if ($hour < $this->startHour) {
                $deadline->setTime($this->startHour, 0);
                continue;
            }

            // After business hours
            if ($hour >= $this->endHour) {
                $deadline->modify('+1 day');
                $deadline->setTime($this->startHour, 0);
                continue;
            }

            // Within business hours
            $hoursLeftToday = $this->endHour - $hour;
            if ($remaining <= $hoursLeftToday) {
                $deadline->modify("+{$remaining} hours");
                $remaining = 0;
            } else {
                $remaining -= $hoursLeftToday;
                $deadline->modify('+1 day');
                $deadline->setTime($this->startHour, 0);
            }
        }

        return $deadline;
    }

    /**
     * Get SLA deadlines for a priority.
     */
    public function getDeadlines(string $priority, ?string $startTime = null): array
    {
        $db = db_connect();
        $rule = $db->table('tbl_ticket_sla_rules')
            ->where('priority', $priority)
            ->get()->getRowArray();

        if (!$rule) {
            $rule = ['response_hours' => 8, 'resolution_hours' => 48, 'business_hours_only' => 1];
        }

        $start = new \DateTime($startTime ?? 'now');

        if ((int)$rule['business_hours_only']) {
            $responseDue   = $this->addBusinessHours(clone $start, (int)$rule['response_hours']);
            $resolutionDue = $this->addBusinessHours(clone $start, (int)$rule['resolution_hours']);
        } else {
            $responseDue   = (clone $start)->modify("+{$rule['response_hours']} hours");
            $resolutionDue = (clone $start)->modify("+{$rule['resolution_hours']} hours");
        }

        return [
            'response_due'   => $responseDue->format('Y-m-d H:i:s'),
            'resolution_due' => $resolutionDue->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Check and mark breached tickets.
     */
    public function checkBreaches(): int
    {
        $db = db_connect();
        $now = date('Y-m-d H:i:s');

        return $db->table('tbl_tickets t')
            ->join('tbl_ticket_statuses ts', 'ts.id = t.status_id', 'LEFT')
            ->where('ts.is_closed', 0)
            ->where('t.sla_breached', 0)
            ->where('t.sla_resolution_due <', $now)
            ->where('t.sla_resolution_due IS NOT NULL')
            ->update(['sla_breached' => 1]);
    }
}
