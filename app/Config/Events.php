<?php

namespace Config;

use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\FrameworkException;
use CodeIgniter\HotReloader\HotReloader;

/*
 * --------------------------------------------------------------------
 * Application Events
 * --------------------------------------------------------------------
 * Events allow you to tap into the execution of the program without
 * modifying or extending core files. This file provides a central
 * location to define your events, though they can always be added
 * at run-time, also, if needed.
 *
 * You create code that can execute by subscribing to events with
 * the 'on()' method. This accepts any form of callable, including
 * Closures, that will be executed when the event is triggered.
 *
 * Example:
 *      Events::on('create', [$myInstance, 'myMethod']);
 */

Events::on('pre_system', static function (): void {
    if (ENVIRONMENT !== 'testing') {
        if (ini_get('zlib.output_compression')) {
            throw FrameworkException::forEnabledZlibOutputCompression();
        }

        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        ob_start(static fn ($buffer) => $buffer);
    }

    /*
     * ----------------------------------------------------------------
     * Skip session ID regeneration for AJAX requests.
     * ----------------------------------------------------------------
     * When multiple AJAX requests fire concurrently (DataTables, dashboard
     * summary, etc.), one request can trigger session_regenerate_id() while
     * other in-flight requests still carry the old session cookie. The old
     * session row is destroyed (or marked stale), so those requests lose
     * their session and Shield logs the user out.
     *
     * Fix: bump timeToUpdate to a very high value for AJAX requests so
     * regeneration only happens on normal page loads.
     */
    if (! is_cli()
        && isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        // Effectively disable regeneration for this AJAX request
        config('Session')->timeToUpdate = PHP_INT_MAX;
    }

    /*
     * --------------------------------------------------------------------
     * Debug Toolbar Listeners.
     * --------------------------------------------------------------------
     * If you delete, they will no longer be collected.
     */
    if (CI_DEBUG && ! is_cli()) {
        Events::on('DBQuery', 'CodeIgniter\Debug\Toolbar\Collectors\Database::collect');
        service('toolbar')->respond();
        // Hot Reload route - for framework use on the hot reloader.
        if (ENVIRONMENT === 'development') {
            service('routes')->get('__hot-reload', static function (): void {
                (new HotReloader())->run();
            });
        }
    }
});

Events::on('login', static function ($user) {
    
	$groups = method_exists($user, 'getGroups') ? ($user->getGroups() ?? []) : [];
    $groupName = $groups[0] ?? null;

    session()->set([
        'user_id'    => $user->id,
        'vendor_id'  => $user->vendor_id ?? 0,
        'group_name' => $groupName,
    ]);
});

// Events::on('lead.activity', static function (array $payload) {
    
	// // Payload comes as first argument; we pass it as array inside trigger.
    // $data = $payload[0] ?? [];

    // if (empty($data['lead_id']) || empty($data['module']) || empty($data['action'])) {
        // return; // ignore invalid triggers
    // }

    // $logger = service('leadActivityLogger');
    // $logger->log($data);
// });

Events::on('lead.activity', static function (array $args) {
    $payload = $args[0] ?? $args;

    if (empty($payload['lead_id']) || empty($payload['module']) || empty($payload['action'])) {
        return;
    }

    $actorType = strtolower((string) ($payload['actor_type'] ?? ''));

    if ($actorType === '') {
        $payload['actor_type'] = !empty($payload['actor_id']) || !empty($payload['performed_by'])
            ? 'staff'
            : 'system';
    }

    if (empty($payload['performed_by']) && !empty($payload['actor_id']) && ($payload['actor_type'] ?? '') === 'staff') {
        $payload['performed_by'] = (int) $payload['actor_id'];
    }

    if (empty($payload['performed_by']) && empty($payload['actor_id']) && function_exists('user_id')) {
        $uid = user_id();
        if ($uid) {
            $payload['actor_type'] ??= 'staff';
            $payload['actor_id'] = (int) $uid;
            $payload['performed_by'] = (int) $uid;
        }
    }

    $payload['performed_role'] ??= session('group_name') ?? session('user_group') ?? null;

	$payload = service('leadActivityTitleBuilder')->build($payload);

    service('leadActivityLogger')->log($payload);
});
