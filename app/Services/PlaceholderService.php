<?php

namespace App\Services;

/**
 * PlaceholderService
 *
 * Responsibilities:
 * - Flatten nested arrays (vars) into dot-notation keys.
 * - Build replacement map from meta_json (only placeholders used by template).
 * - Replace placeholders in strings: {lead.name}
 */
class PlaceholderService
{
    /**
     * Replace {token} placeholders in the text using a map like ['lead.name' => 'John'].
     */
    public function replace(string $text, array $map): string
    {
        if ($text === '' || empty($map)) return $text;

        foreach ($map as $token => $value) {
            $text = str_replace('{' . $token . '}', $this->stringify($value), $text);
        }

        return $text;
    }

    /**
     * Flatten nested arrays into dot keys.
     * Example: ['lead' => ['name' => 'John']] => ['lead.name' => 'John']
     */
    public function flatten(array $arr, string $prefix = ''): array
    {
        $out = [];
        foreach ($arr as $k => $v) {
            $k = (string) $k;
            $key = $prefix !== '' ? ($prefix . '.' . $k) : $k;

            if (is_array($v)) {
                $out += $this->flatten($v, $key);
            } else {
                $out[$key] = $v;
            }
        }
        return $out;
    }

    /**
     * Build a replacement map based on template meta_json.
     *
     * meta_json format:
     * {
     *   "placeholders": {
     *     "lead": ["lead.name", "lead.email"],
     *     "otp":  ["otp.code"]
     *   }
     * }
     */
    public function buildReplacementMap(array $templateMeta, array $flatRuntimeData, bool $keepMissingPlaceholder = true): array
    {
        $rep = [];

        $groups = $templateMeta['placeholders'] ?? [];
        if (!is_array($groups)) return $rep;

        foreach ($groups as $group => $tokens) {
            if (!is_array($tokens)) continue;

            foreach ($tokens as $token) {
                $token = (string) $token;
                if ($token === '') continue;

                if (array_key_exists($token, $flatRuntimeData)) {
                    $rep[$token] = $flatRuntimeData[$token];
                } else {
                    // Important: don't blank the email by removing placeholders.
                    // Keep the placeholder visible unless you want silent empty.
                    $rep[$token] = $keepMissingPlaceholder ? ('{' . $token . '}') : '';
                }
            }
        }

        return $rep;
    }

    /**
     * Convert values to string safely.
     */
    public function stringify($v): string
    {
        if ($v === null) return '';
        if (is_bool($v)) return $v ? 'Yes' : 'No';
        if (is_scalar($v)) return (string) $v;

        // JSON encode arrays/objects
        $json = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json !== false ? $json : '';
    }
}
