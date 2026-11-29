<?php /** @var array $actor @var array $a @var array $rev @var array $changes @var ?array $diff */ use App\Core\Csrf; use App\Services\Articles; $st = (string) $rev['status']; ?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'articles', 'actor' => $actor]); ?>
    <p><a href="/moderator/revisions">‹ <?= e(t('rev.title')) ?></a></p>
    <div class="card pad">
      <p class="kicker"><?= e(t('rev.status_' . $st)) ?> · <?= e(display_name($a)) ?> (<?= e(role_label($a['role'])) ?>)<?= $rev['submitted_at'] ? ' · ' . e(fmt_dt($rev['submitted_at'])) : '' ?></p>
      <h2 class="h-md"<?= art_attrs($a) ?>><?= e($rev['title']) ?></h2>
      <p class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(Articles::url($a)) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?> <?= e(t('review.view_live')) ?></a>
        <a class="btn btn-ghost btn-sm" href="/moderator/articles/<?= (int) $a['id'] ?>/versions"><?= icon('history') ?> <?= e(t('rev.versions')) ?></a></p>
      <?php \App\Core\View::partial('portal/_changes', ['changes' => $changes]); ?>
      <h3 class="h-sm"><?= e(t('rev.diff_body')) ?></h3>
      <?php \App\Core\View::partial('portal/_diff', ['diff' => $diff, 'newText' => (string) $rev['body']]); ?>
    </div>
    <?php if ($st === 'pending'): ?>
    <form method="post" action="/moderator/revisions/<?= (int) $rev['id'] ?>/review" class="form card pad">
      <?= Csrf::field() ?>
      <h2 class="h-sm first"><?= e(t('review.decision')) ?></h2>
      <div class="field"><label for="note"><?= e(t('rev.note')) ?></label>
        <textarea id="note" name="note" rows="4" maxlength="1500"></textarea>
        <p class="field-hint"><?= e(t('rev.note_hint')) ?></p></div>
      <div class="actions">
        <button class="btn btn-primary" name="action" value="approve" type="submit"><?= icon('circle-check') ?> <?= e(t('rev.approve')) ?></button>
        <button class="btn btn-ghost" name="action" value="changes" type="submit"><?= icon('pencil') ?> <?= e(t('rev.changes')) ?></button>
        <button class="btn btn-danger" name="action" value="reject" type="submit" data-confirm="<?= e(t('rev.confirm_reject')) ?>"><?= e(t('rev.reject')) ?></button>
      </div>
    </form>
    <?php elseif (!empty($rev['review_note'])): ?><div class="review-note"><strong><?= e(t('write.reviewer_note')) ?>:</strong> <?= nl2br(e((string) $rev['review_note'])) ?></div><?php endif; ?>
  </div>
</section>
