<?php
/** @var array $issues */
use App\Core\Csrf;
use App\Services\Articles;
?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'magazines', 'actor' => $actor]); ?>
    <p class="muted"><?= e(t('mag.intro')) ?></p>
    <form method="post" action="/moderator/magazines" class="card pad uni-row" novalidate>
      <?= Csrf::field() ?>
      <label class="field"><span class="label"><?= e(t('mag.new')) ?></span><input type="text" name="title" maxlength="160" placeholder="<?= e(t('mag.title_ph')) ?>" required></label>
      <label class="field"><span class="label"><?= e(t('mag.lang')) ?></span><select name="lang"><?php foreach (Articles::LANGS as $l): ?><option value="<?= e($l) ?>"><?= e(t('explore.lang_' . $l)) ?></option><?php endforeach; ?></select></label>
      <button class="btn btn-primary" type="submit"><?= icon('plus') ?> <?= e(t('mag.create')) ?></button>
    </form>
    <?php if (!$issues): ?><p class="muted"><?= e(t('mag.none')) ?></p><?php else: ?>
      <div class="table-wrap card"><table class="tbl">
        <thead><tr><th><?= e(t('mag.col_issue')) ?></th><th><?= e(t('mag.col_pages')) ?></th><th><?= e(t('mag.col_status')) ?></th><th><?= e(t('mag.col_updated')) ?></th><th></th></tr></thead>
        <tbody><?php foreach ($issues as $i): ?>
          <tr>
            <td><a href="/moderator/magazines/<?= (int) $i['id'] ?>"><strong><?= e($i['title']) ?></strong></a><br><span class="muted small"><?= e((string) $i['issue_label']) ?></span></td>
            <td><?= e(num((int) $i['item_n'])) ?></td>
            <td><span class="badge <?= $i['status'] === 'ready' ? 'badge-ok' : '' ?>"><?= e(t('mag.st_' . $i['status'])) ?></span></td>
            <td class="muted small"><?= e(time_ago($i['updated_at'])) ?></td>
            <td class="actions-cell"><a class="btn btn-ghost btn-sm" href="/moderator/magazines/<?= (int) $i['id'] ?>"><?= icon('pencil') ?> <?= e(t('mag.open')) ?></a></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </div>
</section>
