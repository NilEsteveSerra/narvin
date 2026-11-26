<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - live_search_templates.php
 *
 * HTML5 <template> definitions hydrated by jscript_cartzilla8.js for live search dropdowns.
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<template data-cz8-search-item-template>
    <a class="cz8-search-item" href="#" data-cz8-search-link>
        <img width="44" height="44" alt="" class="rounded object-fit-contain flex-shrink-0 d-none" loading="lazy" data-cz8-search-image>
        <div class="min-w-0 flex-grow-1">
            <div class="fs-sm fw-medium text-truncate" data-cz8-search-name></div>
            <div class="fs-xs text-body-secondary" data-cz8-search-price></div>
        </div>
    </a>
</template>
<template data-cz8-search-empty-template>
    <div class="p-3 fs-sm text-body-secondary text-center" data-cz8-search-empty-text><?= zen_output_string_protected(defined('TEXT_CZ8_SEARCH_NO_RESULTS') ? TEXT_CZ8_SEARCH_NO_RESULTS : 'No matching products found.') ?></div>
</template>
<template data-cz8-search-all-template>
    <a class="d-block text-center py-2 fs-xs fw-semibold text-primary text-decoration-none border-top" href="#" data-cz8-search-all-link><?= zen_output_string_protected(defined('TEXT_CZ8_SEARCH_VIEW_ALL') ? TEXT_CZ8_SEARCH_VIEW_ALL : 'View all results') ?></a>
</template>
