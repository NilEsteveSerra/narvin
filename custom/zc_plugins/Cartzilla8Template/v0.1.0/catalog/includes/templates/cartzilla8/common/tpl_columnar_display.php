<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Common Template - tpl_columnar_display.php
 */

$zco_notifier->notify('NOTIFY_TPL_COLUMNAR_DISPLAY_START', $current_page_base, $list_box_contents, $title);
?>
<div class="cz8-columnar-section mb-4">
    <?php if (!empty($title)) { ?>
        <div class="mb-3"><?= $title ?></div>
    <?php } ?>

    <div class="cz8-columnar-grid">
        <?php
        if (is_array($list_box_contents)) {
            $defaultRowClasses = 'row row-cols-2 row-cols-md-3 row-cols-lg-4 g-4';
            foreach ($list_box_contents as $row => $cols) {
                $r_params = 'class="' . $defaultRowClasses . '"';
                if (!empty($list_box_contents[$row]['params'])) {
                    $customParams = trim((string)$list_box_contents[$row]['params']);
                    if (preg_match('/\bclass\s*=\s*"([^"]*)"/i', $customParams, $m)) {
                        $existing = trim($m[1]);
                        $tokens = preg_split('/\s+/', $existing) ?: [];
                        $merged = [];
                        if (!in_array('row', $tokens, true)) {
                            $merged[] = 'row';
                        }
                        if (!preg_match('/\brow-cols-/', $existing)) {
                            $merged[] = 'row-cols-2 row-cols-md-3 row-cols-lg-4';
                        }
                        if (!preg_match('/\bg-\d/', $existing)) {
                            $merged[] = 'g-4';
                        }
                        $mergedStr = trim(implode(' ', $merged) . ' ' . $existing);
                        $r_params = (string)preg_replace('/\bclass\s*=\s*"[^"]*"/i', 'class="' . $mergedStr . '"', $customParams, 1);
                    } else {
                        $r_params = 'class="' . $defaultRowClasses . '" ' . $customParams;
                    }
                }
        ?>
        <div <?= $r_params ?>>
            <?php
            foreach ($cols as $colKey => $col) {
                if ($colKey === 'params' || !is_array($col)) {
                    continue;
                }
                if (!empty($col['wrap_with_classes'])) {
                    echo '<div class="' . zen_output_string_protected((string)$col['wrap_with_classes']) . '">';
                }
                $c_params = isset($col['params']) ? ' ' . (string)$col['params'] : ' class="col"';
                if (isset($col['text'])) {
                    echo '<div' . $c_params . '>' . $col['text'] . '</div>';
                }
                if (!empty($col['wrap_with_classes'])) {
                    echo '</div>';
                }
                echo PHP_EOL;
            }
            ?>
        </div>
        <?php
            }
        }
        ?>
    </div>
</div>
<?php $zco_notifier->notify('NOTIFY_TPL_COLUMNAR_DISPLAY_END', $current_page_base, $list_box_contents, $title);
