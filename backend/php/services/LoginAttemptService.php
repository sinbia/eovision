<?php

declare(strict_types=1);

class LoginAttemptService
{
    private $repository;
    private $config;

    public function __construct(
        ?LoginAttemptRepository $repository = null
    ) {
        $this->repository = $repository
            ?? new LoginAttemptRepository();

        $config = require APP_ROOT . '/config/security.php';

        $this->config = $config['login'];
    }

    /**
     * 로그인 ID 정규화
     */
    private function normalizeLoginId(string $loginId): string
    {
        return mb_strtolower(trim($loginId), 'UTF-8');
    }

    /**
     * 로그인 제한 상태 확인 및 행 잠금
     *
     * 반드시 Transaction 내부에서 호출
     */
    public function check(
        string $loginId,
        string $ip
    ): void {
        $loginId = $this->normalizeLoginId($loginId);

        // 모든 요청에서 IP -> ACCOUNT 순서로 잠금
        $this->repository->ensureExists('IP', $ip);

        $ipAttempt = $this->repository->find(
            'IP',
            $ip,
            true
        );

        $this->assertNotLocked($ipAttempt);

        $this->repository->ensureExists(
            'ACCOUNT',
            $loginId
        );

        $accountAttempt = $this->repository->find(
            'ACCOUNT',
            $loginId,
            true
        );

        $this->assertNotLocked($accountAttempt);
    }

    /**
     * 로그인 제한 여부 검증
     */
    private function assertNotLocked(?array $attempt): void
    {
        if ($attempt === null || empty($attempt['locked_until'])) {
            return;
        }

        $retryAfter = strtotime($attempt['locked_until']) - time();

        if ($retryAfter > 0) {
            header('Retry-After: ' . $retryAfter);

            throw new ApiException(
                'LOGIN_RATE_LIMITED',
                '로그인 시도 횟수를 초과했습니다. 잠시 후 다시 시도해 주세요.',
                429,
                [
                    'retryAfter' => $retryAfter,
                ]
            );
        }
    }

    /**
     * 로그인 실패 처리
     *
     * check()와 동일한 Transaction 내부에서 호출
     */
    public function recordFailure(
        string $loginId,
        string $ip
    ): void {
        $loginId = $this->normalizeLoginId($loginId);

        $this->increaseFailure(
            'IP',
            $ip,
            (int) $this->config['ip_max_attempts']
        );

        $this->increaseFailure(
            'ACCOUNT',
            $loginId,
            (int) $this->config['account_max_attempts']
        );
    }

    /**
     * 실패 횟수 증가 및 제한 시간 설정
     */
    private function increaseFailure(
        string $type,
        string $key,
        int $maxAttempts
    ): void {
        $attempt = $this->repository->find(
            $type,
            $key,
            true
        );

        if ($attempt === null) {
            throw new LogicException(
                'Login attempt record not found.'
            );
        }

        $now = time();

        $windowSeconds = (int) $this->config['window_seconds'];
        $lockSeconds = (int) $this->config['lock_seconds'];

        $firstFailedAt = empty($attempt['first_failed_at'])
            ? null
            : strtotime($attempt['first_failed_at']);

        $lockedUntil = empty($attempt['locked_until'])
            ? null
            : strtotime($attempt['locked_until']);

        // 기존 집계 시간 또는 제한 시간이 만료된 경우
        if (
            $firstFailedAt === null
            || ($now - $firstFailedAt) >= $windowSeconds
            || ($lockedUntil !== null && $lockedUntil <= $now)
        ) {
            $failCount = 1;
            $firstFailedAt = $now;
        } else {
            $failCount = (int) $attempt['fail_count'] + 1;
        }

        // 최대 실패 횟수에 도달하면 로그인 제한
        $newLockedUntil = null;

        if ($failCount >= $maxAttempts) {
            $newLockedUntil = date(
                'Y-m-d H:i:s',
                $now + $lockSeconds
            );
        }

        $this->repository->updateFailure(
            $type,
            $key,
            $failCount,
            date('Y-m-d H:i:s', $firstFailedAt),
            date('Y-m-d H:i:s', $now),
            $newLockedUntil
        );
    }

    /**
     * 로그인 성공 처리
     */
    public function recordSuccess(string $loginId): void
    {
        $loginId = $this->normalizeLoginId($loginId);

        $this->repository->reset(
            'ACCOUNT',
            $loginId
        );
    }

    /**
     * 오래된 로그인 시도 기록 정리
     */
    public function cleanup(): int
    {
        return $this->repository->deleteExpired(
            (int) $this->config['retention_days']
        );
    }     
}