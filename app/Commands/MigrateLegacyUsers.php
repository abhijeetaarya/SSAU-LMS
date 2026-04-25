<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;

/**
 * Migrate users from legacy database (au_startsolarlms) to new database (ssau_v2).
 *
 * Migrates:
 *   - users → users (preserving IDs)
 *   - users + groups → auth_identities (Shield email_password identity, force_reset=1)
 *   - users_groups + groups → auth_groups_users (group name mapping)
 *   - tbl_users_profile → tbl_users_profile (preserving user_id)
 *
 * Usage:
 *   php spark migrate:legacy-users              Run migration
 *   php spark migrate:legacy-users --dry-run     Preview only
 */
class MigrateLegacyUsers extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:legacy-users';
    protected $description = 'Migrate users from legacy DB (au_startsolarlms) to new DB (ssau_v2)';
    protected $usage       = 'migrate:legacy-users [--dry-run]';

    protected BaseConnection $oldDb;
    protected BaseConnection $newDb;
    protected bool $dryRun = false;
    protected array $logs = [];
    protected int $totalInserted = 0;
    protected int $totalFailed   = 0;

    /**
     * Map old group names (case-insensitive) to new Shield group names.
     * Old groups not listed here are mapped to their lowercase version.
     */
    protected const GROUP_MAP = [
        'admin'             => 'superadmin',
        'Admin'             => 'admin',
        'Manager'           => 'manager',
        'CallCentermanger'  => 'manager',
        'Vendor'            => 'vendor',
        'Quality'           => 'vendor',
        'TeamLeader'        => 'vendor',
        'Agent'             => 'agent',
        'Outdoor'           => 'agent',
        'Salesrep'          => 'salesrep',
        'SSI Co-ordinator'  => 'admin',
        'Installer'         => 'installer',
        'Account'           => 'account',
        'Contractor'        => 'installer',
        'Post install team' => 'installer',
    ];

    /**
     * Default password hash for migrated users (they must reset).
     * Using Shield's default bcrypt format.
     */
    protected function defaultPasswordHash(): string
    {
        return password_hash('ChangeMe@2026!', PASSWORD_BCRYPT);
    }

    public function run(array $params)
    {
        $this->dryRun = CLI::getOption('dry-run') !== null;

        if ($this->dryRun) {
            CLI::write('DRY RUN MODE — No data will be modified.', 'yellow');
            CLI::newLine();
        }

        $this->oldDb = db_connect('legacy');
        $this->newDb = db_connect('default');

        CLI::write('=== Legacy Users Migration ===', 'light_green');
        CLI::write("Source: {$this->oldDb->database}");
        CLI::write("Target: {$this->newDb->database}");
        CLI::newLine();

        // Show group mapping
        CLI::write('--- Group Mapping ---', 'light_cyan');
        $oldGroups = $this->oldDb->query("SELECT DISTINCT g.name, COUNT(ug.user_id) as cnt FROM groups g LEFT JOIN users_groups ug ON ug.group_id = g.id GROUP BY g.name ORDER BY g.id")->getResultArray();
        foreach ($oldGroups as $g) {
            $newGroup = self::GROUP_MAP[$g['name']] ?? strtolower($g['name']);
            CLI::write("  {$g['name']} ({$g['cnt']} users) → {$newGroup}");
        }
        CLI::newLine();

        // Step 1: Truncate target tables
        if (!$this->dryRun) {
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 0");
            $this->newDb->query("TRUNCATE TABLE tbl_users_profile");
            $this->newDb->query("TRUNCATE TABLE auth_groups_users");
            $this->newDb->query("TRUNCATE TABLE auth_identities");
            $this->newDb->query("DELETE FROM users");
            $this->newDb->query("ALTER TABLE users AUTO_INCREMENT = 1");
            $this->newDb->query("SET FOREIGN_KEY_CHECKS = 1");
            CLI::write('Cleared users, auth_identities, auth_groups_users, tbl_users_profile', 'light_gray');
        }

        // Step 2: Migrate users
        $this->migrateUsers();

        // Step 3: Migrate profiles
        $this->migrateProfiles();

        // Summary
        CLI::newLine();
        CLI::write('=== Migration Summary ===', 'light_green');
        CLI::write("Inserted: {$this->totalInserted}", 'green');
        CLI::write("Failed:   {$this->totalFailed}", $this->totalFailed > 0 ? 'red' : 'green');
        CLI::newLine();
        CLI::write('NOTE: All migrated users have force_reset=1.', 'yellow');
        CLI::write('They must set a new password on first login.', 'yellow');

        $logFile = WRITEPATH . 'logs/migration_users_' . date('Y-m-d_His') . '.log';
        file_put_contents($logFile, implode("\n", $this->logs));
        CLI::write("Log: {$logFile}");
    }

    protected function migrateUsers(): void
    {
        // Fetch all old users with their group
        $oldUsers = $this->oldDb->query("
            SELECT u.*, g.name AS group_name
            FROM users u
            LEFT JOIN users_groups ug ON ug.user_id = u.id
            LEFT JOIN groups g ON g.id = ug.group_id
            ORDER BY u.id ASC
        ")->getResultArray();

        CLI::write("[Users] users → users + auth_identities + auth_groups_users: " . count($oldUsers) . " rows");

        $userInserted = 0;
        $identityInserted = 0;
        $groupInserted = 0;
        $failed = 0;

        $defaultPwHash = $this->defaultPasswordHash();

        foreach ($oldUsers as $old) {
            $userId = (int) $old['id'];
            $email  = trim($old['email'] ?? '');
            $username = trim($old['username'] ?? '');
            $groupName = $old['group_name'] ?? '';
            $newGroup = self::GROUP_MAP[$groupName] ?? strtolower($groupName);

            // Convert timestamps
            $createdAt = $old['created_on'] ? date('Y-m-d H:i:s', (int) $old['created_on']) : date('Y-m-d H:i:s');
            $lastLogin = $old['last_login'] ? date('Y-m-d H:i:s', (int) $old['last_login']) : null;

            // 1. Insert into users table
            $userRow = [
                'id'           => $userId,
                'first_name'   => $old['first_name'] ?? '',
                'last_name'    => $old['last_name'] ?? '',
                'phone_no'     => $old['phone'] ?? '',
                'alias_name'   => $old['alias_name'] ?? '',
                'vendor_id'    => (int) ($old['vendor_id'] ?? 0),
                'profile_pic'  => $old['profile_pic'] ?? '',
                'username'     => $username,
                'status'       => '',
                'status_message' => '',
                'active'       => (int) ($old['active'] ?? 0),
                'last_active'  => $lastLogin,
                'created_at'   => $createdAt,
                'updated_at'   => $createdAt,
                'deleted_at'   => null,
                'reporting_manager_id' => null,
            ];

            if (!$this->dryRun) {
                try {
                    $this->newDb->table('users')->insert($userRow);
                    $userInserted++;
                } catch (\Throwable $e) {
                    $failed++;
                    $this->log("FAIL users id={$userId}: {$e->getMessage()}");
                    CLI::write("  FAIL user id={$userId} ({$username}): {$e->getMessage()}", 'red');
                    continue; // Skip identity and group if user insert fails
                }
            } else {
                $userInserted++;
            }

            // 2. Insert auth_identity (email_password type for Shield)
            if (!empty($email)) {
                $identityRow = [
                    'user_id'      => $userId,
                    'type'         => 'email_password',
                    'name'         => null,
                    'secret'       => $email,
                    'secret2'      => $defaultPwHash,
                    'expires'      => null,
                    'extra'        => null,
                    'force_reset'  => 1, // Force password reset on first login
                    'last_used_at' => $lastLogin,
                    'created_at'   => $createdAt,
                    'updated_at'   => $createdAt,
                ];

                if (!$this->dryRun) {
                    try {
                        $this->newDb->table('auth_identities')->insert($identityRow);
                        $identityInserted++;
                    } catch (\Throwable $e) {
                        $this->log("FAIL auth_identities user_id={$userId}: {$e->getMessage()}");
                        CLI::write("  FAIL identity user_id={$userId}: {$e->getMessage()}", 'red');
                    }
                } else {
                    $identityInserted++;
                }
            }

            // 3. Insert auth_groups_users
            if (!empty($newGroup)) {
                $groupRow = [
                    'user_id'    => $userId,
                    'group'      => $newGroup,
                    'created_at' => $createdAt,
                ];

                if (!$this->dryRun) {
                    try {
                        $this->newDb->table('auth_groups_users')->insert($groupRow);
                        $groupInserted++;
                    } catch (\Throwable $e) {
                        $this->log("FAIL auth_groups_users user_id={$userId}: {$e->getMessage()}");
                        CLI::write("  FAIL group user_id={$userId}: {$e->getMessage()}", 'red');
                    }
                } else {
                    $groupInserted++;
                }
            }
        }

        $this->totalInserted += $userInserted + $identityInserted + $groupInserted;
        $this->totalFailed += $failed;

        CLI::write("  Users: {$userInserted}, Identities: {$identityInserted}, Groups: {$groupInserted}, Failed: {$failed}", $failed > 0 ? 'yellow' : 'green');
        $this->log("OK users: users={$userInserted}, identities={$identityInserted}, groups={$groupInserted}, failed={$failed}");

        // Reset auto_increment
        if (!$this->dryRun) {
            $maxId = $this->newDb->query("SELECT MAX(id) as m FROM users")->getRow()->m ?? 0;
            $this->newDb->query("ALTER TABLE users AUTO_INCREMENT = " . ($maxId + 1));
        }
    }

    protected function migrateProfiles(): void
    {
        $oldProfiles = $this->oldDb->query("SELECT * FROM tbl_users_profile ORDER BY id ASC")->getResultArray();

        CLI::write("[Profiles] tbl_users_profile → tbl_users_profile: " . count($oldProfiles) . " rows");

        if (empty($oldProfiles)) {
            CLI::write("  No profiles to migrate", 'yellow');
            return;
        }

        $inserted = 0;
        $failed = 0;

        foreach ($oldProfiles as $old) {
            $userId = (int) ($old['u_id'] ?? $old['user_id'] ?? 0);
            if ($userId <= 0) {
                $failed++;
                continue;
            }

            $profileRow = [
                'user_id'                => $userId,
                'address'                => $old['address'] ?? null,
                'suburb'                 => $old['suburb'] ?? null,
                'state'                  => $old['state'] ?? null,
                'postcode'               => $old['postcode'] ?? null,
                'presonal_email'         => $old['presonal_email'] ?? null,
                'emergency_contact_name' => $old['emergency_contact_name'] ?? null,
                'emergency_contact_no'   => $old['emergency_contact_no'] ?? null,
                'joining_date'           => $old['joining_date'] ?? null,
                'date_of_birth'          => $old['date_of_birth'] ?? null,
                'marriage_anniversary'   => $old['marriage_anniversary'] ?? null,
                'last_working_date'      => $old['last_working_date'] ?? null,
                'bank_name'              => $old['bank_name'] ?? null,
                'account_name'           => $old['account_name'] ?? null,
                'account_no'             => $old['account_no'] ?? null,
                'bsb'                    => $old['bsb'] ?? null,
            ];

            if (!$this->dryRun) {
                try {
                    $this->newDb->table('tbl_users_profile')->insert($profileRow);
                    $inserted++;
                } catch (\Throwable $e) {
                    $failed++;
                    $this->log("FAIL tbl_users_profile user_id={$userId}: {$e->getMessage()}");
                    CLI::write("  FAIL profile user_id={$userId}: {$e->getMessage()}", 'red');
                }
            } else {
                $inserted++;
            }
        }

        $this->totalInserted += $inserted;
        $this->totalFailed += $failed;
        CLI::write("  Inserted: {$inserted}, Failed: {$failed}", $failed > 0 ? 'yellow' : 'green');
        $this->log("OK profiles: inserted={$inserted}, failed={$failed}");
    }

    protected function log(string $msg): void
    {
        $this->logs[] = '[' . date('Y-m-d H:i:s') . '] ' . $msg;
    }
}
