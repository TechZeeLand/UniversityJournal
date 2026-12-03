<?php /** The two How-to guides in the Tech portal. @var array $rows  slug, title, langs[en|bn] => edited, at, has */ ?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.tech_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'guides', 'actor' => $actor]); ?>
    <p class="muted"><?= e(t('guides.intro')) ?></p>
    <div class="table-wrap card">
      <table class="tbl">
        <thead><tr><th><?= e(t('guides.th_guide')) ?></th><th>English</th><th>বাংলা</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td>
              <a class="usercell" href="/tech/guides/<?= e($r['slug']) ?>"><?= e(t('guides.' . $r['slug'])) ?></a>
              <div class="muted small"><?= e(t('guides.for_' . $r['slug'])) ?></div>
            </td>
            <?php foreach (['en', 'bn'] as $l): $c = $r['langs'][$l]; ?>
              <td>
                <?php if (!$c['has']): ?><span class="badge badge-warn"><?= e(t('guides.state_empty')) ?></span>
                <?php elseif ($c['edited']): ?><span class="badge badge-ok"><?= e(t('guides.state_edited')) ?></span><div class="muted small"><?= e(fmt_dt((string) $c['at'])) ?></div>
                <?php else: ?><span class="badge"><?= e(t('guides.state_original')) ?></span><?php endif; ?>
              </td>
            <?php endforeach; ?>
            <td class="actions-cell">
              <a class="btn btn-ghost btn-sm" href="/tech/guides/<?= e($r['slug']) ?>"><?= icon('pencil') ?> <?= e(t('pages.edit')) ?></a>
              <a class="btn btn-ghost btn-sm" href="<?= $r['slug'] === 'author' ? '/dashboard/how-to' : '/moderator/how-to' ?>" target="_blank" rel="noopener"><?= icon('external-link') ?> <?= e(t('guides.open')) ?></a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
