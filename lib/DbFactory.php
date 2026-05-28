<?php
declare(strict_types=1);

/**
 * Ligação PDO singleton (usa constantes DB_* definidas em config.php).
 */
function aquaiot_db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    try {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        if (APP_ENV === 'development') {
            die('DB Error: ' . $e->getMessage());
        }
        http_response_code(503);
        die(json_encode(['error' => 'Serviço temporariamente indisponível']));
    }

    return $pdo;
}
