<?php

declare(strict_types=1);
?>
<div <?= $wrapperAttributes ?>>
    <?= (string)($data['rendered_html'] ?? '') ?>
</div>
