<?php
/** @var array $a @var array $errors @var array $types @var array $departments @var array $teachers @var array $chips */
use App\Core\Csrf; use App\Services\{Articles, Citations, Revisions, Tags};
$err = static fn(string $k) => isset($errors[$k]) ? '<p class="field-error" role="alert">' . e($errors[$k]) . '</p>' : '';
$isRev = isset($revision);
$action = $formAction ?? ($a['id'] ? '/write/' . (int) $a['id'] : '/write');
$autosaveUrl = $autosaveUrl ?? '/write/autosave';
?>
<section class="section">
  <div class="wrap">
    <p><a href="/write">‹ <?= e(t('write.my')) ?></a> &nbsp;·&nbsp; <a href="/dashboard/how-to" target="_blank" rel="noopener"><?= icon('info') ?> <?= e(t('howto.help')) ?></a></p>
    <h1 class="h-md"><?= e($isRev ? t('write.edit_published') : ($a['id'] ? t('write.edit') : t('write.new'))) ?></h1>
    <?php if ($isRev): ?><div class="alert alert-info" role="status"><?= icon('info') ?><span><?= e(t(Revisions::mode() === 'live' ? 'write.rev_info_live' : 'write.rev_info')) ?> <a href="<?= e(Articles::url($a)) ?>" target="_blank" rel="noopener"><?= e(t('write.rev_view_live')) ?></a></span></div><?php endif; ?>
    <?php if (($a['status'] ?? '') === 'archived'): ?><div class="alert alert-info" role="status"><?= icon('info') ?><span><?= e(t('write.archived_info')) ?></span></div><?php endif; ?>
    <?php if (!empty($a['collab_wait'])): ?><div class="alert alert-info" role="status"><?= icon('users') ?><span><?= e(t('write.collab_waiting_info')) ?></span></div><?php endif; ?>
    <?php if (!empty($a['review_note']) && $a['id']): ?><div class="review-note"><strong><?= e(t('write.reviewer_note')) ?>:</strong> <?= nl2br(e((string) $a['review_note'])) ?></div><?php endif; ?>
    <?php if (!empty($errors['profile'])): ?><div class="alert alert-warn" role="alert"><?= icon('triangle-alert') ?><span><?= e($errors['profile']) ?> <a href="/profile"><?= e(t('dash.complete_profile')) ?></a></span></div><?php endif; ?>

    <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="form editor" data-editor data-article-id="<?= (int) $a['id'] ?>" data-autosave="<?= (int) setting('autosave_seconds', '8') ?>" data-autosave-url="<?= e($autosaveUrl) ?>" data-s-saving="<?= e(t('write.autosaving')) ?>" data-s-saved="<?= e(t('write.autosaved')) ?>" data-s-fail="<?= e(t('write.autosave_fail')) ?>" novalidate>
      <?= Csrf::field() ?>
      <div class="field"><label for="title"><?= e(t('write.title')) ?> <span class="req">*</span></label>
        <input id="title" name="title" type="text" maxlength="220" value="<?= e($a['title']) ?>" required<?= art_attrs($a) ?>><?= $err('title') ?></div>
      <div class="field"><label for="summary"><?= e(t('write.summary')) ?></label>
        <textarea id="summary" name="summary" rows="2" maxlength="500"<?= art_attrs($a) ?>><?= e((string) $a['summary']) ?></textarea>
        <p class="field-hint"><?= e(t('write.summary_hint')) ?></p></div>

      <div class="row">
        <div class="field"><label for="type_id"><?= e(t('explore.type')) ?></label>
          <select id="type_id" name="type_id"><option value="0">—</option>
            <?php foreach ($types as $tp): ?><option value="<?= (int) $tp['id'] ?>"<?= (int) $a['type_id'] === (int) $tp['id'] ? ' selected' : '' ?>><?= e(Articles::typeLabel($tp)) ?></option><?php endforeach; ?>
          </select><?= $err('type_id') ?></div>
        <div class="field"><label for="department_id"><?= e(t('profile.f.department_id')) ?></label>
          <select id="department_id" name="department_id"><option value="0">—</option>
            <?php foreach ($departments as $faculty => $list): ?><optgroup label="<?= e($faculty) ?>"><?php foreach ($list as $d): ?><option value="<?= (int) $d['id'] ?>"<?= (int) $a['department_id'] === (int) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
          </select></div>
        <div class="field"><label for="lang"><?= e(t('explore.lang')) ?></label>
          <select id="lang" name="lang"><?php foreach (Articles::LANGS as $l): ?><option value="<?= $l ?>"<?= $a['lang'] === $l ? ' selected' : '' ?>><?= e(t('explore.lang_' . $l)) ?></option><?php endforeach; ?></select></div>
      </div>

      <?php if (Tags::enabled()): $popular = Tags::popular(10); ?>
      <div class="field"><label for="tags"><?= e(t('write.tags')) ?></label>
        <input id="tags" name="tags" type="text" maxlength="600" value="<?= e((string) ($a['tags'] ?? '')) ?>" autocomplete="off"<?= art_attrs($a) ?>>
        <p class="field-hint"><?= e(t('write.tags_hint', ['n' => Tags::max()])) ?></p>
        <?php if ($popular): ?><p class="chips-inline"><?php foreach ($popular as $pt): ?><button type="button" class="chip-btn" data-tag-add="<?= e($pt['name']) ?>">#<?= e($pt['name']) ?></button> <?php endforeach; ?></p><?php endif; ?></div>
      <?php endif; ?>

