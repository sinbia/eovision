<?php

declare(strict_types=1);

class LoginAttemptRepository
{
    private $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * 로그인 시도 정보 초기 생성
     */
    public function ensureExists(
        string $type,
        string $key
    ): void {
        $sql = "
            INSERT INTO tb_login_attempt (
                attempt_type,
                attempt_key
            ) VALUES (
                :attempt_type,
                :attempt_key
            )
            ON DUPLICATE KEY UPDATE
                attempt_id = attempt_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'attempt_type' => $type,
            'attempt_key'  => $key,
        ]);
    }

    /**
     * 로그인 시도 정보 조회
     */
    public function find(
        string $type,
        string $key,
        bool $forUpdate = false
    ): ?array {
        $sql = "
            SELECT attempt_id,
                   attempt_type,
                   attempt_key,
                   fail_count,
                   first_failed_at,
                   last_failed_at,
                   locked_until,
                   created_at,
                   updated_at
              FROM tb_login_attempt
             WHERE attempt_type = :attempt_type
               AND attempt_key = :attempt_key
        ";

        if ($forUpdate) {
            if (!$this->pdo->inTransaction()) {
                throw new LogicException(
                    'FOR UPDATE requires a transaction.'
                );
            }

            $sql .= " FOR UPDATE";
        }

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'attempt_type' => $type,
            'attempt_key'  => $key,
        ]);

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * 로그인 실패 상태 갱신
     */
    public function updateFailure(
        string $type,
        string $key,
        int $failCount,
        string $firstFailedAt,
        string $lastFailedAt,
        ?string $lockedUntil
    ): void {
        $sql = "
            UPDATE tb_login_attempt
               SET fail_count = :fail_count,
                   first_failed_at = :first_failed_at,
                   last_failed_at = :last_failed_at,
                   locked_until = :locked_until,
                   updated_at = NOW()
             WHERE attempt_type = :attempt_type
               AND attempt_key = :attempt_key
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'fail_count'      => $failCount,
            'first_failed_at' => $firstFailedAt,
            'last_failed_at'  => $lastFailedAt,
            'locked_until'    => $lockedUntil,
            'attempt_type'    => $type,
            'attempt_key'     => $key,
        ]);
    }

    /**
     * 로그인 실패 상태 초기화
     */
    public function reset(
        string $type,
        string $key
    ): void {
        $sql = "
            UPDATE tb_login_attempt
               SET fail_count = 0,
                   first_failed_at = NULL,
                   last_failed_at = NULL,
                   locked_until = NULL,
                   updated_at = NOW()
             WHERE attempt_type = :attempt_type
               AND attempt_key = :attempt_key
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'attempt_type' => $type,
            'attempt_key'  => $key,
        ]);
    }

    /**
     * 보관 기간이 지난 로그인 시도 기록 삭제
     */
    public function deleteExpired(int $retentionDays): int
    {
        if ($retentionDays < 1) {
            throw new InvalidArgumentException(
                'Retention days must be greater than zero.'
            );
        }

        $cutoff = date(
            'Y-m-d H:i:s',
            strtotime('-' . $retentionDays . ' days')
        );

        $sql = "
            DELETE FROM tb_login_attempt
            WHERE COALESCE(
                    last_failed_at,
                    updated_at,
                    created_at
                ) < :cutoff
            AND (
                locked_until IS NULL
                OR locked_until <= NOW()
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'cutoff' => $cutoff,
        ]);

        return $stmt->rowCount();
    }   
}