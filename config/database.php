<?php
/**
 * Database Configuration and PDO Connection Handler
 * Ice Cream BMS - PHP & MySQL Backend
 */

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $dockerHostAvailable = (gethostbyname('mysql') !== 'mysql');
        $host = getenv('DB_HOST') ?: ($dockerHostAvailable ? 'mysql' : '31.220.77.166');
        $dbname = getenv('DB_NAME') ?: 'icecream';
        $username = getenv('DB_USER') ?: 'dbadmin';
        $password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'ChooseANewStrongPassword_2026!';

        $candidateHosts = [$host];
        if ($dockerHostAvailable && $host !== '31.220.77.166') {
            $candidateHosts[] = '31.220.77.166';
        }
        $configuredPort = getenv('DB_PORT') ?: '3306';
        $candidatePorts = array_unique([$configuredPort, '3306']);

        $lastException = null;

        foreach ($candidateHosts as $targetHost) {
            foreach ($candidatePorts as $port) {
                try {
                    $dsn = "mysql:host={$targetHost};port={$port};dbname={$dbname};charset=utf8mb4";
                    $pdo = new PDO($dsn, $username, $password, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::ATTR_TIMEOUT => 3,
                    ]);

                    self::$instance = $pdo;
                    return self::$instance;
                } catch (PDOException $e) {
                    $lastException = $e;
                    continue;
                    
                }
            }
        }

        // If all candidate hosts/ports failed, log and throw
        error_log("Database connection failed for " . implode('/', $candidateHosts) . " on port " . implode('/', $candidatePorts) . ": " . ($lastException ? $lastException->getMessage() : 'Unknown error'));
        throw new Exception("Database connection failed (" . implode('/', $candidateHosts) . ":" . implode('/', $candidatePorts) . "). Error: " . ($lastException ? $lastException->getMessage() : ''));
    }
}
