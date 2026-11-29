<?php use App\Core\Csrf; ?>
<div class="card pad">
  <h2 class="h-sm first"><?= e(t('pdf.test')) ?></h2>
  <p class="muted"><?= e(t('pdf.intro')) ?></p>
  <form method="post" action="/tech/pdf/test"><?= Csrf::field() ?><button class="btn btn-ghost" type="submit"><?= icon('file-pdf') ?> <?= e(t('pdf.test')) ?></button></form>
</div>
