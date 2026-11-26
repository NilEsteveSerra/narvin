<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Common Template - tpl_list_box_content.php
 */

$cell_scope = empty($cell_scope) ? 'col' : (string)$cell_scope;
$cell_title = empty($cell_title) ? 'list' : (string)$cell_title;
?>
<div class="table-responsive">
    <table class="table align-middle listBoxContentTable">
        <?php
        for ($row = 0, $n = count($list_box_contents); $row < $n; $row++) {
            $params = '';
            if (isset($list_box_contents[$row]['params'])) {
                $params .= ' ' . $list_box_contents[$row]['params'];
            }
        ?>
        <tr<?= $params ?>>
            <?php
            for ($col = 0, $j = count($list_box_contents[$row]); $col < $j; $col++) {
                if (!isset($list_box_contents[$row][$col]) || !is_array($list_box_contents[$row][$col])) {
                    continue;
                }
                $r_params = '';
                $cell_type = ($row === 0) ? 'th' : 'td';
                if (isset($list_box_contents[$row][$col]['params'])) {
                    $r_params .= ' ' . $list_box_contents[$row][$col]['params'];
                }
                if ($cell_type === 'th') {
                    $r_params .= ' scope="' . zen_output_string_protected($cell_scope) . '" id="' . zen_output_string_protected($cell_title . '-Cell-' . $row . '-' . $col) . '"';
                }
                if (isset($list_box_contents[$row][$col]['text'])) {
                    echo '<' . $cell_type . $r_params . '>' . $list_box_contents[$row][$col]['text'] . '</' . $cell_type . '>' . "\n";
                }
            }
            ?>
        </tr>
        <?php
        }
        ?>
    </table>
</div>
