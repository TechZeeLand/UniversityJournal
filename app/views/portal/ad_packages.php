<?php /** @var array $actor; @var list<array> $rows */
use App\Core\Csrf;
$list = $rows;
for ($i = 0; $i < 3; $i++) $list[] = ['id' => 0, 'name_en' => '', 'name_bn' => '', 'details_en' => '', 'details_bn' => '', 'price_en' => '', 'price_bn' => '', 'active' => 1];
?>
<section class="section"><div class="wrap">
  <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
  <?php \App\Core\View::partial('portal/_nav', ['active' => 'ads', 'actor' => $actor]); ?>
  <h2 class="h-sm"><?= e(t('adv.pk_title')) ?></h2>
  <p class="muted"><?= e(t('adv.pk_intro')) ?></p>
  <form method="post" action="/moderator/ads/packages" class="form">
    <?= Csrf::field() ?>
    <?php foreach ($list as $i => $r): ?>
      <fieldset class="card pad pk-row">
        <input type="hidden" name="pk[<?= $i ?>][id]" value="<?= (int) $r['id'] ?>">
        <div class="row">
          <div class="field"><label><?= e(t('adv.pk_name')) ?> (EN)</label><input type="text" name="pk[<?= $i ?>][name_en]" maxlength="120" value="<?= e((string) $r['name_en']) ?>"></div>
          <div class="field"><label><?= e(t('adv.pk_name')) ?> (বাংলা)</label><input type="text" name="pk[<?= $i ?>][name_bn]" maxlength="120" lang="bn" value="<?= e((string) $r['name_bn']) ?>"></div>
        </div>
        <div class="row">
          <div class="field"><label><?= e(t('adv.pk_price')) ?> (EN)</label><input type="text" name="pk[<?= $i ?>][price_en]" maxlength="80" value="<?= e((string) $r['price_en']) ?>" placeholder="BDT 5,000 / week"></div>
          <div class="field"><label><?= e(t('adv.pk_price')) ?> (বাংলা)</label><input type="text" name="pk[<?= $i ?>][price_bn]" maxlength="80" lang="bn" value="<?= e((string) $r['price_bn']) ?>" placeholder="৫,০০০ টাকা / সপ্তাহ"></div>
        </div>
        <div class="row">
          <div class="field"><label><?= e(t('adv.pk_details')) ?> (EN)</label><textarea name="pk[<?= $i ?>][details_en]" rows="2" maxlength="400"><?= e((string) $r['details_en']) ?></textarea></div>
          <div class="field"><label><?= e(t('adv.pk_details')) ?> (বাংলা)</label><textarea name="pk[<?= $i ?>][details_bn]" rows="2" maxlength="400" lang="bn"><?= e((string) $r['details_bn']) ?></textarea></div>
        </div>
        <p class="pk-flags">
          <label class="check"><input type="checkbox" name="pk[<?= $i ?>][active]" value="1"<?= (int) $r['active'] === 1 ? ' checked' : '' ?>> <?= e(t('adv.pk_active')) ?></label>
          <?php if ((int) $r['id'] > 0): ?><label class="check"><input type="checkbox" name="pk[<?= $i ?>][del]" value="1"> <?= e(t('adv.pk_delete')) ?></label><?php endif; ?>
        </p>
      </fieldset>
    <?php endforeach; ?>
    <div class="actions"><button class="btn btn-primary" type="submit"><?= e(t('adv.pk_save')) ?></button>
      <a class="btn btn-ghost" href="/moderator/ads"><?= e(t('ui.cancel')) ?></a></div>
    <p class="muted small"><?= e(t('adv.pk_note_tech')) ?></p>
  </form>
</div></section>
