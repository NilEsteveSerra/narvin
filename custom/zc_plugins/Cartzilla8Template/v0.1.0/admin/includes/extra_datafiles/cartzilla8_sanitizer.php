<?php

declare(strict_types=1);

if (!defined('IS_ADMIN_FLAG') || IS_ADMIN_FLAG !== true) {
    return;
}

if (class_exists('AdminRequestSanitizer')) {
    $cz8Sanitizer = AdminRequestSanitizer::getInstance();
    $cz8Sanitizer->addComplexSanitization([
        'cz8_custom_css' => [
            'sanitizerType' => 'NULL_ACTION',
            'method' => 'post',
            'pages' => ['cartzilla8_theme'],
        ],
        'cz8_user_vars' => [
            'sanitizerType' => 'NULL_ACTION',
            'method' => 'post',
            'pages' => ['cartzilla8_theme'],
        ],
        'info' => [
            'sanitizerType' => 'NULL_ACTION',
            'method' => 'post',
            'pages' => ['cartzilla8_theme'],
        ],
    ]);
}
