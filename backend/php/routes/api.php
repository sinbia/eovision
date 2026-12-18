<?php

declare(strict_types=1);

return function (Router $router): void {

    // 시스템 상태 조회
    $router->get(
        '/api/health',
        [HealthController::class, 'index']
    );

    // Router 동작 테스트
    $router->get(
        '/api/test',
        function (array $params) {

            Response::success([
                'method' => Request::method(),
                'message' => 'Router 정상 동작'
            ]);
        }
    );

    // 동적 URL 파라미터 테스트
    $router->get(
        '/api/test/{id}',
        function (array $params) {

            Response::success([
                'method' => Request::method(),
                'id' => $params['id']
            ]);
        }
    );

    // POST 요청 테스트
    $router->post(
        '/api/test',
        function (array $params) {

            Response::success([
                'method' => Request::method(),
                'body' => Request::json()
            ]);
        }
    );

    // 인증 상태 테스트
    $router->get(
        '/api/auth/check',
        function (array $params) {

            Response::success([
                'authenticated' => Auth::check(),
                'user' => Auth::user()
            ]);
        }
    );

    // 인증 필수 테스트
    $router->get(
        '/api/auth/protected',
        function (array $params) {

            Auth::requireLogin();

            Response::success([
                'userId' => Auth::id()
            ]);
        }
    );    

    // 로그인
    $router->post(
        '/api/auth/login',
        [AuthController::class, 'login']
    );

    // 현재 로그인 사용자 조회
    $router->get(
        '/api/auth/me',
        [AuthController::class, 'me']
    );

    // 로그아웃
    $router->post(
        '/api/auth/logout',
        [AuthController::class, 'logout']
    );    

    // CSRF Token 발급 API
    $router->get(
        '/api/auth/csrf',
        [AuthController::class, 'csrf']
    );    

    $router->get(
        '/api/families',
        [FamilyController::class, 'index']
    );

    $router->get(
        '/api/families/{id}/members',
        [FamilyController::class, 'members']
    );

    $router->get(
        '/api/families/{id}',
        [FamilyController::class, 'show']
    );    
  

    // 계좌 관리 API
    $router->get(
        '/api/families/{familyId}/accounts',
        [AccountController::class, 'index']
    );

    $router->get(
        '/api/families/{familyId}/accounts/{id}',
        [AccountController::class, 'show']
    );

    $router->post(
        '/api/families/{familyId}/accounts',
        [AccountController::class, 'create']
    );   
    
    $router->put(
        '/api/families/{familyId}/accounts/{id}',
        [AccountController::class, 'update']
    );    

    $router->delete(
        '/api/families/{familyId}/accounts/{id}',
        [AccountController::class, 'delete']
    );    

    // 거래 관리 API
    $router->get(
        '/api/families/{familyId}/transactions',
        [TransactionController::class, 'index']
    );

    $router->get(
        '/api/families/{familyId}/transactions/{id}',
        [TransactionController::class, 'show']
    );

    $router->post(
        '/api/families/{familyId}/transactions',
        [TransactionController::class, 'create']
    );

    $router->put(
        '/api/families/{familyId}/transactions/{id}',
        [TransactionController::class, 'update']
    );    

    $router->delete(
        '/api/families/{familyId}/transactions/{id}',
        [TransactionController::class, 'delete']
    );    

    // 자산관리 API
    $router->get(
        '/api/families/{familyId}/assets',
        [AssetController::class, 'index']
    );

    $router->get(
        '/api/families/{familyId}/assets/{id}',
        [AssetController::class, 'show']
    );

    $router->post(
        '/api/families/{familyId}/assets',
        [AssetController::class, 'create']
    );

    $router->put(
        '/api/families/{familyId}/assets/{id}',
        [AssetController::class, 'update']
    );

    $router->delete(
        '/api/families/{familyId}/assets/{id}',
        [AssetController::class, 'delete']
    );

    // 자산 평가 이력 API
    $router->get(
        '/api/families/{familyId}/assets/{id}/history',
        [AssetController::class, 'historyIndex']
    );

    $router->get(
        '/api/families/{familyId}/assets/{id}/history/{historyId}',
        [AssetController::class, 'historyShow']
    );

    $router->post(
        '/api/families/{familyId}/assets/{id}/history',
        [AssetController::class, 'historyCreate']
    );    

    // 부채관리 API
    $router->get(
        '/api/families/{familyId}/liabilities',
        [LiabilityController::class, 'index']
    );

    $router->get(
        '/api/families/{familyId}/liabilities/{id}',
        [LiabilityController::class, 'show']
    );

    $router->post(
        '/api/families/{familyId}/liabilities',
        [LiabilityController::class, 'create']
    );

    $router->put(
        '/api/families/{familyId}/liabilities/{id}',
        [LiabilityController::class, 'update']
    );

    $router->delete(
        '/api/families/{familyId}/liabilities/{id}',
        [LiabilityController::class, 'delete']
    );

    // 부채 잔액 이력 API
    $router->get(
        '/api/families/{familyId}/liabilities/{id}/history',
        [LiabilityController::class, 'historyIndex']
    );

    $router->get(
        '/api/families/{familyId}/liabilities/{id}/history/{historyId}',
        [LiabilityController::class, 'historyShow']
    );

    $router->post(
        '/api/families/{familyId}/liabilities/{id}/history',
        [LiabilityController::class, 'historyCreate']
    );    
};