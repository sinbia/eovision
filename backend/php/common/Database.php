<?php

declare(strict_types=1);

class Database
{
    private static $connection = null;

    /**
     * 외부 인스턴스 생성 방지
     */
    private function __construct()
    {
    }

    /**
     * PDO Connection 반환
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {

            $config = require __DIR__
                . '/../config/database.php';

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['dbname'],
                $config['charset']
            );

            self::$connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE =>
                        PDO::ERRMODE_EXCEPTION,

                    PDO::ATTR_DEFAULT_FETCH_MODE =>
                        PDO::FETCH_ASSOC,

                    PDO::ATTR_EMULATE_PREPARES =>
                        false,

                    PDO::ATTR_PERSISTENT =>
                        false
                ]
            );
        }

        return self::$connection;
    }

    /**
     * DB Connection 해제
     */
    public static function closeConnection(): void
    {
        self::$connection = null;
    }
}