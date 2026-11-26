<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - page_shell_end.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
</main>
<div class="floating-buttons position-fixed top-50 end-0 z-sticky me-3 me-xl-4 pb-4">
    <a class="btn-scroll-top btn btn-sm bg-body border-0 rounded-pill shadow animate-slide-end" href="#top">
        <?= zen_output_string_protected(defined('TEXT_CZ8_BACK_TO_TOP') ? TEXT_CZ8_BACK_TO_TOP : 'Top') ?>
        <i class="ci-arrow-right fs-base ms-1 me-n1 animate-target"></i>
        <span class="position-absolute top-0 start-0 w-100 h-100 border rounded-pill z-n1"></span>
        <svg class="position-absolute top-0 start-0 w-100 h-100 z-n1" viewBox="0 0 62 32" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x=".75" y=".75" width="60.5" height="30.5" rx="15.25" stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10"/>
        </svg>
    </a>
</div>
