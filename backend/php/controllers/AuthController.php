<?php

declare(strict_types=1);

class AuthController
{
    /**
     * 로그인
     */
    public static function login(
        array $params = []
    ): void {

        $loginId = Request::input('loginId');
        $password = Request::input('password');

        // 입력값 검증
        if (
            !is_string($loginId)
            || trim($loginId) === ''
            || mb_strlen($loginId) > 50
            || !is_string($password)
            || $password === ''
            || strlen($password) > 72
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '아이디와 비밀번호를 확인해주세요.',
                400
            );
        }

        $service = new AuthService();

        $user = $service->login(
            trim($loginId),
            $password
        );

        Response::success(
            [
                'user' => $user,
                'csrfToken' => Csrf::regenerate()
            ],
            '로그인되었습니다.'
        );
    }

    /**
     * 현재 로그인 사용자 조회
     */
    public static function me(
        array $params = []
    ): void {

        $service = new AuthService();

        Response::success(
            $service->me()
        );
    }

    /**
     * 로그아웃
     */
    public static function logout(
        array $params = []
    ): void {

        $service = new AuthService();

        $service->logout();

        Response::success(
            null,
            '로그아웃되었습니다.'
        );
    }

    /**
     * CSRF Token 조회
     */
    public static function csrf(
        array $params = []
    ): void {

        header('Cache-Control: no-store');

        Response::success([
            'csrfToken' => Csrf::token()
        ]);
    }    
}