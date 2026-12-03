<?php
/** The moderator's guide, inside the moderator portal (the shell prints the page title). @var array $actor @var array $g */
use App\Core\View;
View::partial('portal/_nav', ['active' => 'howto', 'actor' => $actor]);
?>
<section class="section">
  <div class="wrap narrow-md">
    <p class="muted"><?= e(t('howto.mod_sub')) ?></p>
    <?php View::partial('partials/howto_body', ['g' => $g]); ?>
  </div>
</section>
