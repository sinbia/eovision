<?php

declare(strict_types=1);

class UserRepository
{
    private $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo
            ?? Database::getConnection();
    }

    /**
     * 로그인 ID 기준 사용자 조회
     */
    public function findByLoginId(
        string $loginId
    ): ?array {

        $sql = "
            SELECT
                user_id,
                login_id,
                password_hash,
                user_name,
                email,
                user_status,
                created_at,
                updated_at
            FROM tb_user
            WHERE login_id = :login_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'login_id' => $loginId
        ]);

        $result = $stmt->fetch();

        return $result === false
            ? null
            : $result;
    }

    /**
     * 사용자 PK 기준 사용자 조회
     */
    public function findById(
        string $userId
    ): ?array {

        $sql = "
            SELECT
                user_id,
                login_id,
                user_name,
                email,
                user_status,
                created_at,
                updated_at
            FROM tb_user
            WHERE user_id = :user_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $userId
        ]);

        $result = $stmt->fetch();

        return $result === false
            ? null
            : $result;
    }
}