<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_gv_faq_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Gift Certificate FAQ'));
$subTitle = (string)($subHeadingTitle ?? '');
$subText = (string)($subHeadingText ?? '');
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="gvFaqDefault">
    <?php if (!empty($customer_has_gv_balance)) { ?>
        <div id="sendSpendWrapper" class="mb-4">
            <?php require $template->get_template_dir('tpl_modules_send_or_spend.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_send_or_spend.php'; ?>
        </div>
    <?php } ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border rounded-4 p-4 p-md-5 h-100">
                <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-4">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary flex-shrink-0" style="width: 2.75rem; height: 2.75rem;">
                        <i class="ci-gift fs-5" aria-hidden="true"></i>
                    </span>
                    <h1 id="gvFaqDefaultHeading" class="h2 mb-0"><?= zen_output_string_protected($headingText) ?></h1>
                </div>

                <div id="gvFaqDefaultMainContent" class="content text-body-secondary mb-4">
                    <?= (string)(defined('TEXT_INFORMATION') ? TEXT_INFORMATION : '') ?>
                </div>

                <?php if ($subTitle !== '') { ?>
                    <h2 id="gvFaqDefaultSubHeading" class="h5 mb-2"><?= $subTitle ?></h2>
                <?php } ?>
                <div id="gvFaqDefaultContent" class="content fs-base lh-base mb-4">
                    <?= $subText ?>
                </div>

                <div class="buttonRow back border-top pt-4 mt-auto">
                    <?= zen_back_link() ?>
                    <span class="btn btn-outline-secondary"><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?></span>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border rounded-4 p-4 bg-body-tertiary">
                <form action="<?= htmlspecialchars((string)zen_href_link(FILENAME_GV_REDEEM, '', 'NONSSL', false), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" method="get">
                    <?= zen_draw_hidden_field('main_page', FILENAME_GV_REDEEM) ?>
                    <?= zen_draw_hidden_field('goback', 'true') ?>
                    <?php if (function_exists('zen_hide_session_id')) {
                        echo zen_hide_session_id();
                    } ?>
                    <fieldset class="border-0 p-0 m-0">
                        <legend class="h5 mb-3 w-auto"><?= zen_output_string_protected(strip_tags((string)(defined('TEXT_GV_REDEEM_INFO') ? TEXT_GV_REDEEM_INFO : 'Redeem a Gift Certificate'))) ?></legend>
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="lookup-gv-redeem">
                                <?= zen_output_string_protected(strip_tags((string)(defined('TEXT_GV_REDEEM_ID') ? TEXT_GV_REDEEM_ID : 'Redemption Code:'))) ?>
                            </label>
                            <?= zen_draw_input_field('gv_no', '', 'size="18" id="lookup-gv-redeem" class="form-control"') ?>
                        </div>
                    </fieldset>
                    <div class="buttonRow forward d-grid">
                        <?= zen_image_submit(defined('BUTTON_IMAGE_REDEEM') ? BUTTON_IMAGE_REDEEM : 'button_redeem.gif', defined('BUTTON_REDEEM_ALT') ? BUTTON_REDEEM_ALT : 'Redeem', 'class="btn btn-primary"') ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
