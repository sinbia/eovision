<?php

declare(strict_types=1);

require_once __DIR__ . '/../common/Database.php';
require_once __DIR__ . '/../common/Response.php';

try {

    $pdo = Database::getConnection();

    $sql = "
        SELECT
            DATABASE() AS database_name,
            VERSION()  AS database_version,
            NOW()      AS server_time
    ";

    $stmt = $pdo->query($sql);
    $result = $stmt->fetch();

    Response::success([
        'application' => 'EOVISION Chronicle',
        'phpVersion' => PHP_VERSION,
        'database' => [
            'status' => 'CONNECTED',
            'name' => $result['database_name'],
            'version' => $result['database_version'],
            'serverTime' => $result['server_time']
        ]
    ]);

} catch (Throwable $e) {

    error_log($e->getMessage());

    Response::error(
        'DB_ERROR',
        '데이터베이스 연결에 실패했습니다.',
        500
    );
}