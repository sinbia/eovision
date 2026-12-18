<?php

declare(strict_types=1);

// ========================================
// Application 기본 설정
// ========================================

define('APP_ROOT', __DIR__);
define('APP_NAME', 'EOVISION Chronicle');

date_default_timezone_set('Asia/Seoul');

mb_internal_encoding('UTF-8');

// ========================================
// 클래스 자동 로딩
// ========================================

spl_autoload_register(function (string $class): void {

    $directories = [
        APP_ROOT . '/common',
        APP_ROOT . '/controllers',
        APP_ROOT . '/services',
        APP_ROOT . '/repositories'
    ];

    foreach ($directories as $directory) {

        $file = $directory . '/' . $class . '.php';

        if (is_file($file)) {

            require_once $file;

            return;
        }
    }
});

// ========================================
// 공통 예외 처리 등록
// ========================================

ExceptionHandler::register();