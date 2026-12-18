<?php

declare(strict_types=1);

class HealthController
{
    /**
     * 시스템 및 DB 연결 상태 조회
     */
    public static function index(
        array $params = []
    ): void {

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
    }
}