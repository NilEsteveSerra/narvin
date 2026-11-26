<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Common Template - tpl_header.php
 */

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if ($messageStack->size('header') > 0 || !empty($_GET['error_message']) || !empty($_GET['info_message'])) {
?>
<div class="container pt-3">
    <?php if ($messageStack->size('header') > 0) {
        echo $messageStack->output('header');
    } ?>
    <?php if (!empty($_GET['error_message'])) { ?>
        <div class="alert alert-danger" role="alert"><?= zen_output_string_protected(urldecode((string)$_GET['error_message'])) ?></div>
    <?php } ?>
    <?php if (!empty($_GET['info_message'])) { ?>
        <div class="alert alert-info" role="alert"><?= zen_output_string_protected((string)$_GET['info_message']) ?></div>
    <?php } ?>
</div>
<?php
}

if (!empty($flag_disable_header)) {
    return;
}

$cz8Parts = class_exists(ThemeConfig::class) ? ThemeConfig::getEffectiveParts() : ['header' => 'electronics'];
$headerFamily = preg_replace('/[^a-z0-9_]/', '', (string)($cz8Parts['header'] ?? 'electronics')) ?: 'electronics';
$cz8TemplateFsBase = dirname(__DIR__) . '/';
$headerPartial = $cz8TemplateFsBase . 'partials/headers/header_' . $headerFamily . '.php';
if (!is_file($headerPartial)) {
    $headerPartial = $cz8TemplateFsBase . 'partials/headers/header_electronics.php';
}

require $headerPartial;
require $cz8TemplateFsBase . 'partials/live_search_templates.php';
