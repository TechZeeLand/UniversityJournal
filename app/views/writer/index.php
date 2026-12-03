<?php /** @var array $rows @var bool $complete @var array $revs @var string $editMode */ use App\Core\{Csrf, DB}; use App\Services\Articles; ?>
<section class="section">
  <div class="wrap">
    <div class="toolbar">
      <h1 class="h-md"><?= e(t('write.my')) ?></h1>
      <div class="actions"><?php if (\App\Services\Analytics::authorsMay()): ?><a class="btn btn-ghost" href="/write/stats"><?= icon('bar-chart') ?> <?= e(t('analytics.mine')) ?></a><?php endif; ?><a class="btn btn-ghost" href="/dashboard/how-to"><?= icon('info') ?> <?= e(t('howto.title')) ?></a><a class="btn btn-primary" href="/write/new"><?= icon('square-pen') ?> <?= e(t('write.new')) ?></a></div>
    </div>
    <?php if (!$complete): ?>
      <div class="alert alert-warn" role="status"><?= icon('triangle-alert') ?><span><?= e(t('write.profile_incomplete')) ?> <a href="/profile"><?= e(t('dash.complete_profile')) ?></a></span></div>
    <?php endif; ?>
    <?php if (!$rows): ?>
      <div class="empty card pad center"><span class="card-icon big"><?= icon('pencil') ?></span><h3><?= e(t('write.empty_t')) ?></h3><p class="muted"><?= e(t('write.empty_d')) ?></p></div>
    <?php else: ?>
      <div class="table-wrap"><table class="tbl">
        <thead><tr><th><?= e(t('write.th_title')) ?></th><th><?= e(t('write.th_status')) ?></th><th><?= e(t('write.th_stats')) ?></th><th><?= e(t('write.th_updated')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $a): $st = $a['status']; $editable = in_array($st, Articles::EDITABLE, true); $pv = (string) $a['privacy']; $cc = (int) $a['collab_wait'] === 1 ? \App\Services\Collab::counts((int) $a['id']) : null; ?>
          <tr>
            <td><a href="<?= e(Articles::url($a)) ?>"<?= art_attrs($a) ?>><?= e($a['title']) ?></a></td>
            <td><?php if ($pv !== 'public'): ?><span class="badge" title="<?= e(t('priv.' . $pv . '_d')) ?>"><?= icon($pv === 'private' ? 'lock' : 'link') ?> <?= e(t('priv.' . $pv)) ?></span> <?php endif; ?>
              <?php if ((int) $a['for_submission'] === 1): ?><span class="badge" title="<?= e(t('sub.title')) ?>"><?= icon('graduation-cap') ?> <?= e((string) $a['course_code'] ?: t('sub.badge')) ?></span> <?php endif; ?>
              <?php if ($cc !== null): ?><span class="badge badge-warn"><?= icon('users') ?> <?= e(t('collab.waiting_badge', ['n' => $cc['invited']])) ?></span> <?php endif; ?>
              <span class="badge <?= $st === 'published' ? 'badge-ok' : ($st === 'rejected' ? 'badge-danger' : ($st === 'draft' ? '' : 'badge-warn')) ?>"><?= e(t('art.status_' . $st)) ?></span></td>
            <td class="muted small"><?= icon('eye') ?> <?= e(num((int) $a['view_count'])) ?> · <?= icon('thumbs-up') ?> <?= e(num((int) $a['like_count'])) ?> · <?= icon('message-square') ?> <?= e(num((int) $a['comment_count'])) ?></td>
            <td class="muted small"><?= e(fmt_dt($a['updated_at'])) ?></td>
            <td class="actions-cell">
              <?php if ($editable): ?><a class="btn btn-ghost btn-sm" href="/write/<?= (int) $a['id'] ?>"><?= e(t($st === 'archived' ? 'write.edit_resubmit' : 'write.edit')) ?></a>
                <?php if ($cc !== null): ?><form method="post" action="/write/<?= (int) $a['id'] ?>/withdraw" class="inline"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= e(t('write.collab_cancel')) ?></button></form><?php endif; ?>
                <?php if ($st !== 'archived'): ?><form method="post" action="/write/<?= (int) $a['id'] ?>/delete" class="inline" data-confirm="<?= e(t('write.confirm_delete')) ?>"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash-2') ?></button></form><?php endif; ?>
              <?php elseif ($st === 'published' && $editMode !== 'off'): $rs = $revs[(int) $a['id']] ?? null; ?>
                <?php if ($rs === 'pending'): ?>
                  <span class="badge badge-warn"><?= e(t('write.rev_status_pending')) ?></span>
                  <form method="post" action="/write/<?= (int) $a['id'] ?>/revise/withdraw" class="inline"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= e(t('write.rev_withdraw')) ?></button></form>
                <?php else: ?>
                  <?php if ($rs): ?><span class="badge <?= $rs === 'rejected' ? 'badge-danger' : 'badge-warn' ?>"><?= e(t('write.rev_status_' . $rs)) ?></span><?php endif; ?>
                  <a class="btn btn-ghost btn-sm" href="/write/<?= (int) $a['id'] ?>/revise"><?= e(t($rs ? 'write.rev_continue' : 'write.edit')) ?></a>
                <?php endif; ?>
              <?php elseif ($st === 'submitted'): ?>
                <form method="post" action="/write/<?= (int) $a['id'] ?>/withdraw" class="inline"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= e(t('write.withdraw')) ?></button></form>
              <?php endif; ?>
              <?php if ($st === 'published'): ?>
                <form method="post" action="/write/<?= (int) $a['id'] ?>/privacy" class="priv-form"><?= Csrf::field() ?>
                  <select name="privacy" aria-label="<?= e(t('priv.title')) ?>"><?php foreach (Articles::PRIVACY as $o): ?><option value="<?= $o ?>"<?= $pv === $o ? ' selected' : '' ?>><?= e(t('priv.' . $o)) ?></option><?php endforeach; ?></select>
                  <button class="btn btn-ghost btn-sm" type="submit"><?= e(t('priv.save')) ?></button></form>
              <?php endif; ?>
            </td>
          </tr>
          <?php if (in_array($revs[(int) $a['id']] ?? '', ['changes_requested', 'rejected'], true)): $rn = DB::val("SELECT review_note FROM article_revisions WHERE article_id = ? AND status IN ('changes_requested','rejected') ORDER BY id DESC LIMIT 1", [(int) $a['id']]); if ($rn): ?>
            <tr><td colspan="5"><div class="review-note"><strong><?= e(t('write.reviewer_note')) ?>:</strong> <?= nl2br(e((string) $rn)) ?></div></td></tr>
          <?php endif; endif; ?>
          <?php if ($a['status'] === 'changes_requested' || $a['status'] === 'rejected'): $n = DB::val('SELECT review_note FROM articles WHERE id = ?', [(int) $a['id']]); if ($n): ?>
            <tr><td colspan="5"><div class="review-note"><strong><?= e(t('write.reviewer_note')) ?>:</strong> <?= nl2br(e((string) $n)) ?></div></td></tr>
          <?php endif; endif; ?>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
  </div>
</section>
