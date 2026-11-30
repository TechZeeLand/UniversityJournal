<?php
/** Shared by the "new user" and "edit user" forms. The fields change with the chosen role. Needs: $old, $roles, $departments, optional $lockRole. */
use App\Services\Users;
$lockRole = $lockRole ?? false;
$role = (string) ($old['role'] ?? 'student');
$seq = \App\Core\Identity::sequential();
$sessions = \App\Services\Profile::lines('academic_sessions_list');
$designations = \App\Services\Profile::lines('designations_list');
$req = static fn(string $f): string => '<span class="req" data-req="' . $f . '"' . (in_array($f, Users::FIELDS[$role]['req'] ?? [], true) ? '' : ' hidden') . '> *</span>';
?>
<div data-user-form data-map="<?= e(json_encode(Users::FIELDS)) ?>">
  <?php foreach (Users::ROLES as $r): ?><p class="role-note" data-role-note="<?= e($r) ?>"<?= $r === $role ? '' : ' hidden' ?>><?= icon($r === 'student' ? 'graduation-cap' : ($r === 'teacher' ? 'school' : ($r === 'moderator' ? 'shield-check' : 'key-round'))) ?> <?= e(t('users.note_' . $r)) ?></p><?php endforeach; ?>

  <h3 class="form-sec"><?= e(t('users.sec_account')) ?></h3>
  <div class="row">
    <div class="field">
      <label for="role"><?= e(t('users.th_role')) ?> <span class="req">*</span></label>
      <select id="role" name="role"<?= $lockRole ? ' disabled' : '' ?> data-role-select>
        <?php foreach ($roles as $r): ?><option value="<?= e($r) ?>"<?= $role === $r ? ' selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?>
        <?php if ($lockRole && !in_array($role, $roles, true)): ?><option selected><?= e(role_label($role)) ?></option><?php endif; ?>
      </select>
    </div>
    <div class="field">
      <label for="uid"><?= e(t('users.th_uid')) ?><?= $seq ? '' : ' <span class="req">*</span>' ?></label>
      <input id="uid" name="uid" type="text" maxlength="40"<?= $seq ? '' : ' required' ?> value="<?= e($old['uid'] ?? '') ?>" autocapitalize="none" spellcheck="false">
      <p class="field-hint"><?= e(t($seq ? 'users.uid_hint_seq' : 'users.uid_hint')) ?></p>
    </div>
  </div>

  <h3 class="form-sec"><?= e(t('users.sec_person')) ?></h3>
  <div class="row">
    <div class="field">
      <label for="full_name"><?= e(t('profile.f.full_name')) ?> <span class="req">*</span></label>
      <input id="full_name" name="full_name" type="text" maxlength="190" required value="<?= e($old['full_name'] ?? '') ?>">
    </div>
    <div class="field">
      <label for="full_name_bn"><?= e(t('profile.f.full_name_bn')) ?></label>
      <input id="full_name_bn" name="full_name_bn" type="text" maxlength="190" lang="bn" value="<?= e($old['full_name_bn'] ?? '') ?>">
    </div>
  </div>
  <div class="row">
    <div class="field" data-f="gender">
      <label for="gender"><?= e(t('profile.f.gender')) ?><?= $req('gender') ?></label>
      <select id="gender" name="gender">
        <option value=""><?= e(t('profile.select')) ?></option>
        <?php foreach (['male', 'female'] as $g): ?><option value="<?= $g ?>"<?= ($old['gender'] ?? '') === $g ? ' selected' : '' ?>><?= e(t('gender.' . $g)) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field" data-f="phone">
      <label for="phone"><?= e(t('profile.f.phone')) ?><?= $req('phone') ?></label>
      <input id="phone" name="phone" type="tel" maxlength="30" inputmode="tel" value="<?= e($old['phone'] ?? '') ?>" placeholder="+8801XXXXXXXXX">
    </div>
  </div>

  <div class="field" data-f="public_kind">
    <label for="public_kind"><?= e(t('users.public_kind')) ?></label>
    <select id="public_kind" name="public_kind">
      <option value="students"<?= ($old['public_kind'] ?? '') !== 'teachers' ? ' selected' : '' ?>><?= e(t('users.pk_students')) ?></option>
      <option value="teachers"<?= ($old['public_kind'] ?? '') === 'teachers' ? ' selected' : '' ?>><?= e(t('users.pk_teachers')) ?></option>
    </select>
    <p class="field-hint"><?= e(t('users.public_kind_hint')) ?></p>
  </div>
  <div class="row">
    <div class="field" data-f="blood_group">
      <label for="blood_group"><?= e(t('profile.f.blood_group')) ?></label>
      <select id="blood_group" name="blood_group">
        <option value=""><?= e(t('profile.select')) ?></option>
        <?php foreach (\App\Services\ProfileFields::BLOOD as $b): ?><option value="<?= e($b) ?>"<?= ($old['blood_group'] ?? '') === $b ? ' selected' : '' ?>><?= e($b) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field" data-f="address">
      <label for="address"><?= e(t('profile.f.address')) ?></label>
      <input id="address" name="address" type="text" maxlength="300" value="<?= e($old['address'] ?? '') ?>">
    </div>
  </div>
  <div class="row">
    <div class="field" data-f="father_name">
      <label for="father_name"><?= e(t('profile.f.father_name')) ?></label>
      <input id="father_name" name="father_name" type="text" maxlength="120" value="<?= e($old['father_name'] ?? '') ?>">
    </div>
    <div class="field" data-f="mother_name">
      <label for="mother_name"><?= e(t('profile.f.mother_name')) ?></label>
      <input id="mother_name" name="mother_name" type="text" maxlength="120" value="<?= e($old['mother_name'] ?? '') ?>">
    </div>
  </div>

  <h3 class="form-sec" data-sec="academic"><?= e(t('users.sec_academic')) ?></h3>
  <div class="row">
    <div class="field" data-f="department_id">
      <label for="department_id"><?= e(t('profile.f.department_id')) ?><?= $req('department_id') ?></label>
      <select id="department_id" name="department_id">
        <option value=""><?= e(t('profile.select')) ?></option>
        <?php foreach ($departments as $faculty => $list): ?>
          <optgroup label="<?= e($faculty) ?>">
            <?php foreach ($list as $d): ?><option value="<?= (int) $d['id'] ?>"<?= (string) $d['id'] === (string) ($old['department_id'] ?? '') ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field" data-f="designation">
      <label for="designation"><?= e(t('profile.f.designation')) ?><?= $req('designation') ?></label>
      <input id="designation" name="designation" type="text" maxlength="120" value="<?= e($old['designation'] ?? '') ?>"<?= $designations ? ' list="dl-designations"' : '' ?>>
      <?php if ($designations): ?><datalist id="dl-designations"><?php foreach ($designations as $d): ?><option value="<?= e($d) ?>"><?php endforeach; ?></datalist><?php endif; ?>
    </div>
  </div>
  <div class="row">
    <div class="field" data-f="academic_session">
      <label for="academic_session"><?= e(t('profile.f.academic_session')) ?><?= $req('academic_session') ?></label>
      <input id="academic_session" name="academic_session" type="text" maxlength="40" value="<?= e($old['academic_session'] ?? '') ?>"<?= $sessions ? ' list="dl-sessions"' : '' ?> placeholder="2024-25">
      <?php if ($sessions): ?><datalist id="dl-sessions"><?php foreach ($sessions as $d): ?><option value="<?= e($d) ?>"><?php endforeach; ?></datalist><?php endif; ?>
    </div>
    <div class="field" data-f="batch">
      <label for="batch"><?= e(t('profile.f.batch')) ?><?= $req('batch') ?></label>
      <input id="batch" name="batch" type="text" maxlength="20" value="<?= e($old['batch'] ?? '') ?>" placeholder="54th">
    </div>
  </div>

  <h3 class="form-sec"><?= e(t('users.sec_contact')) ?></h3>
  <div class="field" data-f="email">
    <label for="email"><?= e(t('profile.f.email')) ?><?= $req('email') ?></label>
    <input id="email" name="email" type="email" maxlength="190" value="<?= e($old['email'] ?? '') ?>">
    <p class="field-hint" data-email-hint><?= e(t('users.email_hint')) ?></p>
  </div>

  <?php if (!empty($canSlug)): ?>
  <div class="field">
    <label for="public_slug"><?= e(t('users.public_slug')) ?></label>
    <input id="public_slug" name="public_slug" type="text" maxlength="40" value="<?= e($old['public_slug'] ?? '') ?>" autocapitalize="none" spellcheck="false" placeholder="<?= e(t('users.public_slug_ph')) ?>">
    <p class="field-hint"><?= e(t('users.public_slug_hint')) ?></p>
    <?php if (!empty($slugError)): ?><p class="field-error" role="alert"><?= e($slugError) ?></p><?php endif; ?>
  </div>
  <?php endif; ?>
</div>
