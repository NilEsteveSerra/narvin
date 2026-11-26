<?php

declare(strict_types=1);

if (!defined('IS_ADMIN_FLAG') || IS_ADMIN_FLAG !== true) {
    return;
}

if (class_exists('AdminRequestSanitizer')) {
    $npbSanitizer = AdminRequestSanitizer::getInstance();
    $npbSanitizer->addComplexSanitization([
        'npb_tree_json' => [
            'sanitizerType' => 'NULL_ACTION',
            'method' => 'post',
            'pages' => ['ajax', 'narvin_page_builder'],
        ],
        'npb_import_json' => [
            'sanitizerType' => 'NULL_ACTION',
            'method' => 'post',
            'pages' => ['ajax', 'narvin_page_builder'],
        ],
    ]);
}
