<?php

declare(strict_types=1);

class AccountController
{
    /**
     * 가족 그룹의 계좌 목록 조회
     */
    public static function index(array $params = []): void
    {
        $familyId = Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );

        $service = new AccountService();

        Response::success(
            $service->getAccounts($familyId)
        );
    }

    /**
     * 계좌 상세 조회
     */
    public static function show(array $params = []): void
    {
        $familyId = Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );

        $accountId = Validator::id(
            $params['id'] ?? null,
            '계좌'
        );

        $service = new AccountService();

        Response::success(
            $service->getAccount(
                $familyId,
                $accountId
            )
        );
    }

    /**
     * 계좌 및 소유자 등록
     */
    public static function create(array $params = []): void
    {
        $familyId = Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );

        $input = Request::json();

        $service = new AccountService();

        $account = $service->createAccount(
            $familyId,
            $input
        );

        Response::success(
            $account,
            '계좌가 등록되었습니다.',
            'SUCCESS',
            201
        );
    }    

    /**
     * 계좌 및 소유자 정보 수정
     */
    public static function update(array $params = []): void
    {
        $familyId = Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );

        $accountId = Validator::id(
            $params['id'] ?? null,
            '계좌'
        );

        $input = Request::json();

        $service = new AccountService();

        $account = $service->updateAccount(
            $familyId,
            $accountId,
            $input
        );

        Response::success(
            $account,
            '계좌 정보가 수정되었습니다.'
        );
    }    

    /**
     * 계좌 비활성화
     */
    public static function delete(array $params = []): void
    {
        $familyId = Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );

        $accountId = Validator::id(
            $params['id'] ?? null,
            '계좌'
        );

        $service = new AccountService();

        $result = $service->deactivateAccount(
            $familyId,
            $accountId
        );

        Response::success(
            $result,
            '계좌가 비활성화되었습니다.'
        );
    }    
}