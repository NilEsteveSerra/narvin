<?php

declare(strict_types=1);
?>
<div <?= $wrapperAttributes ?>>
    <div class="npb-rich-text"><?= (string)($data['content'] ?? '') ?></div>
</div>
