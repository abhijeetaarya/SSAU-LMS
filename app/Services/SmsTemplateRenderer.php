<?php

namespace App\Services;

use Modules\Master\Models\PlaceholdersModel;
use App\Services\MailDataService;


/**
 * Renders SMS body by replacing placeholders like {lead.first_name}.
 *
 * Supports aliases:
 *  - {lead.*} and {leads.*} (both will work)
 * Provides sender placeholders from App settings automatically:
 *  - {sender.name}, {sender.phone_no}
 */
class SmsTemplateRenderer
{
    public const PLACEHOLDER_REGEX = '/\{([a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)+)\}/';

    protected PlaceholdersModel $placeholders;

    public function __construct(?PlaceholdersModel $placeholders = null)
    {
        $this->placeholders = $placeholders ?? new PlaceholdersModel();
    }

    public function render(string $body, ?int $leadId = null, array $context = [], ?int $userId = null): array
    {
        $map = $this->buildValueMap($leadId, $context, $userId);

        $rendered = preg_replace_callback(self::PLACEHOLDER_REGEX, function ($m) use ($map) {
            $token = $m[1] ?? '';
            $key   = '{' . $token . '}';

            if (array_key_exists($key, $map)) {
                return (string) $map[$key];
            }

            // Fallback alias swap: lead <-> leads
            $alt = $this->aliasKey($key);
            if ($alt !== $key && array_key_exists($alt, $map)) {
                return (string) $map[$alt];
            }

            // leave placeholder as-is if no value found
            return $m[0];
        }, $body);
		
        return [
            'body' => (string) $rendered,
            'map'  => $map,
        ];
    }

    /**
     * Build placeholder => value map.
     * Keys are stored as "{token.path}".
     */
    public function buildValueMap(?int $leadId = null, array $context = [], ?int $userId = null): array
	{
		$map = [];

		// 1) Load structured data from MailDataService (single source of truth)
		if ($leadId) {
			try {
				$svc = new MailDataService();
				$payload = (array) $svc->forLead((int) $leadId);

				// Flatten to "{leads.first_name}" => "John"
				$this->flattenToMap($payload, $map);
			} catch (\Throwable $e) {
				// keep map empty if service fails
			}
		}

		// 2) Context overrides (highest priority)
		// Supports keys "leads.first_name" OR "{leads.first_name}"
		foreach ($context as $k => $v) {
			$this->putWithAliases($map, $k, $v);
		}

		return $map;
	}
	
	/**
	 * Flatten nested arrays to placeholder map:
	 *  ['leads' => ['first_name' => 'A']] => ['{leads.first_name}' => 'A']
	 */
	private function flattenToMap(array $data, array &$map, string $prefix = ''): void
	{
		foreach ($data as $k => $v) {
			$k = (string) $k;
			$path = $prefix === '' ? $k : ($prefix . '.' . $k);

			if (is_array($v)) {
				$this->flattenToMap($v, $map, $path);
				continue;
			}

			// Ignore objects/resources
			if (is_object($v) || is_resource($v)) {
				continue;
			}

			// Scalars/null -> string
			$this->putWithAliases($map, $path, $v ?? '');
		}
	}
	
    /**
     * Insert placeholder key/value into map and also store alias (lead/leads).
     * Accepts either:
     *  - "{lead.first_name}" OR "lead.first_name"
     */
    private function putWithAliases(array &$map, $k, $v): void
    {
        $k = (string) $k;
        $key = str_starts_with($k, '{') ? $k : '{' . $k . '}';

        $map[$key] = $v;

        // Also store alias form (lead <-> leads) so either token works
        $alt = $this->aliasKey($key);
        if ($alt !== $key && !array_key_exists($alt, $map)) {
            $map[$alt] = $v;
        }
    }

    /**
     * Swap {lead.xxx} <-> {leads.xxx}
     */
    private function aliasKey(string $key): string
    {
        // expects "{root.something}"
        if (preg_match('/^\{([a-zA-Z0-9_]+)\.(.+)\}$/', $key, $m)) {
            $root = $m[1];
            $rest = $m[2];

            if ($root === 'lead') {
                return '{leads.' . $rest . '}';
            }
            if ($root === 'leads') {
                return '{lead.' . $rest . '}';
            }
        }
        return $key;
    }

    /**
     * Default sender values from your App settings.
     * Adjust keys if your settings column names differ.
     */
    private function senderDefaults(): array
    {
        $map = [];
        try {
            $db = db_connect();
            $app = model('\Modules\Master\Models\AppSettingModel', true, $db);
            $cfg = (array) $app->find(1);

            $senderName  = (string) ($cfg['sender_name'] ?? '');
            $senderPhone = (string) ($cfg['sender_phone_no'] ?? ($cfg['sender_phone'] ?? ''));

            if ($senderName !== '') {
                $map['{sender.name}'] = $senderName;
            }
            if ($senderPhone !== '') {
                $map['{sender.phone_no}'] = $senderPhone;
            }
        } catch (\Throwable $e) {
            // ignore defaults on failure
        }

        return $map;
    }

    public function listPlaceholders(?int $userId = null, ?string $scope = 'sms'): array
    {
        $rows = $this->placeholders->activeForUser($userId ?? 0);

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'          => (int) ($r['id'] ?? 0),
                'group'       => (string) ($r['group_key'] ?? 'general'),
                'label'       => (string) ($r['label'] ?? ''),
                'token'       => (string) ($r['token'] ?? ''),
                'placeholder' => (string) ($r['placeholder'] ?? ''),
                'description' => (string) ($r['description'] ?? ''),
                'example'     => (string) ($r['example'] ?? ''),
            ];
        }
        return $out;
    }
}
