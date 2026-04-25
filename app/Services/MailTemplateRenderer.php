<?php

namespace App\Services;

class MailTemplateRenderer
{
    /**
     * Render content by replacing placeholders.
     * Supports both:
     *  - {lead.name}
     *  - [[LEAD_NAME]]
     *
     * Unknown placeholders are left untouched.
     */
    public function render(string $content, array $vars): string
    {
        if ($content === '') return '';

        $flat = $this->flatten($vars);

        $curly = [];
        $legacy = [];

        foreach ($flat as $k => $v) {
            $val = $this->stringify($v);

            // {lead.name}
            $curly['{' . $k . '}'] = $val;

            // [[LEAD_NAME]] derived from dot-key
            $legacyKey = strtoupper(str_replace(['.', '-'], '_', $k));
            $legacy['[[' . $legacyKey . ']]'] = $val;

            // Also allow direct keys (if vars include CUSTOMER_NAME)
            $legacy['[[' . strtoupper($k) . ']]'] = $val;
        }

        // Apply both maps
        $out = strtr($content, $curly);
        $out = strtr($out, $legacy);

        return $out;
    }

    private function flatten(array $arr, string $prefix = ''): array
    {
        $out = [];
        foreach ($arr as $k => $v) {
            $k = (string) $k;
            $key = $prefix === '' ? $k : ($prefix . '.' . $k);

            if (is_array($v)) {
                $out += $this->flatten($v, $key);
            } else {
                $out[$key] = $v;
            }
        }
        return $out;
    }

    private function stringify($v): string
    {
        if ($v === null) return '';
        if (is_bool($v)) return $v ? 'Yes' : 'No';
        if (is_scalar($v)) return (string) $v;

        $json = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json !== false ? $json : '';
    }
}
