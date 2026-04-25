<?php

namespace App\Services;

/**
 * Manages application context switching (Solar / Heatpump).
 *
 * Stores the active application in the session and checks
 * whether the current user has access to each application.
 */
class AppSwitcherService
{
    /**
     * Application definitions.
     * Key   = app identifier (stored in session).
     * label = display name, icon = FontAwesome class,
     * perm  = permission required (null = everyone), dashboard = redirect after switch.
     */
    public const APPS = [
        'solar' => [
            'label'     => 'Solar',
            'icon'      => 'fas fa-sun',
            'perm'      => null,
            'dashboard' => 'dashboard',
        ],
        'heatpump' => [
            'label'     => 'Heatpump',
            'icon'      => 'fas fa-fire',
            'perm'      => 'heatpump.access',
            'dashboard' => 'hp/dashboard',
        ],
    ];

    /**
     * Get the currently active application identifier.
     */
    public static function current(): string
    {
        return session('active_app') ?? 'solar';
    }

    /**
     * Switch to a different application.
     *
     * @return bool True if the switch was allowed.
     */
    public static function switchTo(string $app): bool
    {
        if (! isset(self::APPS[$app])) {
            return false;
        }

        $perm = self::APPS[$app]['perm'];

        if ($perm !== null && ! auth()->user()->can($perm)) {
            return false;
        }

        session()->set('active_app', $app);

        return true;
    }

    /**
     * Get the dashboard URL for an application.
     */
    public static function dashboardUrl(string $app): string
    {
        return self::APPS[$app]['dashboard'] ?? 'dashboard';
    }

    /**
     * Get the list of applications the current user can access.
     *
     * @return array<string, array> Keyed by app identifier.
     */
    public static function userApps(): array
    {
        $user = auth()->user();
        $apps = [];

        foreach (self::APPS as $key => $app) {
            if ($app['perm'] === null || $user->can($app['perm'])) {
                $apps[$key] = $app;
            }
        }

        return $apps;
    }

    /**
     * Does the current user have access to more than one application?
     */
    public static function hasMultipleApps(): bool
    {
        return count(self::userApps()) > 1;
    }

    /**
     * Is the given application currently active?
     */
    public static function isActive(string $app): bool
    {
        return self::current() === $app;
    }

    /**
     * Get modules the current user can grant access to.
     * Only returns apps that require a permission AND the current user has that permission.
     */
    public static function allApps(): array
    {
        $user = auth()->user();
        $apps = [];
        foreach (self::APPS as $key => $app) {
            if ($app['perm'] !== null && $user->can($app['perm'])) {
                $apps[$key] = $app;
            }
        }
        return $apps;
    }
}
