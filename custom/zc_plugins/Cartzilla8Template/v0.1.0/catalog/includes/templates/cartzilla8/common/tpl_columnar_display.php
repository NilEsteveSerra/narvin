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
            foreach ($list_box_contents as $row => $cols) {
                $r_params = 'class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-4"';
                if (isset($list_box_contents[$row]['params'])) {
                    $r_params = (string)$list_box_contents[$row]['params'];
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
