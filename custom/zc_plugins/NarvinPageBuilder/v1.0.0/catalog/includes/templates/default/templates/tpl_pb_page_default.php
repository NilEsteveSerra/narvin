<?php

declare(strict_types=1);
?>
<div class="centerColumn" id="npbLandingPage">
<?php if (empty($npbLanding)) { ?>
    <div class="npb-not-found">
        <h1 class="pageHeading"><?= zen_output_string_protected(HEADING_TITLE_NOT_FOUND) ?></h1>
        <p><?= zen_output_string_protected(TEXT_PB_PAGE_NOT_FOUND) ?></p>
    </div>
<?php } else { ?>
    <?= $npbLanding['html'] ?>
<?php } ?>
</div>
