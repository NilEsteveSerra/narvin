<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_also_purchased_products.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$zc_show_also_purchased = false;
include DIR_WS_MODULES . zen_get_module_directory(FILENAME_ALSO_PURCHASED_PRODUCTS);

if ($zc_show_also_purchased != true) {
    return;
}

$rendererFile = dirname(__DIR__) . '/partials/cards/product_card_renderer.php';
if (is_file($rendererFile)) {
    require_once $rendererFile;
}

$headingText = trim(strip_tags((string)($title ?? (defined('TEXT_ALSO_PURCHASED_PRODUCTS') ? TEXT_ALSO_PURCHASED_PRODUCTS : 'Customers who bought this also bought'))));
$cards = isset($cz8AlsoPurchasedProducts) && is_array($cz8AlsoPurchasedProducts) ? $cz8AlsoPurchasedProducts : [];

if ($cards === [] && !empty($list_box_contents) && is_array($list_box_contents)) {
    $extracted = [];
    $allMatched = true;
    foreach ($list_box_contents as $row) {
        if (!is_array($row)) {
            continue;
        }
        foreach ($row as $cell) {
            $cellHtml = (string)($cell['text'] ?? '');
            if ($cellHtml === '') {
                continue;
            }
            if (!preg_match('/products_id=(\d+)/i', $cellHtml, $pidMatch)) {
                $allMatched = false;
                continue;
            }
            $pid = (int)$pidMatch[1];
            $href = '';
            if (preg_match('/href="([^"]+)"/i', $cellHtml, $hrefMatch)) {
                $href = html_entity_decode($hrefMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            $imgSrc = '';
            if (preg_match('/<img\b[^>]*\bsrc="([^"]+)"/i', $cellHtml, $imgMatch)) {
                $imgSrc = html_entity_decode($imgMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            $name = function_exists('zen_get_products_name') ? (string)zen_get_products_name($pid) : '';
            if ($name === '') {
                $name = trim(strip_tags($cellHtml));
            }
            $extracted[] = [
                'id' => $pid,
                'name' => $name,
                'image' => $imgSrc,
                'url' => $href !== '' ? $href : zen_href_link(zen_get_info_page($pid), 'products_id=' . $pid),
                'price_html' => function_exists('zen_get_products_display_price') ? (string)zen_get_products_display_price($pid) : '',
                'has_attributes' => function_exists('zen_has_product_attributes') ? (bool)zen_has_product_attributes($pid, false) : false,
            ];
        }
    }
    if ($allMatched && $extracted !== []) {
        $cards = $extracted;
    }
}
?>
<section class="centerBoxWrapper pt-4 mt-4 border-top" id="alsoPurchased">
    <?php if ($headingText !== '') { ?>
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h2 class="h3 mb-0 centerBoxHeading"><?= zen_output_string_protected($headingText) ?></h2>
        </div>
    <?php } ?>

    <?php if ($cards !== [] && function_exists('render_cartzilla8_product_card')) { ?>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
            <?php foreach ($cards as $cardProduct) { ?>
                <div class="col">
                    <?= render_cartzilla8_product_card($cardProduct) ?>
                </div>
            <?php } ?>
        </div>
    <?php } else {
        $savedTitle = $title ?? '';
        $title = '';
        ob_start();
        require $template->get_template_dir('tpl_columnar_display.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_columnar_display.php';
        $fallbackHtml = (string)ob_get_clean();
        $title = $savedTitle;
        // Enforce lazy loading on cross-sell images
        $fallbackHtml = (string)preg_replace('/<img\b(?![^>]*\bloading=)/i', '<img loading="lazy"', $fallbackHtml);
        echo $fallbackHtml;
    } ?>
</section>
