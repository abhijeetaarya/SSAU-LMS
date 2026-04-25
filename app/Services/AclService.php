<?php

namespace App\Services;

class AclService
{
    /** Settings keys used by Shield AuthGroups */
    private string $kGroups      = 'AuthGroups.groups';
    private string $kPermissions = 'AuthGroups.permissions';
    private string $kMatrix      = 'AuthGroups.matrix';
	
	public function groups(): array      { return $this->getArraySetting($this->kGroups); }
	public function permissions(): array { return $this->getArraySetting($this->kPermissions); }
	public function matrix(): array      { return $this->getArraySetting($this->kMatrix); }

    public function saveGroups(array $groups): void         { setting()->set($this->kGroups, $groups); }
    public function savePermissions(array $perms): void     { setting()->set($this->kPermissions, $perms); }
    public function saveMatrix(array $matrix): void         { setting()->set($this->kMatrix, $matrix); }
	
	private function getArraySetting(string $key): array
	{
		$val = setting($key);

		if (is_array($val)) {
			return $val;
		}

		// Handle serialized arrays like: a:0:{}
		if (is_string($val) && str_starts_with($val, 'a:')) {
			$u = @unserialize($val);
			if (is_array($u)) return $u;
		}

		// Handle JSON arrays (if ever stored as json)
		if (is_string($val)) {
			$j = json_decode($val, true);
			if (is_array($j)) return $j;
		}

		return [];
	}
	
    public function dependencies(): array
    {
        $path = APPPATH . 'Config/AclDependencies.php';
        return file_exists($path) ? (require $path) : [];
    }

    public function normalizePermission(string $name): string
    {
        $name = strtolower(trim($name));
        $name = preg_replace('/[^a-z0-9\.\_]/', '', $name);
        return $name;
    }

    public function normalizeGroup(string $group): string
    {
        $group = strtolower(trim($group));
        $group = preg_replace('/[^a-z0-9\_]/', '', $group);
        return $group;
    }

    // ---- Permissions CRUD (Settings)
    public function upsertPermission(string $name, string $description = ''): void
    {
        $name = $this->normalizePermission($name);
        $perms = $this->permissions();
        $perms[$name] = ['description' => $description];
        $this->savePermissions($perms);
    }

    public function deletePermission(string $name): void
    {
        $name = $this->normalizePermission($name);
        $perms = $this->permissions();
        unset($perms[$name]);

        $matrix = $this->matrix();
        foreach ($matrix as $g => $list) {
            $matrix[$g] = array_values(array_diff($list ?? [], [$name]));
        }

        $this->savePermissions($perms);
        $this->saveMatrix($matrix);
    }

    // ---- Groups CRUD (Settings)
    public function upsertGroup(string $group, string $title, string $description = '', string $status = 'active'): void
    {
        $group = $this->normalizeGroup($group);
        $groups = $this->groups();
        $groups[$group] = [
            'title'       => $title,
            'description' => $description,
            'status'      => $status,
        ];
        $this->saveGroups($groups);
    }

    /**
     * Soft-delete: sets group status to 'inactive'. Matrix is preserved.
     */
    public function deactivateGroup(string $group): void
    {
        $group  = $this->normalizeGroup($group);
        $groups = $this->groups();

        if (!isset($groups[$group])) return;

        $groups[$group]['status'] = 'inactive';
        $this->saveGroups($groups);
    }

    /**
     * Restore: sets group status back to 'active'.
     */
    public function restoreGroup(string $group): void
    {
        $group  = $this->normalizeGroup($group);
        $groups = $this->groups();

        if (!isset($groups[$group])) return;

        $groups[$group]['status'] = 'active';
        $this->saveGroups($groups);
    }

    /**
     * Hard-delete: permanently removes the group and its matrix entry.
     */
    public function deleteGroup(string $group): void
    {
        $group = $this->normalizeGroup($group);

        $groups = $this->groups();
        unset($groups[$group]);

        $matrix = $this->matrix();
        unset($matrix[$group]);

        $this->saveGroups($groups);
        $this->saveMatrix($matrix);
    }

    // ---- Dependencies expansion
    public function expandWithDependencies(array $permissions): array
    {
        $deps = $this->dependencies();
        $permissions = array_values(array_unique(array_map([$this, 'normalizePermission'], $permissions)));

        $expanded = $permissions;
        foreach ($permissions as $p) {
            foreach (($deps[$p] ?? []) as $need) {
                $expanded[] = $need;
            }
        }
        return array_values(array_unique(array_map([$this, 'normalizePermission'], $expanded)));
    }

    // ---- Matrix save
    public function setGroupPermissions(string $group, array $permissions): void
    {
        $group = $this->normalizeGroup($group);
        $permissions = $this->expandWithDependencies($permissions);

        $matrix = $this->matrix();
        $matrix[$group] = $permissions;

        $this->saveMatrix($matrix);
    }

    // ---- Clone group
    public function cloneGroup(string $from, string $to, ?string $title = null): void
    {
        $from = $this->normalizeGroup($from);
        $to   = $this->normalizeGroup($to);

        $groups = $this->groups();
        $matrix = $this->matrix();

        if (!isset($groups[$from])) {
            throw new \RuntimeException("Source group not found: {$from}");
        }

        $groups[$to] = [
            'title'       => $title ?? (($groups[$from]['title'] ?? $from) . ' Copy'),
            'description' => ($groups[$from]['description'] ?? ''),
            'status'      => 'active',
        ];
        $matrix[$to] = $matrix[$from] ?? [];

        $this->saveGroups($groups);
        $this->saveMatrix($matrix);
    }

