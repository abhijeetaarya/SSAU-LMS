<?php

namespace App\Services\Automation;

class AutomationEngine
{
    protected $db;
    protected ConditionEvaluator $evaluator;
    protected ActionExecutor $executor;

    public function __construct()
    {
        $this->db        = db_connect();
        $this->evaluator = new ConditionEvaluator();
        $this->executor  = new ActionExecutor();
    }

    /**
     * Fire an event and run all matching active automations.
     *
     * @param string $event   e.g. 'lead.created', 'status.changed'
     * @param int    $leadId
     * @param array  $context Extra data: old_value, new_value, field, user_id, etc.
     * @return array  Results per automation
     */
    public function fire(string $event, int $leadId, array $context = []): array
    {
        $automations = $this->db->table('tbl_automations')
            ->where('trigger_event', $event)
            ->where('is_active', 1)
            ->orderBy('priority', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        if (empty($automations)) return [];

        // Load lead data once
        $leadData = $this->loadLeadData($leadId);
        if (empty($leadData)) return [];

        // Load lead tags for condition evaluation
        $tags = array_column(
            $this->db->table('tbl_lead_tags lt')
                ->select('t.name')
                ->join('tbl_tags t', 't.id = lt.tag_id AND t.is_active = 1')
                ->where('lt.lead_id', $leadId)
                ->get()->getResultArray(),
            'name'
        );
        $context['tags'] = $tags;
        $context['lead_id'] = $leadId;
        if (!isset($context['user_id'])) {
            $context['user_id'] = function_exists('user_id') ? (int)user_id() : 0;
        }

        $results = [];

        foreach ($automations as $auto) {
            $autoId = (int)$auto['id'];
            $start  = hrtime(true);

            try {
                $result = $this->processAutomation($auto, $leadId, $leadData, $context);
                $elapsed = (int)((hrtime(true) - $start) / 1e6);

                $this->logExecution($autoId, $leadId, $event, $result, $elapsed);
                $results[] = ['automation_id' => $autoId, 'name' => $auto['name']] + $result;

            } catch (\Throwable $e) {
                $elapsed = (int)((hrtime(true) - $start) / 1e6);
                $this->logExecution($autoId, $leadId, $event, [
                    'conditions_passed' => false,
                    'actions'           => [],
                    'status'            => 'failed',
                    'error'             => $e->getMessage(),
                ], $elapsed);

                $results[] = [
                    'automation_id' => $autoId,
                    'name'          => $auto['name'],
                    'status'        => 'failed',
                    'error'         => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    protected function processAutomation(array $auto, int $leadId, array $leadData, array $context): array
    {
        $autoId = (int)$auto['id'];

        // Check run-once
        if ((int)$auto['run_once_per_lead']) {
            $ran = $this->db->table('tbl_automation_lead_history')
                ->where('automation_id', $autoId)
                ->where('lead_id', $leadId)
                ->countAllResults();
            if ($ran > 0) {
                return [
                    'conditions_passed' => false,
                    'actions'           => [],
                    'status'            => 'skipped',
                    'error'             => 'Already ran for this lead (run_once).',
                ];
            }
        }

        // Check trigger_config (extra trigger-level matching)
        if (!$this->matchesTriggerConfig($auto, $context)) {
            return [
                'conditions_passed' => false,
                'actions'           => [],
                'status'            => 'skipped',
                'error'             => 'Trigger config did not match.',
            ];
        }

        // Evaluate conditions
        $conditions = json_decode($auto['conditions'] ?? '{}', true) ?: [];
        $passed = $this->evaluator->evaluate($conditions, $leadData, $context);

        if (!$passed) {
            return [
                'conditions_passed' => false,
                'actions'           => [],
                'status'            => 'skipped',
                'error'             => 'Conditions not met.',
            ];
        }

        // Execute actions
        $actions = json_decode($auto['actions'] ?? '[]', true) ?: [];
        $actionResults = $this->executor->execute($actions, $leadId, $leadData, $context);

        // Track run-once
        if ((int)$auto['run_once_per_lead']) {
            $this->db->table('tbl_automation_lead_history')->insert([
                'automation_id' => $autoId,
                'lead_id'       => $leadId,
                'executed_at'   => date('Y-m-d H:i:s'),
            ]);
        }

        $hasFailure = false;
        foreach ($actionResults as $ar) {
            if (($ar['status'] ?? '') === 'failed') { $hasFailure = true; break; }
        }

        return [
            'conditions_passed' => true,
            'actions'           => $actionResults,
            'status'            => $hasFailure ? 'partial' : 'success',
            'error'             => null,
        ];
    }

    /**
     * Match trigger_config against context.
     * E.g., for status.changed: {"field":"feedback","from":"Open","to":"Close"}
     */
    protected function matchesTriggerConfig(array $auto, array $context): bool
    {
        $config = json_decode($auto['trigger_config'] ?? '{}', true) ?: [];
        if (empty($config)) return true; // No extra config = always match

        // Field-level trigger matching
        if (!empty($config['field'])) {
            $ctxField = $context['field'] ?? '';
            if ($ctxField && $ctxField !== $config['field']) return false;
        }

        if (isset($config['from']) && $config['from'] !== '') {
            $oldVal = strtolower(trim((string)($context['old_value'] ?? '')));
            $from   = strtolower(trim((string)$config['from']));
            if ($from !== '*' && $oldVal !== $from) return false;
        }

        if (isset($config['to']) && $config['to'] !== '') {
            $newVal = strtolower(trim((string)($context['new_value'] ?? '')));
            $to     = strtolower(trim((string)$config['to']));
            if ($to !== '*' && $newVal !== $to) return false;
        }

        return true;
    }

    /**
     * Load comprehensive lead data for condition evaluation.
     */
    protected function loadLeadData(int $leadId): array
    {
        $lead = $this->db->table('leads l')
            ->select('l.*, sl.sale_date, sl.install_date, sl.status as sale_status, sl.system_type,
                      sl.quotation_status, sl.dept_id, sl.selected_system,
                      v.name as vendor_name, sr.alias_name as sales_rep_name')
            ->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
            ->join('vendor v', 'v.id = l.vendor_id', 'left')
            ->join('users_list sr', 'sr.id = l.sales_rep_id', 'left')
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        if (!$lead) return [];

        // System size
        $kw = $this->db->table('tbl_lead_product_detail')
            ->select('ROUND(SUM(system_size),2) as total_kw')
            ->where('lead_id', $leadId)
            ->where('pid', 1)
            ->get()->getRowArray();
        $lead['system_size'] = (float)($kw['total_kw'] ?? 0);

        return $lead;
    }

    protected function logExecution(int $autoId, int $leadId, string $event, array $result, int $elapsed): void
    {
        $this->db->table('tbl_automation_logs')->insert([
            'automation_id'     => $autoId,
            'lead_id'           => $leadId,
            'trigger_event'     => $event,
            'conditions_passed' => (int)($result['conditions_passed'] ?? false),
            'actions_executed'  => json_encode($result['actions'] ?? []),
            'status'            => $result['status'] ?? 'unknown',
            'error_message'     => $result['error'] ?? null,
            'execution_time_ms' => $elapsed,
            'executed_at'       => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Static convenience method.
     */
    public static function trigger(string $event, int $leadId, array $context = []): array
    {
        return (new self())->fire($event, $leadId, $context);
    }
}
