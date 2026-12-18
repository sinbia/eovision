<?php

declare(strict_types=1);

// Application 초기화
require_once __DIR__ . '/../bootstrap.php';

// Router 생성
$router = new Router();

// API Route 등록
$registerRoutes = require APP_ROOT . '/routes/api.php';

$registerRoutes($router);

// CSRF 보안 검증
Csrf::protect();

// 요청 처리
$router->dispatch(
    Request::method(),
    Request::path()
);