<?php

namespace App\Services\Automation;

use App\Services\Automation\Actions\SendEmailAction;
use App\Services\Automation\Actions\SendSmsAction;
use App\Services\Automation\Actions\SendSmsEmailAction;
use App\Services\Automation\Actions\AddTagAction;
use App\Services\Automation\Actions\RemoveTagAction;
use App\Services\Automation\Actions\UpdateFieldAction;
use App\Services\Automation\Actions\CreateNotificationAction;

class ActionExecutor
{
    protected array $handlers = [];

    public function __construct()
    {
        $this->handlers = [
            'send_email'          => new SendEmailAction(),
            'send_sms'            => new SendSmsAction(),
            'send_sms_email'      => new SendSmsEmailAction(),
            'add_tag'             => new AddTagAction(),
            'remove_tag'          => new RemoveTagAction(),
            'update_field'        => new UpdateFieldAction(),
            'create_notification' => new CreateNotificationAction(),
        ];
    }

    /**
     * Execute an ordered list of actions.
     * Returns array of results per action.
     */
    public function execute(array $actions, int $leadId, array $leadData, array $context = []): array
    {
        $results = [];

        foreach ($actions as $i => $action) {
            $type = $action['type'] ?? '';
            $handler = $this->handlers[$type] ?? null;

            if (!$handler) {
                $results[] = [
                    'type'    => $type,
                    'status'  => 'skipped',
                    'message' => "Unknown action type: {$type}",
                ];
                continue;
            }

            try {
                $result = $handler->run($action, $leadId, $leadData, $context);
                $results[] = array_merge(['type' => $type, 'status' => 'success'], $result);
            } catch (\Throwable $e) {
                $results[] = [
                    'type'    => $type,
                    'status'  => 'failed',
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }
}