<?php if (Citations::doiEnabled() || Citations::refsEnabled()): ?>
      <fieldset class="field-group" id="cite-box">
        <legend><?= icon('quote') ?> <?= e(t('cite.editor_title')) ?></legend>
        <?php if (Citations::doiEnabled()): ?>
        <div class="field"><label for="doi"><?= e(t('cite.doi')) ?></label>
          <input id="doi" name="doi" type="text" maxlength="150" inputmode="url" autocomplete="off" placeholder="10.1234/example.5678" value="<?= e((string) ($a['doi'] ?? '')) ?>"><?= $err('doi') ?>
          <p class="field-hint"><?= e(t('cite.doi_hint')) ?></p></div>
        <?php else: ?><input type="hidden" name="doi" value="<?= e((string) ($a['doi'] ?? '')) ?>"><?php endif; ?>
        <?php if (Citations::refsEnabled()): ?>
        <div class="field"><label for="refs"><?= e(t('cite.refs')) ?></label>
          <textarea id="refs" name="refs" rows="6"<?= art_attrs($a) ?>><?= e((string) ($a['refs'] ?? '')) ?></textarea>
          <p class="field-hint"><?= e(t('cite.refs_hint', ['n' => Citations::refsMax()])) ?></p></div>
        <?php else: ?><input type="hidden" name="refs" value="<?= e((string) ($a['refs'] ?? '')) ?>"><?php endif; ?>
      </fieldset>
      <?php endif; ?>

