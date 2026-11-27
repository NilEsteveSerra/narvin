<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - breadcrumb.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (!isset($breadcrumb) || !is_object($breadcrumb) || !method_exists($breadcrumb, 'getTrail')) {
    return;
}

$trail = $breadcrumb->getTrail();
if ($trail === []) {
    return;
}
$trailCount = count($trail);
?>
<nav class="container pt-3 my-3 my-md-4" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_BREADCRUMB_LABEL') ? TEXT_CZ8_BREADCRUMB_LABEL : 'Breadcrumb') ?>">
    <ol class="breadcrumb">
        <?php foreach ($trail as $idx => $crumb) {
            $isLast = ($idx === $trailCount - 1);
            $title = trim(strip_tags((string)($crumb['title'] ?? '')));
            $link = (string)($crumb['link'] ?? '');
            if ($idx === 0 && defined('HEADER_TITLE_CATALOG') && $title === strip_tags((string)HEADER_TITLE_CATALOG)) {
                $link = zen_href_link(FILENAME_DEFAULT);
            }
        ?>
            <?php if ($isLast || $link === '') { ?>
                <li class="breadcrumb-item active" aria-current="page"><?= zen_output_string_protected($title) ?></li>
            <?php } else { ?>
                <li class="breadcrumb-item"><a href="<?= htmlspecialchars((string)$link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected($title) ?></a></li>
            <?php } ?>
        <?php } ?>
    </ol>
</nav>
