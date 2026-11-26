<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Common Template - tpl_tabular_display.php
 */

$zco_notifier->notify('NOTIFY_TPL_TABULAR_DISPLAY_START', $current_page_base, $list_box_contents);

$cell_scope = empty($cell_scope) ? 'col' : (string)$cell_scope;
$cell_title = empty($cell_title) ? 'list' : (string)$cell_title;
?>
<div class="table-responsive">
    <table id="<?= zen_output_string_protected('cat' . ($cPath ?? '') . 'Table') ?>" class="table align-middle tabTable">
        <?php
        foreach ($list_box_contents as $row => $cols) {
            $r_params = '';
            if (isset($list_box_contents[$row]['params'])) {
                $r_params .= ' ' . $list_box_contents[$row]['params'];
            }
        ?>
        <tr<?= $r_params ?>>
            <?php
            foreach ($cols as $num => $col) {
                if ($num === 'params' || !is_array($col)) {
                    continue;
                }
                $c_params = '';
                $cell_type = ($row === 0) ? 'th' : 'td';
                if (isset($col['params'])) {
                    $c_params .= ' ' . $col['params'];
                }
                if (!empty($col['align'])) {
                    $c_params .= ' align="' . zen_output_string_protected((string)$col['align']) . '"';
                }
                if ($cell_type === 'th') {
                    $c_params .= ' scope="' . zen_output_string_protected($cell_scope) . '" id="' . zen_output_string_protected($cell_title . 'Cell' . $row . '-' . $num) . '"';
                }
                if (isset($col['text'])) {
                    echo '<' . $cell_type . $c_params . '>' . $col['text'] . '</' . $cell_type . '>' . "\n";
                }
            }
            ?>
        </tr>
        <?php
        }
        ?>
    </table>
</div>
<?php
$zco_notifier->notify('NOTIFY_TPL_TABULAR_DISPLAY_END', $current_page_base, $list_box_contents);
