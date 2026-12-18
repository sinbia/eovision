<?php

declare(strict_types=1);

return [
    'name' => 'EOVISION_SESSION',
    'timeout' => 1800,

    'cookie' => [
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]
];