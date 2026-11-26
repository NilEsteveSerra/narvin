<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_message_stack_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (empty($output) || !is_array($output)) {
    return;
}

foreach ($output as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $rawParams = (string)($entry['params'] ?? '');
    $origClasses = '';
    if (preg_match('/class\s*=\s*"([^"]*)"/i', $rawParams, $m)) {
        $origClasses = $m[1];
    }

    [$bsAlertClass, $iconClass] = match (true) {
        str_contains($rawParams, 'messageStackError') => ['alert-danger', 'ci-close-circle'],
        str_contains($rawParams, 'messageStackWarning') => ['alert-warning', 'ci-alert-triangle'],
        str_contains($rawParams, 'messageStackCaution') => ['alert-warning', 'ci-alert-circle'],
        str_contains($rawParams, 'messageStackSuccess') => ['alert-success', 'ci-check-circle'],
        default => ['alert-info', 'ci-info'],
    };

    $mergedClasses = trim('alert ' . $bsAlertClass . ' d-flex align-items-start gap-2 rounded-3 ' . $origClasses);
    $cleanText = trim((string)preg_replace('/^\s*<img\b[^>]*>\s*/i', '', (string)($entry['text'] ?? '')));
?>
<div class="<?= zen_output_string_protected($mergedClasses) ?>" role="alert">
    <i class="<?= zen_output_string_protected($iconClass) ?> fs-base flex-shrink-0 mt-1" aria-hidden="true"></i>
    <div class="min-w-0 flex-grow-1"><?= $cleanText ?></div>
</div>
<?php
}
