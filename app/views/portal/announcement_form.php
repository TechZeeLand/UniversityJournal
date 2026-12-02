<?php
/** @var ?array $row @var array $old @var array $errors */
use App\Core\Csrf;
use App\Services\Announcements;
$editing = $row !== null;
$val = static fn(string $k, string $d = '') => is_string($old[$k] ?? null) ? $old[$k] : $d;
$err = static fn(string $k) => isset($errors[$k]) ? '<p class="field-error" role="alert">' . e(t($errors[$k])) . '</p>' : '';
$action = $editing ? '/moderator/announcements/' . (int) $row['id'] : '/moderator/announcements';
$opt = static function (array $values, string $cur, string $prefix): string {
    $h = '';
    foreach ($values as $v) $h .= '<option value="' . e($v) . '"' . ($v === $cur ? ' selected' : '') . '>' . e(t($prefix . $v)) . '</option>';
    return $h;
};
?>
<section class="section">
  <div class="wrap narrow-md">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'announcements', 'actor' => $actor]); ?>
    <h2 class="h-sm"><?= e(t($editing ? 'ann.edit' : 'ann.new')) ?></h2>
    <p class="muted"><?= e(t('ann.form_intro')) ?></p>
    <form method="post" action="<?= e($action) ?>" class="form" novalidate>
      <?= Csrf::field() ?>
      <div class="card pad">
        <h3 class="h-xs first"><?= e(t('ann.h_message')) ?></h3>
        <div class="grid-2">
          <div class="field"><label for="title_en"><?= e(t('ann.f_title_en')) ?></label><input id="title_en" name="title_en" type="text" maxlength="160" value="<?= e($val('title_en')) ?>" required><?= $err('title_en') ?></div>
          <div class="field"><label for="title_bn"><?= e(t('ann.f_title_bn')) ?></label><input id="title_bn" name="title_bn" type="text" maxlength="160" value="<?= e($val('title_bn')) ?>"></div>
        </div>
        <div class="field"><label for="body_en"><?= e(t('ann.f_body_en')) ?></label><textarea id="body_en" name="body_en" rows="5" maxlength="4000"><?= e($val('body_en')) ?></textarea></div>
        <div class="field"><label for="body_bn"><?= e(t('ann.f_body_bn')) ?></label><textarea id="body_bn" name="body_bn" rows="5" maxlength="4000"><?= e($val('body_bn')) ?></textarea><p class="muted small"><?= e(t('ann.body_hint')) ?></p></div>
        <div class="grid-2">
          <div class="field"><label for="button_label_en"><?= e(t('ann.f_btn_en')) ?></label><input id="button_label_en" name="button_label_en" type="text" maxlength="60" value="<?= e($val('button_label_en')) ?>"><?= $err('button_label_en') ?></div>
          <div class="field"><label for="button_label_bn"><?= e(t('ann.f_btn_bn')) ?></label><input id="button_label_bn" name="button_label_bn" type="text" maxlength="60" value="<?= e($val('button_label_bn')) ?>"></div>
        </div>
        <div class="field"><label for="button_url"><?= e(t('ann.f_url')) ?></label><input id="button_url" name="button_url" type="text" maxlength="255" placeholder="/explore  or  https://" value="<?= e($val('button_url')) ?>" autocapitalize="none" spellcheck="false"><?= $err('button_url') ?><p class="muted small"><?= e(t('ann.url_hint')) ?></p></div>
        <div class="field"><label for="tone"><?= e(t('ann.f_tone')) ?></label><select id="tone" name="tone"><?= $opt(Announcements::TONES, $val('tone', 'info'), 'ann.tone_') ?></select></div>
      </div>

      <div class="card pad">
        <h3 class="h-xs first"><?= e(t('ann.h_when')) ?></h3>
        <div class="field"><label for="duration"><?= e(t('ann.f_duration')) ?></label>
          <select id="duration" name="duration">
            <option value=""><?= e(t('ann.dur_dates')) ?></option>
            <?php foreach (array_keys(Announcements::DURATIONS) as $k): ?><option value="<?= e($k) ?>"<?= $val('duration') === $k ? ' selected' : '' ?>><?= e(t('ann.dur_' . $k)) ?></option><?php endforeach; ?>
          </select>
          <p class="muted small"><?= e(t('ann.dur_hint')) ?></p></div>
        <div class="grid-2">
          <div class="field"><label for="starts_at"><?= e(t('ann.f_starts')) ?></label><input id="starts_at" name="starts_at" type="datetime-local" value="<?= e($val('starts_at')) ?>"></div>
          <div class="field"><label for="ends_at"><?= e(t('ann.f_ends')) ?></label><input id="ends_at" name="ends_at" type="datetime-local" value="<?= e($val('ends_at')) ?>"><?= $err('ends_at') ?></div>
        </div>
        <p class="muted small"><?= e(t('ann.dates_hint')) ?></p>
      </div>

      <div class="card pad">
        <h3 class="h-xs first"><?= e(t('ann.h_who')) ?></h3>
        <div class="grid-2">
          <div class="field"><label for="audience"><?= e(t('ann.f_audience')) ?></label><select id="audience" name="audience"><?= $opt(Announcements::AUDIENCES, $val('audience', 'all'), 'ann.aud_') ?></select></div>
          <div class="field"><label for="show_on"><?= e(t('ann.f_show_on')) ?></label><select id="show_on" name="show_on"><?= $opt(Announcements::SHOW_ON, $val('show_on', 'all'), 'ann.on_') ?></select></div>
        </div>
        <div class="field"><label for="repeat_mode"><?= e(t('ann.f_repeat')) ?></label><select id="repeat_mode" name="repeat_mode"><?= $opt(Announcements::REPEATS, $val('repeat_mode', 'once'), 'ann.repeat_') ?></select><p class="muted small"><?= e(t('ann.repeat_hint')) ?></p></div>
      </div>
      <?php if (empty($row) && \App\Services\Push::enabled()): ?>
      <div class="field"><label class="check"><input type="checkbox" name="push_now" value="1"> <strong><?= e(t('push.ann_send')) ?></strong></label><p class="muted small"><?= e(t('push.ann_hint')) ?></p></div>
      <?php endif; ?>
      <div class="actions"><button class="btn btn-primary" type="submit"><?= e(t('ui.save')) ?></button> <a class="btn btn-ghost" href="/moderator/announcements"><?= e(t('ui.cancel')) ?></a></div>
    </form>
  </div>
</section>
