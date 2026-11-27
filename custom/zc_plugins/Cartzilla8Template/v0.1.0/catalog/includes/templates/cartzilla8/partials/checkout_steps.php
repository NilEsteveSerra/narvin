<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - checkout_steps.php
 *
 * 4-step checkout progress header (Cart -> Shipping -> Payment -> Confirm) + Success state.
 * Expects optional $cz8CheckoutStep ('cart'|'shipping'|'payment'|'confirm'|'success').
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8CurrentStepKey = (string)($cz8CheckoutStep ?? 'cart');
$cz8Steps = [
    [
        'key' => 'cart',
        'num' => 1,
        'label' => defined('TEXT_CZ8_STEP_CART') ? TEXT_CZ8_STEP_CART : 'Cart',
        'href' => zen_href_link(FILENAME_SHOPPING_CART, '', 'SSL'),
    ],
    [
        'key' => 'shipping',
        'num' => 2,
        'label' => defined('TEXT_CZ8_STEP_SHIPPING') ? TEXT_CZ8_STEP_SHIPPING : 'Shipping',
        'href' => zen_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL'),
    ],
    [
        'key' => 'payment',
        'num' => 3,
        'label' => defined('TEXT_CZ8_STEP_PAYMENT') ? TEXT_CZ8_STEP_PAYMENT : 'Payment',
        'href' => zen_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'),
    ],
    [
        'key' => 'confirm',
        'num' => 4,
        'label' => defined('TEXT_CZ8_STEP_CONFIRM') ? TEXT_CZ8_STEP_CONFIRM : 'Confirm',
        'href' => zen_href_link(FILENAME_CHECKOUT_CONFIRMATION, '', 'SSL'),
    ],
];

$cz8StepOrder = ['cart' => 1, 'shipping' => 2, 'payment' => 3, 'confirm' => 4, 'success' => 5];
$cz8ActiveOrder = $cz8StepOrder[$cz8CurrentStepKey] ?? 1;
$cz8NavLabel = defined('TEXT_CZ8_CHECKOUT_STEPS_LABEL') ? TEXT_CZ8_CHECKOUT_STEPS_LABEL : 'Checkout progress';
?>
<nav class="mb-4 mb-md-5" aria-label="<?= zen_output_string_protected($cz8NavLabel) ?>">
    <ol class="list-unstyled d-flex flex-wrap align-items-center justify-content-between gap-2 gap-sm-3 bg-body-tertiary rounded-4 px-3 py-3 px-sm-4 mb-0">
        <?php foreach ($cz8Steps as $idx => $step) {
            $isCompleted = $step['num'] < $cz8ActiveOrder;
            $isCurrent = $step['num'] === $cz8ActiveOrder;
            $badgeClass = $isCompleted
                ? 'bg-success text-white'
                : ($isCurrent ? 'bg-primary text-white' : 'bg-body border text-body-secondary');
            $textClass = $isCurrent
                ? 'fw-semibold text-body-emphasis'
                : ($isCompleted ? 'fw-medium text-body-emphasis' : 'text-body-secondary');
        ?>
            <li class="d-flex align-items-center gap-2<?= $isCurrent ? ' active' : '' ?>"<?= $isCurrent ? ' aria-current="step"' : '' ?>>
                <?php if ($isCompleted && $cz8ActiveOrder <= 4) { ?>
                    <a class="d-inline-flex align-items-center gap-2 text-decoration-none <?= zen_output_string_protected($textClass) ?>" href="<?= htmlspecialchars((string)$step['href'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle fs-xs fw-semibold <?= zen_output_string_protected($badgeClass) ?>" style="width: 1.75rem; height: 1.75rem;">
                            <i class="ci-check" aria-hidden="true"></i>
                        </span>
                        <span class="fs-sm"><?= zen_output_string_protected($step['label']) ?></span>
                    </a>
                <?php } else { ?>
                    <span class="d-inline-flex align-items-center gap-2 <?= zen_output_string_protected($textClass) ?>">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle fs-xs fw-semibold <?= zen_output_string_protected($badgeClass) ?>" style="width: 1.75rem; height: 1.75rem;">
                            <?php if ($isCompleted) { ?>
                                <i class="ci-check" aria-hidden="true"></i>
                            <?php } else { ?>
                                <?= (int)$step['num'] ?>
                            <?php } ?>
                        </span>
                        <span class="fs-sm"><?= zen_output_string_protected($step['label']) ?></span>
                    </span>
                <?php } ?>
            </li>
            <?php if ($idx < count($cz8Steps) - 1) { ?>
                <li class="d-none d-md-block flex-grow-1 border-top" aria-hidden="true"></li>
            <?php } ?>
        <?php } ?>
    </ol>
</nav>