<?php if (!$isRev): ?>
      <fieldset class="field-group" id="privacy-box">
        <legend><?= icon('eye') ?> <?= e(t('priv.title')) ?></legend>
        <div class="radio-cards">
          <?php foreach (Articles::PRIVACY as $pv): ?>
            <label class="radio-card"><input type="radio" name="privacy" value="<?= $pv ?>"<?= ($a['privacy'] ?? 'public') === $pv ? ' checked' : '' ?>>
              <span><strong><?= e(t('priv.' . $pv)) ?></strong><small class="muted"><?= e(t('priv.' . $pv . '_d')) ?></small></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>

      <?php if (setting('submission_enabled', '1') === '1'): $fs = (int) ($a['for_submission'] ?? 0) === 1; ?>
      <fieldset class="field-group">
        <legend><?= icon('graduation-cap') ?> <?= e(t('sub.title')) ?></legend>
        <label class="check"><input type="checkbox" name="for_submission" value="1" data-reveal="#sub-box"<?= $fs ? ' checked' : '' ?>> <?= e(t('sub.button')) ?></label>
        <p class="field-hint"><?= e(t('sub.hint')) ?></p>
        <div id="sub-box"<?= $fs ? '' : ' hidden' ?>>
          <div class="field"><label for="sub_to_user_id"><?= e(t('sub.to')) ?></label>
            <select id="sub_to_user_id" name="sub_to_user_id" data-sub-teacher>
              <option value="0"><?= e(t('sub.other_teacher')) ?></option>
              <?php foreach ($teachers as $tc): ?><option value="<?= (int) $tc['id'] ?>"<?= (int) ($a['sub_to_user_id'] ?? 0) === (int) $tc['id'] ? ' selected' : '' ?>><?= e(display_name($tc) . (trim((string) $tc['designation']) !== '' ? ' — ' . $tc['designation'] : '') . (trim((string) $tc['dept_en']) !== '' ? ' (' . $tc['dept_en'] . ')' : '')) ?></option><?php endforeach; ?>
            </select><?= $err('sub_to') ?></div>
          <div class="row" data-sub-other>
            <div class="field"><label for="sub_to_name"><?= e(t('sub.name')) ?></label><input id="sub_to_name" name="sub_to_name" type="text" maxlength="160" value="<?= e((string) ($a['sub_to_name'] ?? '')) ?>"></div>
            <div class="field"><label for="sub_to_designation"><?= e(t('sub.designation')) ?></label><input id="sub_to_designation" name="sub_to_designation" type="text" maxlength="160" value="<?= e((string) ($a['sub_to_designation'] ?? '')) ?>"><p class="field-hint"><?= e(t('sub.designation_hint')) ?></p></div>
          </div>
          <div class="row">
            <div class="field"><label for="course_code"><?= e(t('sub.code')) ?></label><input id="course_code" name="course_code" type="text" maxlength="40" value="<?= e((string) ($a['course_code'] ?? '')) ?>"><?= $err('course_code') ?></div>
            <div class="field"><label for="course_title"><?= e(t('sub.course')) ?></label><input id="course_title" name="course_title" type="text" maxlength="190" value="<?= e((string) ($a['course_title'] ?? '')) ?>"><?= $err('course_title') ?></div>
          </div>
        </div>
      </fieldset>
      <?php endif; ?>

      <?php if (\App\Services\Collab::enabled()): $on = !empty($chips) || !empty($a['collab_on']); ?>
      <fieldset class="field-group">
        <legend><?= icon('users') ?> <?= e(t('collab.title')) ?></legend>
        <label class="check"><input type="checkbox" name="collab_on" value="1" data-reveal="#collab-box"<?= $on ? ' checked' : '' ?>> <?= e(t('collab.checkbox')) ?></label>
        <p class="field-hint"><?= e(t('collab.hint', ['n' => \App\Services\Collab::max()])) ?></p>
        <div id="collab-box"<?= $on ? '' : ' hidden' ?> data-collab data-max="<?= \App\Services\Collab::max() ?>" data-s-none="<?= e(t('collab.none_found')) ?>" data-s-invited="<?= e(t('collab.st_invited')) ?>" data-s-accepted="<?= e(t('collab.st_accepted')) ?>" data-s-declined="<?= e(t('collab.st_declined')) ?>">
          <?= $err('collab') ?>
          <ul class="chip-list" data-collab-chips>
            <?php foreach ($chips as $ch): ?><li class="chip" data-id="<?= (int) $ch['id'] ?>"><input type="hidden" name="collab[]" value="<?= (int) $ch['id'] ?>"><span><?= e($ch['name']) ?> <small class="muted"><?= e($ch['sub']) ?></small></span>
              <small class="badge <?= ($ch['status'] ?? '') === 'accepted' ? 'badge-ok' : (($ch['status'] ?? '') === 'declined' ? 'badge-danger' : 'badge-warn') ?>"><?= e(t('collab.st_' . ($ch['status'] ?? 'invited'))) ?></small>
              <button type="button" class="link-btn" data-chip-remove aria-label="<?= e(t('collab.remove')) ?>"><?= icon('close') ?></button></li><?php endforeach; ?>
          </ul>
          <div class="field"><label for="collab-q"><?= e(t('collab.search')) ?></label>
            <input id="collab-q" type="search" autocomplete="off" placeholder="<?= e(t('collab.search_ph')) ?>" data-collab-q>
            <ul class="pick-list" data-collab-results hidden></ul></div>
          <p class="field-hint"><?= e(t('collab.confirm_hint')) ?></p>
        </div>
      </fieldset>
      <?php endif; ?>
      <?php endif; ?>

      <div class="field"><span class="label"><?= e(t('write.cover')) ?></span>
        <?php if (!empty($a['cover_path'])): ?><div class="asset-preview"><?= cover_html($a) ?></div>
          <label class="check"><input type="checkbox" name="remove_cover" value="1"> <?= e(t('write.remove_cover')) ?></label><?php endif; ?>
        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif"><?= $err('cover') ?>
        <p class="field-hint"><?= e(t('write.cover_hint')) ?></p></div>

      <div class="field">
        <label for="body"><?= e(t('write.body')) ?></label>
        <div class="md-tools" role="toolbar" aria-label="<?= e(t('write.tools')) ?>">
          <button type="button" data-md="h2" title="<?= e(t('write.t_heading')) ?>"><?= icon('heading') ?></button>
          <button type="button" data-md="bold" title="<?= e(t('write.t_bold')) ?>"><?= icon('bold') ?></button>
          <button type="button" data-md="italic" title="<?= e(t('write.t_italic')) ?>"><?= icon('italic') ?></button>
          <button type="button" data-md="quote" title="<?= e(t('write.t_quote')) ?>"><?= icon('quote') ?></button>
          <button type="button" data-md="ul" title="<?= e(t('write.t_list')) ?>"><?= icon('list') ?></button>
          <button type="button" data-md="link" title="<?= e(t('write.t_link')) ?>"><?= icon('link') ?></button>
          <button type="button" data-md="code" title="<?= e(t('write.t_code')) ?>"><?= icon('code') ?></button>
          <label class="icon-btn" title="<?= e(t('write.t_image')) ?>"><?= icon('image') ?><input type="file" accept="image/*" data-md-image hidden></label>
          <button type="button" data-md-split aria-pressed="false"><?= icon('columns') ?> <?= e(t('write.preview')) ?></button>
        </div>
        <div class="editor-split" data-split>
          <textarea id="body" name="body" class="md-body" maxlength="200000"<?= art_attrs($a) ?>><?= e((string) $a['body']) ?></textarea>
          <div class="md-preview prose" data-preview hidden<?= art_attrs($a) ?>></div>
        </div>
        <?= $err('body') ?>
        <p class="field-hint"><?= e(t('write.md_hint')) ?> <span data-save-state></span></p>
        <?php if (!$isRev): ?><p class="field-hint"><?= e(t('write.autosave_note')) ?></p><?php endif; ?>
      </div>

      <div class="sticky-actions">
        <button class="btn btn-ghost" type="submit" name="action" value="save"><?= icon('save') ?> <?= e(t('write.save_draft')) ?></button>
        <button class="btn btn-primary" type="submit" name="action" value="submit"><?= icon('send') ?> <?= e(t($isRev ? (Revisions::mode() === 'live' ? 'write.publish' : 'write.rev_submit') : (setting('publish_needs_review', '1') === '1' ? 'write.submit' : 'write.publish'))) ?></button>
      </div>
    </form>
    <?php if ($isRev): ?>
      <form method="post" action="/write/<?= (int) $a['id'] ?>/revise/discard" class="inline" data-confirm="<?= e(t('write.rev_confirm_discard')) ?>"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash-2') ?> <?= e(t('write.rev_discard')) ?></button></form>
    <?php endif; ?>
  </div>
</section>