    // ---- Web-safe sync permissions from controllers with $aclMap
    public function syncFromControllers(): int
    {
        $files = array_merge(
            $this->phpFiles(APPPATH . 'Controllers'),
            $this->phpFiles(APPPATH . 'Modules')
        );

        $permissions = $this->permissions();
        $added = 0;

        foreach ($files as $file) {
            try {
                $content = file_get_contents($file);

                // Only process files that contain aclMap
                if (strpos($content, 'aclMap') === false) continue;

                // Extract namespace and class name
                if (!preg_match('/namespace\s+([^;]+);/m', $content, $ns)) continue;
                if (!preg_match('/class\s+([A-Za-z0-9_]+)/m', $content, $cl)) continue;

                $fqcn = trim($ns[1]) . '\\' . trim($cl[1]);

                // Autoload the class without instantiating
                if (!class_exists($fqcn, true)) {
                    require_once $file;
                }
                if (!class_exists($fqcn)) continue;

                // Use Reflection to read $aclMap without constructing the object
                $ref = new \ReflectionClass($fqcn);
                if (!$ref->hasProperty('aclMap')) continue;

                $prop = $ref->getProperty('aclMap');

                // Get default value from the property (works for both public and protected)
                $aclMap = $prop->getDefaultValue();
                if (!is_array($aclMap) || empty($aclMap)) continue;

                foreach ($aclMap as $method => $perm) {
                    $perm = $this->normalizePermission((string) $perm);
                    if ($perm === '') continue;

                    if (!isset($permissions[$perm])) {
                        $permissions[$perm] = ['description' => "Auto: {$fqcn}::{$method}"];
                        $added++;
                    }
                }
            } catch (\Throwable $e) {
                log_message('warning', "ACL sync skipped {$file}: " . $e->getMessage());
                continue;
            }
        }

        $this->savePermissions($permissions);
        return $added;
    }

    private function phpFiles(string $dir): array
    {
        if (!is_dir($dir)) return [];
        $rii = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
        $out = [];
        foreach ($rii as $file) {
            if ($file->isDir()) continue;
            if (strtolower($file->getExtension()) === 'php') $out[] = $file->getPathname();
        }
        return $out;
    }

    // ---- Polished UI helpers
    public function moduleBuckets(array $permissions): array
    {
        $buckets = [];
        foreach ($permissions as $name => $meta) {
            $module = explode('.', $name, 2)[0] ?? 'other';
            $buckets[$module][$name] = $meta;
        }
        ksort($buckets);
        return $buckets;
    }

    /**
     * Filter and group permissions by active app context.
     *
     * Solar: excludes heatpump.*, groups by 1st segment (leads, sidebar, master)
     * Heatpump: only heatpump.*, groups by 2nd segment (leads, invoice, calendar)
     */
    public function contextBuckets(array $permissions, ?string $app = null): array
    {
        if ($app === null) {
            $app = \App\Services\AppSwitcherService::current();
        }

        $buckets = [];

        foreach ($permissions as $name => $meta) {
            $segments = explode('.', $name);
            $isHp = ($segments[0] ?? '') === 'heatpump';

            if ($app === 'heatpump') {
                if (! $isHp) continue;
                $module = $segments[1] ?? 'general';
            } else {
                if ($isHp) continue;
                $module = $segments[0] ?? 'other';
            }

            $buckets[$module][$name] = $meta;
        }

        ksort($buckets);
        return $buckets;
    }

    public function effectivePermissions(\CodeIgniter\Shield\Entities\User $user, array $denied = []): array
    {
        $matrix = $this->matrix();

        $groupPerms = [];
        foreach ((array) $user->getGroups() as $g) {
            $groupPerms = array_merge($groupPerms, $matrix[$g] ?? []);
        }

        $direct = method_exists($user, 'getPermissions') ? (array) $user->getPermissions() : [];
        $all = array_values(array_unique(array_merge($groupPerms, $direct)));

        // Deny wins
        if ($denied) {
            $all = array_values(array_diff($all, $denied));
        }

        sort($all);
        return $all;
    }
	
	public function groupOnlyPermissions(\CodeIgniter\Shield\Entities\User $user): array
	{
		$matrix = $this->matrix();
		$groupPerms = [];

		foreach ((array) $user->getGroups() as $g) {
			$groupPerms = array_merge($groupPerms, $matrix[$g] ?? []);
		}

		$groupPerms = array_values(array_unique($groupPerms));
		sort($groupPerms);
		return $groupPerms;
	}

	public function directUserPermissions(\CodeIgniter\Shield\Entities\User $user): array
	{
		$direct = method_exists($user, 'getPermissions') ? (array) $user->getPermissions() : [];
		$direct = array_values(array_unique($direct));
		sort($direct);
		return $direct;
	}

	public function compareEffective(
		\CodeIgniter\Shield\Entities\User $user,
		array $denied
	): array {
		$groupOnly = $this->groupOnlyPermissions($user);
		$direct    = $this->directUserPermissions($user);

		$final = array_values(array_unique(array_merge($groupOnly, $direct)));
		if ($denied) {
			$final = array_values(array_diff($final, $denied));
		}

		sort($denied);
		sort($final);

		return [
			'groupOnly' => $groupOnly,
			'direct'    => $direct,
			'denied'    => array_values(array_unique($denied)),
			'final'     => $final,
		];
	}
	
}
