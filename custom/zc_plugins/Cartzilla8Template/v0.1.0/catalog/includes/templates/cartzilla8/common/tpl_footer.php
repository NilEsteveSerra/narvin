<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Common Template - tpl_footer.php
 */

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require DIR_WS_MODULES . zen_get_module_directory('footer.php');

if (empty($flag_disable_footer)) {
    $cz8Parts = class_exists(ThemeConfig::class) ? ThemeConfig::getEffectiveParts() : ['footer' => 'electronics'];
    $footerFamily = preg_replace('/[^a-z0-9_]/', '', (string)($cz8Parts['footer'] ?? 'electronics')) ?: 'electronics';
    $cz8TemplateFsBase = dirname(__DIR__) . '/';
    $footerPartial = $cz8TemplateFsBase . 'partials/footers/footer_' . $footerFamily . '.php';
    if (!is_file($footerPartial)) {
        $footerPartial = $cz8TemplateFsBase . 'partials/footers/footer_electronics.php';
    }

    require $footerPartial;

    $zco_notifier->notify('NOTIFY_FOOTER_AFTER_NAVSUPP', []);

    if (!empty($tplSetting->SHOW_BANNERS_GROUP_SET5) && $banner = zen_banner_exists('dynamic', $tplSetting->SHOW_BANNERS_GROUP_SET5)) {
        if (!$banner->EOF) {
?>
<div id="bannerFive" class="banners container py-2"><?= zen_display_banner('static', $banner) ?></div>
<?php
        }
    }
}
