<?php

declare(strict_types=1);

$isCartzilla8Selected = false;
$database = $GLOBALS['db'] ?? null;

if (defined('TABLE_TEMPLATE_SELECT') && is_object($database) && method_exists($database, 'Execute')) {
    $sql = 'SELECT template_id FROM ' . TABLE_TEMPLATE_SELECT . " WHERE template_dir = 'cartzilla8'";
    $result = $database->Execute($sql, 1);
    if ($result !== false && !$result->EOF) {
        $isCartzilla8Selected = true;
    }
}

if (!$isCartzilla8Selected) {
    return [];
}

return [
    'BOX_TOOLS_CARTZILLA8_THEME' => 'Cartzilla 8 Theme',
];
