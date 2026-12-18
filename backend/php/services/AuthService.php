<?php

declare(strict_types=1);

class AuthService
{
    private $userRepository;
    private $loginAttemptService;

    public function __construct(
        ?UserRepository $userRepository = null,
        ?LoginAttemptService $loginAttemptService = null
    ) {
        $this->userRepository = $userRepository
            ?? new UserRepository();

        $this->loginAttemptService = $loginAttemptService
            ?? new LoginAttemptService();
    }

    /**
     * 사용자 로그인
     */
    public function login(
        string $loginId,
        string $password
    ): array {
        $ip = Request::ip();

        // 로그인 검증 및 실패 횟수 관리
        $user = Transaction::run(
            function () use ($loginId, $password, $ip) {

                // 1. 로그인 제한 상태 확인
                $this->loginAttemptService->check(
                    $loginId,
                    $ip
                );

                // 2. 사용자 조회
                $user = $this->userRepository
                    ->findByLoginId($loginId);

                // 3. 사용자 및 비밀번호 검증
                if (
                    $user === null
                    || !password_verify(
                        $password,
                        $user['password_hash']
                    )
                    || $user['user_status'] !== 'ACTIVE'
                ) {
                    // 로그인 실패 기록
                    $this->loginAttemptService->recordFailure(
                        $loginId,
                        $ip
                    );

                    // Exception 대신 null 반환
                    return null;
                }

                // 4. 계정 실패 횟수 초기화
                $this->loginAttemptService->recordSuccess(
                    $loginId
                );

                return $user;
            }
        );

        // Transaction COMMIT 이후 오류 처리
        if ($user === null) {
            throw new ApiException(
                'LOGIN_FAILED',
                '아이디 또는 비밀번호가 올바르지 않습니다.',
                401
            );
        }

        // 로그인 Session 생성
        Auth::login($user);

        return $this->formatUser($user);
    }

    /**
     * 현재 로그인 사용자 조회
     */
    public function me(): array
    {
        Auth::requireLogin();

        $user = $this->userRepository
            ->findById(Auth::id());

        if (
            $user === null
            || $user['user_status'] !== 'ACTIVE'
        ) {
            Auth::logout();

            throw new ApiException(
                'UNAUTHORIZED',
                '로그인이 필요합니다.',
                401
            );
        }

        return $this->formatUser($user);
    }

    /**
     * 로그아웃
     */
    public function logout(): void
    {
        Auth::start();
        Auth::logout();
    }

    /**
     * 사용자 응답 데이터 구성
     */
    private function formatUser(array $user): array
    {
        return [
            'userId'     => (string) $user['user_id'],
            'loginId'    => $user['login_id'],
            'userName'   => $user['user_name'],
            'email'      => $user['email'],
            'userStatus' => $user['user_status'],
        ];
    }
}