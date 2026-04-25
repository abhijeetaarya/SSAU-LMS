<?php

use Modules\Master\Services\SalesformAccessService;
use Modules\Master\Services\SalesformAccessPolicy;

function access_policy(?array $lead = null): AccessPolicy
{
    // adapt these 2 lines to your auth setup
    $userId = (int) user_id();
    $roleId = (int) (user()->role_id ?? 0);

    $base = new AccessService($userId, $roleId);
    return new AccessPolicy($base, $lead);
}