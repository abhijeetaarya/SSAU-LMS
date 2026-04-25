<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Session\Handlers\BaseHandler;
use CodeIgniter\Session\Handlers\FileHandler;
use CodeIgniter\Session\Handlers\DatabaseHandler;
use CodeIgniter\Session\Handlers\RedisHandler;

class Session extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * Session Driver
     * --------------------------------------------------------------------------
     *
     * The session storage driver to use:
     * - `CodeIgniter\Session\Handlers\FileHandler`
     * - `CodeIgniter\Session\Handlers\DatabaseHandler`
     * - `CodeIgniter\Session\Handlers\MemcachedHandler`
     * - `CodeIgniter\Session\Handlers\RedisHandler`
     *
     * Override via .env:
     *   session.driver = redis      → RedisHandler
     *   session.driver = database   → DatabaseHandler
     *   session.driver = file       → FileHandler
     *
     * Auto-detects Redis availability at runtime.
     *
     * @var class-string<BaseHandler>
     */
    public string $driver = DatabaseHandler::class;

    /**
     * --------------------------------------------------------------------------
     * Session Cookie Name
     * --------------------------------------------------------------------------
     *
     * The session cookie name, must contain only [0-9a-z_-] characters
     */
    public string $cookieName = 'ssau_session';

    /**
     * --------------------------------------------------------------------------
     * Session Expiration
     * --------------------------------------------------------------------------
     *
     * The number of SECONDS you want the session to last.
     * Setting to 0 (zero) means expire when the browser is closed.
     *
     * 28800 = 8 hours (a full work day)
     */
    public int $expiration = 28800;

    /**
     * --------------------------------------------------------------------------
     * Session Save Path
     * --------------------------------------------------------------------------
     *
     * The location to save sessions to and is driver dependent.
     *
     * For the 'files' driver, it's a path to a writable directory.
     * WARNING: Only absolute paths are supported!
     *
     * For the 'database' driver, it's a table name.
     * Please read up the manual for the format with other session drivers.
     *
     * Override via .env:  session.savePath = ssau_session
     *
     * IMPORTANT: You are REQUIRED to set a valid save path!
     */
    public string $savePath = 'ssau_session';

    /**
     * --------------------------------------------------------------------------
     * Session Driver Shorthand Map
     * --------------------------------------------------------------------------
     *
     * Allows .env to use short names: redis, database, file
     * instead of full class names.
     */
    private const DRIVER_MAP = [
        'redis'    => RedisHandler::class,
        'database' => DatabaseHandler::class,
        'file'     => FileHandler::class,
    ];

    public function __construct()
    {
        parent::__construct();

        $this->resolveDriver();

        // Allow .env override: session.matchIP = true
        $envMatchIP = env('session.matchIP');
        if ($envMatchIP !== null) {
            $this->matchIP = filter_var($envMatchIP, FILTER_VALIDATE_BOOLEAN);
        }
    }

    /**
     * Resolve the session driver with auto-detection fallback.
     *
     * Priority:
     *   1. .env explicit value (redis/database/file)
     *   2. Auto-detect Redis if available
     *   3. Fall back to DatabaseHandler
     */
    protected function resolveDriver(): void
    {
        // Check if .env set a shorthand (redis, database, file)
        $envDriver = env('session.driver');

        if ($envDriver && isset(self::DRIVER_MAP[$envDriver])) {
            // Explicit .env shorthand
            $this->driver = self::DRIVER_MAP[$envDriver];
        } elseif ($envDriver && class_exists($envDriver)) {
            // Full class name from .env
            $this->driver = $envDriver;
        }

        // If driver is Redis, verify it's actually available
        if ($this->driver === RedisHandler::class) {
            if ($this->isRedisAvailable()) {
                // Ensure savePath is set for Redis
                if ($this->savePath === 'ssau_session' || $this->savePath === '') {
                    $this->savePath = 'tcp://127.0.0.1:6379';
                }
            } else {
                // Redis not available — fall back to database
                $this->driver   = DatabaseHandler::class;
                $this->savePath = 'ssau_session';
            }
            return;
        }

        // If no explicit .env value, auto-detect Redis
        if (! $envDriver && $this->isRedisAvailable()) {
            $this->driver   = RedisHandler::class;
            $this->savePath = 'tcp://127.0.0.1:6379';
            return;
        }

        // Ensure savePath matches the driver
        if ($this->driver === DatabaseHandler::class && str_starts_with($this->savePath, 'tcp://')) {
            $this->savePath = 'ssau_session';
        }
    }

    /**
     * Check if Redis extension is loaded and server is reachable.
     */
    protected function isRedisAvailable(): bool
    {
        if (! extension_loaded('redis')) {
            return false;
        }

        try {
            $redis = new \Redis();
            $redis->connect('127.0.0.1', 6379, 1.0);
            $result = $redis->ping();
            $redis->close();
            return (bool) $result;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * --------------------------------------------------------------------------
     * Session Match IP
     * --------------------------------------------------------------------------
     *
     * Whether to match the user's IP address when reading the session data.
     *
     * WARNING: If you're using the database driver, don't forget to update
     *          your session table's PRIMARY KEY when changing this setting.
     */
    public bool $matchIP = false;

    /**
     * --------------------------------------------------------------------------
     * Session Time to Update
     * --------------------------------------------------------------------------
     *
     * How many seconds between CI regenerating the session ID.
     *
     * IMPORTANT: Concurrent AJAX requests (DataTables, dashboard cards, etc.)
     * can race against session ID regeneration. When one request triggers
     * regeneration, other in-flight requests still carry the old session ID
     * and get rejected, causing unexpected logouts.
     *
     * Set to 14400 (4 hours) to reduce regeneration frequency.
     * Security note: CSRF protection + HTTPS mitigate session fixation risk.
     */
    public int $timeToUpdate = 14400;

    /**
     * --------------------------------------------------------------------------
     * Session Regenerate Destroy
     * --------------------------------------------------------------------------
     *
     * Whether to destroy session data associated with the old session ID
     * when auto-regenerating the session ID. When set to FALSE, the data
     * will be later deleted by the garbage collector.
     */
    public bool $regenerateDestroy = false;

    /**
     * --------------------------------------------------------------------------
     * Session Database Group
     * --------------------------------------------------------------------------
     *
     * DB Group for the database session.
     */
    public ?string $DBGroup = null;

    /**
     * --------------------------------------------------------------------------
     * Lock Retry Interval (microseconds)
     * --------------------------------------------------------------------------
     *
     * This is used for RedisHandler.
     *
     * Time (microseconds) to wait if lock cannot be acquired.
     * The default is 100,000 microseconds (= 0.1 seconds).
     */
    public int $lockRetryInterval = 100_000;

    /**
     * --------------------------------------------------------------------------
     * Lock Max Retries
     * --------------------------------------------------------------------------
     *
     * This is used for RedisHandler.
     *
     * Maximum number of lock acquisition attempts.
     * The default is 300 times. That is lock timeout is about 30 (0.1 * 300)
     * seconds.
     */
    public int $lockMaxRetries = 300;
}
