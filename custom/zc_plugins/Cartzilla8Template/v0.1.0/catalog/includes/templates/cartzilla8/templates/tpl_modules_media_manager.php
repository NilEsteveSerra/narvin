<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_media_manager.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require DIR_WS_MODULES . zen_get_module_directory('media_manager.php');

if (empty($zv_product_has_media) || empty($za_media_manager) || !is_array($za_media_manager)) {
    return;
}

$mediaDir = defined('DIR_WS_MEDIA') ? (string)DIR_WS_MEDIA : 'media/';
$playLabel = defined('TEXT_CZ8_PLAY_MEDIA') ? TEXT_CZ8_PLAY_MEDIA : 'Open media clip';
?>
<div class="cz8-media-manager">
    <h2 id="mediaManagerHeading" class="h5 mb-3"><?= zen_output_string_protected(defined('TEXT_PRODUCT_COLLECTIONS') ? TEXT_PRODUCT_COLLECTIONS : 'Media Collections') ?></h2>

    <div class="d-flex flex-column gap-3">
        <?php foreach ($za_media_manager as $za_media) {
            $collectionTitle = (string)($za_media['text'] ?? '');
            $clips = isset($za_media['clips']) && is_array($za_media['clips']) ? $za_media['clips'] : [];
        ?>
            <div class="card border rounded-3 overflow-hidden">
                <?php if ($collectionTitle !== '') { ?>
                    <div class="card-header bg-body-tertiary fw-semibold py-2 px-3 mediaTitle">
                        <?= zen_output_string_protected($collectionTitle) ?>
                    </div>
                <?php } ?>
                <?php if ($clips !== []) { ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($clips as $za_clip) {
                            $clipFile = (string)($za_clip['clip_filename'] ?? '');
                            $clipType = (string)($za_clip['clip_type'] ?? '');
                            $clipHref = zen_href_link($mediaDir . ltrim($clipFile, '/'), '', 'NONSSL', false, true, true);
                        ?>
                            <li class="list-group-item d-flex align-items-center justify-content-between gap-2 py-2 px-3 mediaTypeLink">
                                <a href="<?= htmlspecialchars((string)$clipHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="d-inline-flex align-items-center gap-2 text-decoration-none fw-medium">
                                    <i class="ci-play text-primary" aria-hidden="true"></i>
                                    <span class="mediaClipFilename"><?= zen_output_string_protected($clipFile) ?></span>
                                    <?php if ($clipType !== '') { ?>
                                        <span class="mediaClipType badge bg-body-secondary text-body-secondary"><?= zen_output_string_protected($clipType) ?></span>
                                    <?php } ?>
                                </a>
                                <span class="visually-hidden"><?= zen_output_string_protected($playLabel) ?></span>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</div>
