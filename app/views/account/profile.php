<?php
/** @var array $u; @var array $old; @var string $photo; @var array $errors; @var array $departments; @var array $required; @var int $maxMb;
 *  @var Closure $has; @var array $choosable; @var array $mandatory; @var bool $hasPage; ?string $pageUrl; @var bool $photoOptional */
$fe = function (string $k) use ($errors) {
    return empty($errors[$k]) ? '' : '<p class="field-error">' . e($errors[$k]) . '</p>';
};
$req = fn(string $k) => in_array($k, $required, true) ? ' <span class="req" title="' . e(t('profile.required')) . '">*</span>' : '';
$isStudent = $u['role'] === 'student';
$pub = $old['pub'] ?? [];
/** The "who can see this" control under a detail: a lock badge when the site makes it public, otherwise a switch the person controls. */
$vis = function (string $f) use ($hasPage, $choosable, $mandatory, $pub): string {
    if (!$hasPage) return '';
    if (in_array($f, $mandatory, true)) return '<p class="vis vis-always">' . icon('lock') . ' ' . e(t('profile.vis_always')) . '</p>';
    if (!in_array($f, $choosable, true)) return '';
    return '<label class="check vis"><input type="checkbox" name="pub[' . e($f) . ']" value="1"' . (!empty($pub[$f]) ? ' checked' : '') . '> ' . icon('eye') . ' ' . e(t('profile.vis_show')) . '</label>';
};
$sessions = \App\Services\Profile::lines('academic_sessions_list');
$designations = \App\Services\Profile::lines('designations_list');
?>
<section class="section">
  <div class="wrap narrow-md">
    <h1 class="h-md"><?= e(t('profile.title')) ?></h1>
    <p class="muted"><?= e(t('profile.private_note')) ?> <?= $required ? e(t('profile.required_note')) : '' ?></p>
    <?php if ($hasPage): ?>
      <p class="muted small"><?= icon('eye') ?> <?= e(t('profile.vis_intro')) ?>
        <?php if ($pageUrl !== null && (int) ($old['is_public'] ?? 1) === 1 && (int) ($u['profile_complete'] ?? 0) === 1): ?> <a href="<?= e($pageUrl) ?>"><?= e(t('profile.view_page')) ?> ›</a><?php endif; ?></p>
    <?php endif; ?>
    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert"><?= icon('circle-alert') ?><span><?= e(t('profile.fix_errors')) ?></span></div>
    <?php endif; ?>

    <form method="post" action="/profile" enctype="multipart/form-data" class="form card pad" data-profile-form>
      <?= \App\Core\Csrf::field() ?>

      <div class="field">
        <span class="label"><?= e(t('profile.f.photo_path')) ?><span data-photo-req<?= $photoOptional ? ' hidden' : '' ?>><?= $req('photo_path') ?></span></span>
        <div class="photo-row">
          <span id="photoPreview"><?= avatar(['photo_path' => $photo, 'full_name' => $old['full_name'], 'uid' => $u['uid']], 'avatar-lg') ?></span>
          <div>
            <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="photoPreview">
            <p class="field-hint"><?= e(t('profile.photo_hint', ['mb' => $maxMb])) ?></p>
            <?php if (in_array('photo_path', $required, true)): ?><p class="field-hint" data-photo-optional-note<?= $photoOptional ? '' : ' hidden' ?>><?= e(t('profile.photo_optional_note')) ?></p><?php endif; ?>
            <?php if ($photo !== ''): ?>
              <label class="check"><input type="checkbox" name="remove_photo" value="1"> <?= e(t('profile.remove_photo')) ?></label>
            <?php endif; ?>
            <?= $fe('photo') ?>
          </div>
        </div>
      </div>

      <h3 class="form-sec"><?= e(t('users.sec_person')) ?></h3>
      <div class="row">
        <div class="field">
          <label for="full_name"><?= e(t('profile.f.full_name')) ?><?= $req('full_name') ?></label>
          <input id="full_name" name="full_name" type="text" maxlength="190" value="<?= e($old['full_name']) ?>">
          <?= $vis('full_name') ?>
        </div>
        <div class="field">
          <label for="full_name_bn"><?= e(t('profile.f.full_name_bn')) ?><?= $req('full_name_bn') ?></label>
          <input id="full_name_bn" name="full_name_bn" type="text" maxlength="190" lang="bn" value="<?= e($old['full_name_bn']) ?>">
          <?= $vis('full_name_bn') ?>
        </div>
      </div>
      <div class="row">
        <div class="field">
          <label for="gender"><?= e(t('profile.f.gender')) ?><?= $req('gender') ?></label>
          <select id="gender" name="gender" data-gender-select>
            <option value=""><?= e(t('profile.select')) ?></option>
            <?php foreach (['male', 'female'] as $g): ?><option value="<?= $g ?>"<?= ($old['gender'] ?? '') === $g ? ' selected' : '' ?>><?= e(t('gender.' . $g)) ?></option><?php endforeach; ?>
          </select>
          <p class="field-hint"><?= e(t('profile.gender_hint')) ?></p>
          <?= $fe('gender') ?>
        </div>
        <?php if ($has('blood_group')): ?>
        <div class="field">
          <label for="blood_group"><?= e(t('profile.f.blood_group')) ?><?= $req('blood_group') ?></label>
          <select id="blood_group" name="blood_group">
            <option value=""><?= e(t('profile.select')) ?></option>
            <?php foreach (\App\Services\ProfileFields::BLOOD as $b): ?><option value="<?= e($b) ?>"<?= ($old['blood_group'] ?? '') === $b ? ' selected' : '' ?>><?= e($b) ?></option><?php endforeach; ?>
          </select>
          <?= $fe('blood_group') ?>
          <?= $vis('blood_group') ?>
        </div>
        <?php endif; ?>
      </div>
      <?php if ($has('father_name') || $has('mother_name')): ?>
      <div class="row">
        <?php foreach (['father_name', 'mother_name'] as $f): if (!$has($f)) continue; ?>
        <div class="field">
          <label for="<?= $f ?>"><?= e(t('profile.f.' . $f)) ?><?= $req($f) ?></label>
          <input id="<?= $f ?>" name="<?= $f ?>" type="text" maxlength="120" value="<?= e($old[$f] ?? '') ?>">
          <?= $vis($f) ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($has('department_id')): ?>
      <h3 class="form-sec"><?= e(t('users.sec_academic')) ?></h3>
      <div class="row">
        <div class="field">
          <label for="department_id"><?= e(t('profile.f.department_id')) ?><?= $req('department_id') ?></label>
          <select id="department_id" name="department_id">
            <option value=""><?= e(t('profile.select')) ?></option>
            <?php foreach ($departments as $faculty => $list): ?>
              <optgroup label="<?= e($faculty) ?>">
                <?php foreach ($list as $d): ?>
                  <option value="<?= (int) $d['id'] ?>"<?= (string) $d['id'] === (string) $old['department_id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
          <?= $fe('department_id') ?>
          <?= $vis('department_id') ?>
        </div>
        <?php if ($has('academic_session')): ?>
          <div class="field">
            <label for="academic_session"><?= e(t('profile.f.academic_session')) ?><?= $req('academic_session') ?></label>
            <?php $list = $sessions; if ($list): if ($old['academic_session'] !== '' && !in_array($old['academic_session'], $list, true)) $list[] = $old['academic_session']; ?>
              <select id="academic_session" name="academic_session"><option value=""></option><?php foreach ($list as $o): ?><option value="<?= e($o) ?>"<?= $old['academic_session'] === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
            <?php else: ?>
              <input id="academic_session" name="academic_session" type="text" maxlength="40" value="<?= e($old['academic_session']) ?>" placeholder="2024-25">
            <?php endif; ?>
            <?= $vis('academic_session') ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="row">
        <?php if ($has('batch')): ?>
          <div class="field">
            <label for="batch"><?= e(t('profile.f.batch')) ?><?= $req('batch') ?></label>
            <input id="batch" name="batch" type="text" maxlength="20" value="<?= e($old['batch'] ?? '') ?>" placeholder="54th">
            <?= $vis('batch') ?>
          </div>
        <?php endif; ?>
        <?php if ($has('designation')): ?>
          <div class="field">
            <label for="designation"><?= e(t('profile.f.designation')) ?><?= $req('designation') ?></label>
            <?php $list = $designations; if ($list): if ($old['designation'] !== '' && !in_array($old['designation'], $list, true)) $list[] = $old['designation']; ?>
              <select id="designation" name="designation"><option value=""></option><?php foreach ($list as $o): ?><option value="<?= e($o) ?>"<?= $old['designation'] === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select>
            <?php else: ?>
              <input id="designation" name="designation" type="text" maxlength="120" value="<?= e($old['designation']) ?>">
            <?php endif; ?>
            <?= $vis('designation') ?>
          </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <h3 class="form-sec"><?= e(t('users.sec_contact')) ?></h3>
      <div class="field">
        <label for="email"><?= e(t('profile.f.email')) ?></label>
        <input id="email" name="email" type="email" maxlength="190" value="<?= e($old['email']) ?>" autocomplete="email">
        <p class="field-hint"><?= e(t('profile.email_hint')) ?></p>
        <?= $fe('email') ?>
        <?= $vis('email') ?>
        <label class="check"><input type="checkbox" name="email_notify" value="1"<?= (int) ($u['email_notify'] ?? 1) === 1 ? ' checked' : '' ?>> <?= e(t('email.notify_opt')) ?></label>
        <p class="field-hint"><?= e(t('email.notify_opt_d')) ?></p>
      </div>
      <?php if ($has('phone')): ?>
      <div class="field">
        <label for="phone"><?= e(t('profile.f.phone')) ?><?= $req('phone') ?></label>
        <input id="phone" name="phone" type="tel" maxlength="30" inputmode="tel" value="<?= e($old['phone'] ?? '') ?>" placeholder="+8801XXXXXXXXX">
        <?= $fe('phone') ?>
        <?= $vis('phone') ?>
      </div>
      <?php endif; ?>
      <?php if ($has('whatsapp')): ?>
      <div class="field">
        <label for="whatsapp"><?= e(t('profile.f.whatsapp')) ?><?= $req('whatsapp') ?></label>
        <input id="whatsapp" name="whatsapp" type="tel" maxlength="30" inputmode="tel" value="<?= e($old['whatsapp'] ?? '') ?>" placeholder="+8801XXXXXXXXX">
        <p class="field-hint"><?= e(t('profile.num_hint')) ?></p>
        <?= $fe('whatsapp') ?>
        <?= $vis('whatsapp') ?>
      </div>
      <?php endif; ?>
      <?php if ($has('signal_no')): ?>
      <div class="field">
        <label for="signal_no"><?= e(t('profile.f.signal_no')) ?><?= $req('signal_no') ?></label>
        <input id="signal_no" name="signal_no" type="tel" maxlength="30" inputmode="tel" value="<?= e($old['signal_no'] ?? '') ?>" placeholder="+8801XXXXXXXXX">
        <p class="field-hint"><?= e(t('profile.num_hint')) ?></p>
        <?= $fe('signal_no') ?>
        <?= $vis('signal_no') ?>
      </div>
      <?php endif; ?>
      <?php if ($has('address')): ?>
      <div class="field">
        <label for="address"><?= e(t('profile.f.address')) ?><?= $req('address') ?></label>
        <input id="address" name="address" type="text" maxlength="300" value="<?= e($old['address'] ?? '') ?>" autocomplete="street-address">
        <?= $vis('address') ?>
      </div>
      <?php endif; ?>

      <?php if ($u['role'] !== 'tech_admin'): ?>
      <h3 class="form-sec"><?= e(t('profile.sec_about')) ?></h3>
      <div class="field">
        <label for="bio"><?= e(t('profile.f.bio')) ?><?= $req('bio') ?></label>
        <textarea id="bio" name="bio" rows="5" maxlength="2000"><?= e($old['bio']) ?></textarea>
        <?= $vis('bio') ?>
      </div>
      <div class="field">
        <label for="interests"><?= e(t('profile.f.interests')) ?><?= $req('interests') ?></label>
        <input id="interests" name="interests" type="text" maxlength="500" value="<?= e($old['interests']) ?>">
        <p class="field-hint"><?= e(t('profile.interests_hint')) ?></p>
        <?= $vis('interests') ?>
      </div>
      <div class="field">
        <span class="label"><?= e(t('profile.f.links')) ?><?= $req('links') ?></span>
        <p class="field-hint"><?= e(t('profile.links_hint2')) ?></p>
        <?php $rows = $old['links'] ?? []; $n = min(\App\Services\ProfileFields::MAX_LINKS, max(2, count($rows) + 1)); ?>
        <div class="link-rows">
          <?php for ($i = 0; $i < $n; $i++): $r = $rows[$i] ?? ['t' => '', 'u' => '']; ?>
            <div class="link-row">
              <input type="text" name="link_t[]" maxlength="60" value="<?= e($r['t']) ?>" placeholder="<?= e(t('profile.link_title_ph')) ?>" aria-label="<?= e(t('profile.link_title')) ?>">
              <input type="url" name="link_u[]" maxlength="255" value="<?= e($r['u']) ?>" placeholder="https://" aria-label="<?= e(t('profile.link_url')) ?>">
            </div>
          <?php endfor; ?>
        </div>
        <?= $fe('links') ?>
        <?= $vis('links') ?>
      </div>
      <?php endif; ?>

      <?php if ($hasPage): ?>
        <h3 class="form-sec"><?= e(t('profile.sec_privacy')) ?></h3>
        <?php if (\App\Services\ProfileFields::coverChoice()):
          $cur = (string) ($old['cover_color'] ?? ''); $presets = \App\Services\ProfileFields::COVER_PRESETS; $isCustom = $cur !== '' && !in_array($cur, $presets, true); ?>
        <div class="field">
          <span class="label"><?= e(t('profile.cover')) ?></span>
          <div class="cover-picker" role="radiogroup" aria-label="<?= e(t('profile.cover')) ?>">
            <?php foreach ($presets as $c): ?>
              <label class="swatch" title="<?= e($c === '' ? t('profile.cover_site') : $c) ?>">
                <input type="radio" name="cover_pick" value="<?= e($c) ?>"<?= (!$isCustom && $cur === $c) ? ' checked' : '' ?>>
                <span class="swatch-dot<?= $c === '' ? ' swatch-site' : '' ?>"<?= $c !== '' ? ' style="background:' . e($c) . '"' : '' ?>></span>
              </label>
            <?php endforeach; ?>
            <label class="swatch swatch-custom" title="<?= e(t('profile.cover_custom')) ?>">
              <input type="radio" name="cover_pick" value="custom"<?= $isCustom ? ' checked' : '' ?> data-cover-custom-radio>
              <input type="color" name="cover_custom" value="<?= e($isCustom ? $cur : '#2563eb') ?>" data-cover-custom aria-label="<?= e(t('profile.cover_custom')) ?>">
            </label>
          </div>
          <p class="field-hint"><?= e(t('profile.cover_hint')) ?></p>
        </div>
        <?php endif; ?>
        <div class="field">
          <label class="check"><input type="checkbox" name="is_public" value="1"<?= (string) ($old['is_public'] ?? '1') === '1' ? ' checked' : '' ?>> <?= e(t('profile.is_public')) ?></label>
          <p class="field-hint"><?= e(t('profile.is_public_hint')) ?></p>
        </div>
      <?php endif; ?>

      <div class="actions"><button class="btn btn-primary" type="submit"><?= e(t('profile.save')) ?></button>
        <a class="btn btn-ghost" href="<?= e(\App\Core\Auth::homeFor($u['role'])) ?>"><?= e(t('ui.cancel')) ?></a></div>
    </form>
  </div>
</section>
