<?php

declare(strict_types=1);

return [
    'login' => [
        // 계정별 최대 로그인 실패 횟수
        'account_max_attempts' => 5,

        // IP별 최대 로그인 실패 횟수
        'ip_max_attempts' => 30,

        // 실패 횟수 집계 시간 (초)
        'window_seconds' => 900,

        // 로그인 제한 시간 (초)
        'lock_seconds' => 900,

        // 만료된 실패 기록 보관 기간 (일)
        'retention_days' => 7,
    ],
];