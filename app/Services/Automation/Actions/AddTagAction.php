<?php

namespace App\Services\Automation\Actions;

use Modules\Master\Services\TagService;

class AddTagAction
{
    public function run(array $config, int $leadId, array $leadData, array $context = []): array
    {
        $tagId   = (int)($config['tag_id'] ?? 0);
        $tagName = trim($config['tag_name'] ?? '');
        $userId  = (int)($context['user_id'] ?? 0);

        $svc = new TagService();

        // If tag_name given but no tag_id, find or create
        if (!$tagId && $tagName) {
            $tagId = $svc->createTag($tagName, $userId ?: 0, 'global');
        }

        if (!$tagId) {
            return ['message' => 'No tag specified.'];
        }

        $svc->applyTags($leadId, [$tagId], $userId);
        return ['message' => "Tag #{$tagId} applied."];
    }
}
