<?php
require_once __DIR__ . '/db_config.php';

function getDBConnection($useDbName = true) {
    global $host, $db, $user, $pass, $charset, $possible_ports;

    $pdo = null;
    $lastError = null;
    $connected = false;

    foreach ($possible_ports as $port) {
        try {
            $dsn = "mysql:host=$host;port=$port;charset=$charset";
            if ($useDbName) {
                $dsn .= ";dbname=$db";
            }

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            $pdo = new PDO($dsn, $user, $pass, $options);
            $connected = true;
            break; // Stop if connected
        } catch (\PDOException $e) {
            $lastError = $e;
            // Continue to next port
        }
    }

    if (!$connected) {
        throw $lastError ?: new \Exception("Could not connect to MySQL on any port.");
    }

    return $pdo;
}
?>
