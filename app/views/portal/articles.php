<?php /** @var array $actor @var string $status @var array $rows @var array $counts */ use App\Services\Articles; ?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'articles', 'actor' => $actor]); ?>
    <?php \App\Core\View::partial('portal/_articles_tabs', ['current' => $status, 'counts' => $counts]); ?>
    <?php if ($status === 'all'): ?>
      <form method="get" action="/moderator/articles" class="filters adm-search" role="search">
        <input type="hidden" name="status" value="all">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('review.search')) ?>" aria-label="<?= e(t('review.search')) ?>">
        <button class="btn btn-ghost btn-sm" type="submit"><?= icon('search') ?> <?= e(t('ui.search')) ?></button>
        <?php if ($q !== ''): ?><a class="btn btn-ghost btn-sm" href="/moderator/articles?status=all"><?= e(t('id.clear_filter')) ?></a><?php endif; ?>
      </form>
      <?php if ($rows): ?><p class="muted small"><?= e(t('review.count', ['n' => $total])) ?></p><?php endif; ?>
    <?php endif; ?>
    <?php if (!$rows): ?><p class="muted"><?= e(t('review.none')) ?></p><?php else: ?>
      <div class="table-wrap card"><table class="tbl">
        <thead><tr><th><?= e(t('write.th_title')) ?></th><th><?= e(t('review.th_author')) ?></th><th><?= e(t('explore.type')) ?></th><?= $status === 'all' ? '<th>' . e(t('users.th_status')) . '</th>' : '' ?><th><?= e(t('review.th_date')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $a): ?>
          <tr>
            <td><a href="/moderator/articles/<?= (int) $a['id'] ?>"<?= art_attrs($a) ?>><?= e($a['title']) ?></a><?= $a['is_featured'] ? ' ' . icon('flame') : '' ?></td>
            <td><?= e(display_name($a)) ?> <span class="badge"><?= e(role_label($a['role'])) ?></span></td>
            <td class="muted"><?= e(Articles::typeName($a)) ?></td>
            <?php if ($status === 'all'): $st = (string) $a['status']; ?>
              <td><span class="badge <?= $st === 'published' ? 'badge-ok' : (in_array($st, ['changes_requested', 'rejected'], true) ? 'badge-warn' : '') ?>"><?= e(t('art.status_' . $st)) ?></span><?php if (!empty($a['pending_edits'])): ?> <a class="badge badge-warn" href="/moderator/revisions"><?= e(t('review.edit_pending')) ?></a><?php endif; ?></td>
            <?php endif; ?>
            <td class="muted small"><?= e(fmt_dt($a['published_at'] ?: $a['updated_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody></table></div>
      <?php if ($status === 'all') \App\Core\View::partial('partials/pager', ['total' => $total, 'per' => $per, 'page' => $page]); ?>
    <?php endif; ?>
  </div>
</section>
