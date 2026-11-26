<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\Cartzilla8Template\Shipping;

/**
 * Resolves free-shipping progress bar and promo topbar state via Zen Cart's
 * native ot_shipping configuration and the platform-level
 * NOTIFY_NARVIN_SHIPPING_PROGRESS observer hook.
 */
final class ShippingProgress
{
    public const NOTIFIER_EVENT = 'NOTIFY_NARVIN_SHIPPING_PROGRESS';

    /**
     * @return array{
     *   enabled: bool,
     *   threshold: float,
     *   current: float,
     *   remaining: float,
     *   remaining_formatted: string,
     *   threshold_formatted: string,
     *   percent: int,
     *   qualified: bool,
     *   message: string,
     *   topbar_message: string
     * }
     */
    public static function resolve(
        ?object $cart = null,
        ?object $currencies = null,
        ?object $notifier = null,
        string $templateKey = 'cartzilla8'
    ): array {
        $cart = $cart ?? (isset($_SESSION['cart']) && is_object($_SESSION['cart']) ? $_SESSION['cart'] : null);
        $currencies = $currencies ?? (isset($GLOBALS['currencies']) && is_object($GLOBALS['currencies']) ? $GLOBALS['currencies'] : null);
        $notifier = $notifier ?? (isset($GLOBALS['zco_notifier']) && is_object($GLOBALS['zco_notifier']) ? $GLOBALS['zco_notifier'] : null);

        $subtotal = (is_object($cart) && method_exists($cart, 'show_total'))
            ? max(0.0, (float)$cart->show_total())
            : 0.0;

        $rawOtEnabled = self::readSetting('MODULE_ORDER_TOTAL_SHIPPING_FREE_SHIPPING');
        $rawOtThreshold = self::readSetting('MODULE_ORDER_TOTAL_SHIPPING_FREE_SHIPPING_OVER');

        $otEnabled = $rawOtEnabled !== null
            && strtolower((string)$rawOtEnabled) === 'true';
        $otThreshold = ($rawOtThreshold !== null && is_numeric($rawOtThreshold))
            ? max(0.0, (float)$rawOtThreshold)
            : 0.0;

        $defaultEnabled = $otEnabled && $otThreshold > 0.0;
        $defaultThreshold = $defaultEnabled ? $otThreshold : 0.0;

        $progress = [
            'enabled' => $defaultEnabled,
            'threshold' => $defaultThreshold,
            'current' => $subtotal,
            'remaining' => null,
            'remaining_formatted' => null,
            'threshold_formatted' => null,
            'percent' => null,
            'qualified' => null,
            'message' => '',
            'topbar_message' => '',
        ];

        if (is_object($notifier) && method_exists($notifier, 'notify')) {
            $notifier->notify(
                self::NOTIFIER_EVENT,
                [
                    'cart' => $cart,
                    'subtotal' => $subtotal,
                    'template_key' => $templateKey,
                    'currencies' => $currencies,
                ],
                $progress
            );
        }

        if (!is_array($progress) || empty($progress['enabled'])) {
            return [
                'enabled' => false,
                'threshold' => 0.0,
                'current' => $subtotal,
                'remaining' => 0.0,
                'remaining_formatted' => self::formatMoney(0.0, $currencies),
                'threshold_formatted' => self::formatMoney(0.0, $currencies),
                'percent' => 0,
                'qualified' => false,
                'message' => '',
                'topbar_message' => '',
            ];
        }

        $threshold = max(0.0, (float)($progress['threshold'] ?? $defaultThreshold));
        $current = max(0.0, (float)($progress['current'] ?? $subtotal));
        $remaining = $progress['remaining'] !== null
            ? max(0.0, (float)$progress['remaining'])
            : max(0.0, $threshold - $current);
        $qualified = $progress['qualified'] !== null
            ? (bool)$progress['qualified']
            : ($threshold <= 0.0 || $current >= $threshold);

        if ($progress['percent'] !== null) {
            $percent = (int)min(100, max(0, round((float)$progress['percent'])));
        } elseif ($threshold > 0.0) {
            $percent = (int)min(100, max(0, round(($current / $threshold) * 100)));
        } else {
            $percent = 100;
        }

        $remainingFormatted = is_string($progress['remaining_formatted'] ?? null) && $progress['remaining_formatted'] !== ''
            ? $progress['remaining_formatted']
            : self::formatMoney($remaining, $currencies);
        $thresholdFormatted = is_string($progress['threshold_formatted'] ?? null) && $progress['threshold_formatted'] !== ''
            ? $progress['threshold_formatted']
            : self::formatMoney($threshold, $currencies);

        $message = trim((string)($progress['message'] ?? ''));
        if ($message === '') {
            if ($qualified) {
                $message = defined('TEXT_CZ8_FREE_SHIPPING_UNLOCKED')
                    ? (string)TEXT_CZ8_FREE_SHIPPING_UNLOCKED
                    : 'Congratulations! You have unlocked Free Shipping!';
            } else {
                $tpl = defined('TEXT_CZ8_FREE_SHIPPING_AWAY')
                    ? (string)TEXT_CZ8_FREE_SHIPPING_AWAY
                    : 'Add %s more to qualify for Free Shipping!';
                $message = sprintf($tpl, $remainingFormatted);
            }
        }

        $topbarMessage = trim((string)($progress['topbar_message'] ?? ''));
        if ($topbarMessage === '' && $threshold > 0.0) {
            $topbarTpl = defined('TEXT_CZ8_PROMO_TEXT')
                ? (string)TEXT_CZ8_PROMO_TEXT
                : 'Free shipping on orders over %s';
            $topbarMessage = sprintf($topbarTpl, $thresholdFormatted);
        }

        return [
            'enabled' => true,
            'threshold' => $threshold,
            'current' => $current,
            'remaining' => $remaining,
            'remaining_formatted' => $remainingFormatted,
            'threshold_formatted' => $thresholdFormatted,
            'percent' => $percent,
            'qualified' => $qualified,
            'message' => $message,
            'topbar_message' => $topbarMessage,
        ];
    }

    private static function readSetting(string $key): mixed
    {
        if (defined($key)) {
            return constant($key);
        }
        if (function_exists('zen_config')) {
            return zen_config($key);
        }
        return null;
    }

    private static function formatMoney(float $amount, ?object $currencies): string
    {
        if (is_object($currencies) && method_exists($currencies, 'format')) {
            return (string)$currencies->format($amount);
        }
        return '$' . number_format($amount, 2);
    }
}
