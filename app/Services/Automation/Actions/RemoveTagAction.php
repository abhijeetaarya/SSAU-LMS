<?php

namespace App\Services\Automation\Actions;

use Modules\Master\Services\TagService;

class RemoveTagAction
{
    public function run(array $config, int $leadId, array $leadData, array $context = []): array
    {
        $tagId = (int)($config['tag_id'] ?? 0);
        if (!$tagId) {
            return ['message' => 'No tag specified.'];
        }

        (new TagService())->removeTag($leadId, $tagId);
        return ['message' => "Tag #{$tagId} removed."];
    }
}
