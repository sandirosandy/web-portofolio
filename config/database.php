<?php
/**
 * Database Connection using PDO SQLite
 */

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            try {
                $dbDir = dirname(DB_FILE);
                if (!is_dir($dbDir)) {
                    mkdir($dbDir, 0755, true);
                }

                $needInit = !file_exists(DB_FILE) || filesize(DB_FILE) === 0;

                self::$instance = new PDO('sqlite:' . DB_FILE, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);

                // Enable foreign key constraints
                self::$instance->exec('PRAGMA foreign_keys = ON;');
                // Enable WAL mode for better concurrency and performance
                self::$instance->exec('PRAGMA journal_mode = WAL;');

                if ($needInit) {
                    self::initializeDatabase(self::$instance);
                } else {
                    self::ensureSchemaMigrations(self::$instance);
                }
            } catch (PDOException $e) {
                // Log and show user-friendly error
                error_log('Database Connection Error: ' . $e->getMessage());
                die('A database error occurred. Please ensure SQLite PDO driver is enabled.');
            }
        }
        return self::$instance;
    }

    private static function initializeDatabase(PDO $pdo): void {
        $schemaFile = DATABASE_PATH . 'schema.sql';
        $initScript = DATABASE_PATH . 'init.php';

        if (file_exists($schemaFile)) {
            $sql = file_get_contents($schemaFile);
            $pdo->exec($sql);
        }

        // Run seed initialization if available
        if (file_exists($initScript)) {
            require_once $initScript;
            if (function_exists('seedDatabase')) {
                seedDatabase($pdo);
            }
        }
    }

    /**
     * Apply non-destructive column migrations for existing SQLite databases.
     */
    private static function ensureSchemaMigrations(PDO $pdo): void {
        $cols = $pdo->query('PRAGMA table_info(portfolio)')->fetchAll();
        $existingCols = array_column($cols, 'name');

        if (!in_array('video_file', $existingCols, true)) {
            $pdo->exec('ALTER TABLE portfolio ADD COLUMN video_file TEXT');
        }
        if (!in_array('video_url', $existingCols, true)) {
            $pdo->exec('ALTER TABLE portfolio ADD COLUMN video_url TEXT');
        }
    }
}

// Global helper to get DB instance
function getDB(): PDO {
    return Database::getConnection();
}
