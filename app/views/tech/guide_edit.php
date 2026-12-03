<?php /** Edit one How-to guide (English and Bangla text). @var string $slug @var array $text, $edited  keyed by en|bn */
use App\Core\Csrf;
?>
<section class="section">
  <div class="wrap narrow-md">
    <h1 class="h-md"><?= e(t('portal.tech_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'guides', 'actor' => $actor]); ?>
    <p><a href="/tech/guides">‹ <?= e(t('guides.title')) ?></a></p>
    <form method="post" action="/tech/guides/<?= e($slug) ?>" class="form card pad" novalidate>
      <?= Csrf::field() ?>
      <h2 class="h-sm first"><?= e(t('guides.' . $slug)) ?></h2>
      <p class="muted small"><?= e(t('guides.edit_intro')) ?></p>
      <?php foreach (['en' => 'guides.f_en', 'bn' => 'guides.f_bn'] as $l => $label): ?>
        <div class="field">
          <label for="body_<?= $l ?>"><?= e(t($label)) ?> <span class="badge <?= $edited[$l] ? 'badge-ok' : '' ?>"><?= e(t($edited[$l] ? 'guides.state_edited' : 'guides.state_original')) ?></span></label>
          <textarea id="body_<?= $l ?>" name="body_<?= $l ?>" rows="30" class="mono"<?= $l === 'bn' ? ' lang="bn"' : ' lang="en"' ?> spellcheck="false"><?= e($text[$l]) ?></textarea>
          <?php if ($l === 'bn'): ?><p class="field-hint"><?= e(t('guides.bn_hint')) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <details class="help"><summary><?= e(t('pages.help_title')) ?></summary><p class="small"><?= e(t('pages.help')) ?></p><p class="small"><?= e(t('guides.help_more')) ?></p></details>
      <div class="actions">
        <button class="btn btn-primary" type="submit"><?= e(t('ui.save')) ?></button>
        <a class="btn btn-ghost" href="<?= $slug === 'author' ? '/dashboard/how-to' : '/moderator/how-to' ?>" target="_blank" rel="noopener"><?= icon('external-link') ?> <?= e(t('guides.open')) ?></a>
      </div>
    </form>
    <?php foreach (['en', 'bn'] as $l): if (!$edited[$l]) continue; ?>
      <form method="post" action="/tech/guides/<?= e($slug) ?>/reset" class="card pad danger-zone" data-confirm="<?= e(t('guides.confirm_reset')) ?>">
        <?= Csrf::field() ?><input type="hidden" name="lang" value="<?= $l ?>">
        <button class="btn btn-ghost" type="submit"><?= icon('rotate-ccw') ?> <?= e(t($l === 'en' ? 'guides.reset_en' : 'guides.reset_bn')) ?></button>
      </form>
    <?php endforeach; ?>
  </div>
</section>
