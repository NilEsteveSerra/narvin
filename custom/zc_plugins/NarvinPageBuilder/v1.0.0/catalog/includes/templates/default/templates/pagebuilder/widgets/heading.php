<?php

declare(strict_types=1);

$tag = in_array($data['tag'] ?? 'h2', ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true) ? $data['tag'] : 'h2';
?>
<div <?= $wrapperAttributes ?>>
    <<?= $tag ?> class="npb-heading-title"><?= zen_output_string_protected((string)($data['text'] ?? '')) ?></<?= $tag ?>>
<?php if (!empty($data['subtitle'])) { ?>
    <p class="npb-heading-subtitle"><?= zen_output_string_protected((string)$data['subtitle']) ?></p>
<?php } ?>
</div>
