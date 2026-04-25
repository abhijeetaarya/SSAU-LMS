<?php

/**
 * Heatpump Application — Master Route Loader
 *
 * Auto-discovered by the main app/Config/Routes.php scanner.
 * Scans each sub-module inside Heatpump/ for its own Config/Routes.php
 * and includes it, so sub-modules can define their own routes independently.
 *
 * Skipped directories: Config (this file), Core (base classes, no routes).
 */

$hpModulesPath = APPPATH . 'Modules/Heatpump/';
$skipDirs      = ['Config', 'Core'];

$hpModules = scandir($hpModulesPath);

foreach ($hpModules as $subModule) {
    if ($subModule === '.' || $subModule === '..' || in_array($subModule, $skipDirs, true)) {
        continue;
    }

    if (! is_dir($hpModulesPath . $subModule)) {
        continue;
    }

    $subRoutesPath = $hpModulesPath . $subModule . '/Config/Routes.php';

    if (file_exists($subRoutesPath)) {
        require $subRoutesPath;
    }
}
