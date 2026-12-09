<?php
declare(strict_types=1);
/** Single PDO connection. Every query elsewhere uses prepared statements. */
final class Database {
    private static ?PDO $pdo = null;
    private static array $cfg = [];
    public static function init(array $cfg): void {
        self::$cfg = $cfg;
    }
    public static function pdo(): PDO {
        if (self::$pdo === null) {
            $c = self::$cfg;
            self::$pdo = new PDO(
                "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
                $c['db_user'],
                $c['db_pass'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ],
            );
            // keep MySQL NOW() in the same time zone as PHP so reminder times match
            self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        }
        return self::$pdo;
    }
}
