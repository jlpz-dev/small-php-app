<?php

require_once __DIR__ . '/../db/seed.php';

class Database {
    private static ?PDO $connection = null;

    public static function connect(): PDO {
        if (self::$connection === null) {
            $dbPath  = getenv('DB_PATH') ?: __DIR__ . '/../db/data.db';
            $csvPath = getenv('CSV_PATH') ?: null;

            $db = new PDO('sqlite:' . $dbPath);
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            self::bootstrap($db, $csvPath);
            self::$connection = $db;
        }
        return self::$connection;
    }

    private static function bootstrap(PDO $db, ?string $csvPath): void {
        $tableExists = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='data'")->fetchColumn();
        if (!$tableExists && $csvPath && file_exists($csvPath)) {
            seed($db, $csvPath);
        }
    }
}
