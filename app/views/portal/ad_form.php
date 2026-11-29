<?php
/** @var ?array $ad @var array $old @var array $errors @var array $types */
use App\Core\Csrf;
use App\Services\{Ads, Articles};
$editing = $ad !== null;
$staff = $editing && Ads::staffWritten($ad);
$mode = (string) ($old['mode'] ?? 'new');
$val = static fn(string $k, string $d = '') => is_string($old[$k] ?? null) ? $old[$k] : $d;
$err = static fn(string $k) => isset($errors[$k]) ? '<p class="field-error" role="alert">' . e(t($errors[$k])) . '</p>' : '';
$pl = is_array($old['placements'] ?? null) ? $old['placements'] : array_filter(explode(',', (string) ($old['placements'] ?? 'home,explore,article')));
$action = $editing ? '/moderator/ads/' . (int) $ad['id'] : '/moderator/ads';
?>
<section class="section">
  <div class="wrap narrow-md">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'ads', 'actor' => $actor]); ?>
    <h2 class="h-sm"><?= e(t($editing ? 'ads.edit' : 'ads.new')) ?></h2>
    <p class="muted"><?= e(t('ads.form_intro')) ?></p>
    <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="form" novalidate>
      <?= Csrf::field() ?>
      <div class="card pad">
        <h3 class="h-xs first"><?= e(t('ads.sponsor')) ?></h3>
        <div class="field"><label for="sponsor_name"><?= e(t('ads.sponsor_name')) ?></label><input id="sponsor_name" name="sponsor_name" type="text" maxlength="120" value="<?= e($val('sponsor_name')) ?>" required><?= $err('sponsor_name') ?></div>
        <div class="field"><label for="sponsor_url"><?= e(t('ads.sponsor_url')) ?></label><input id="sponsor_url" name="sponsor_url" type="url" maxlength="255" placeholder="https://" value="<?= e($val('sponsor_url')) ?>" autocapitalize="none"><?= $err('sponsor_url') ?></div>
        <div class="field"><label for="paid_note"><?= e(t('ads.paid_note')) ?></label><input id="paid_note" name="paid_note" type="text" maxlength="190" value="<?= e($val('paid_note')) ?>"><p class="muted small"><?= e(t('ads.paid_note_hint')) ?></p></div>
        <div class="grid-2">
          <div class="field"><label for="starts_on"><?= e(t('ads.starts')) ?></label><input id="starts_on" name="starts_on" type="date" value="<?= e($val('starts_on')) ?>"></div>
          <div class="field"><label for="ends_on"><?= e(t('ads.ends')) ?></label><input id="ends_on" name="ends_on" type="date" value="<?= e($val('ends_on')) ?>"><?= $err('ends_on') ?></div>
        </div>
        <div class="field"><label for="weight"><?= e(t('ads.weight')) ?></label>
          <select id="weight" name="weight"><?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>"<?= (int) $val('weight', '3') === $i ? ' selected' : '' ?>><?= $i ?> <?= $i === 1 ? '(' . e(t('ads.w_low')) . ')' : ($i === 5 ? '(' . e(t('ads.w_high')) . ')' : '') ?></option><?php endfor; ?></select>
          <p class="muted small"><?= e(t('ads.weight_hint')) ?></p></div>
        <div class="field"><span class="label"><?= e(t('ads.where')) ?></span><div class="checks">
          <?php foreach (Ads::PLACEMENTS as $p): ?><label class="check"><input type="checkbox" name="placements[]" value="<?= e($p) ?>"<?= in_array($p, $pl, true) ? ' checked' : '' ?>> <?= e(t('ads.pl_' . $p)) ?></label><?php endforeach; ?>
        </div></div>
        <div class="field"><label for="status"><?= e(t('ads.status')) ?></label>
          <select id="status" name="status"><?php foreach (Ads::STATUSES as $s): ?><option value="<?= e($s) ?>"<?= $val('status', 'active') === $s ? ' selected' : '' ?>><?= e(t('ads.st_' . $s)) ?></option><?php endforeach; ?></select></div>
      </div>

      <div class="card pad">
        <h3 class="h-xs first"><?= e(t('ads.article')) ?></h3>
        <?php if (!$editing): ?>
          <div class="field"><label class="check"><input type="radio" name="mode" value="new"<?= $mode !== 'existing' ? ' checked' : '' ?>> <?= e(t('ads.mode_new')) ?></label>
          <label class="check"><input type="radio" name="mode" value="existing"<?= $mode === 'existing' ? ' checked' : '' ?>> <?= e(t('ads.mode_existing')) ?></label></div>
          <div class="field"><label for="article_ref"><?= e(t('ads.article_ref')) ?></label><input id="article_ref" name="article_ref" type="text" inputmode="numeric" value="<?= e($val('article_ref')) ?>" placeholder="123"><p class="muted small"><?= e(t('ads.article_ref_hint')) ?></p><?= $err('article_ref') ?></div>
        <?php elseif (!$staff): ?>
          <p class="muted"><?= e(t('ads.locked_article')) ?> <a href="/article/<?= (int) $ad['article_id'] ?>"><?= e($ad['title']) ?></a></p>
        <?php endif; ?>
        <?php if (!$editing || $staff): ?>
          <div class="field"><label for="title"><?= e(t('write.title')) ?></label><input id="title" name="title" type="text" maxlength="190" value="<?= e($val('title')) ?>"><?= $err('title') ?></div>
          <div class="field"><label for="summary"><?= e(t('write.summary')) ?></label><textarea id="summary" name="summary" rows="2" maxlength="400"><?= e($val('summary')) ?></textarea></div>
          <div class="field"><label for="body"><?= e(t('write.body')) ?></label><textarea id="body" name="body" rows="14"><?= e($val('body')) ?></textarea><p class="muted small"><?= e(t('ads.body_hint')) ?></p><?= $err('body') ?></div>
          <div class="grid-2">
            <div class="field"><label for="lang"><?= e(t('ads.lang')) ?></label><select id="lang" name="lang"><?php foreach (Articles::LANGS as $l): ?><option value="<?= e($l) ?>"<?= $val('lang', 'en') === $l ? ' selected' : '' ?>><?= e(t('explore.lang_' . $l)) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="type_id"><?= e(t('ads.type')) ?></label><select id="type_id" name="type_id"><option value=""></option><?php foreach ($types as $ty): ?><option value="<?= (int) $ty['id'] ?>"<?= $val('type_id') === (string) $ty['id'] ? ' selected' : '' ?>><?= e(Articles::typeLabel($ty)) ?></option><?php endforeach; ?></select></div>
          </div>
          <div class="field"><label for="tags"><?= e(t('write.tags')) ?></label><input id="tags" name="tags" type="text" maxlength="600" value="<?= e($val('tags')) ?>"></div>
          <div class="field"><label for="cover"><?= e(t('write.cover')) ?></label><input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp,image/gif"><p class="muted small"><?= e(t('write.cover_hint')) ?></p><?= $err('cover') ?>
            <?php if ($editing && !empty($ad['cover_path'])): ?><label class="check"><input type="checkbox" name="remove_cover" value="1"> <?= e(t('write.remove_cover')) ?></label><?php endif; ?></div>
        <?php endif; ?>
      </div>
      <div class="actions"><button class="btn btn-primary" type="submit"><?= e(t('ui.save')) ?></button> <a class="btn btn-ghost" href="/moderator/ads"><?= e(t('ui.cancel')) ?></a></div>
    </form>
  </div>
</section>
