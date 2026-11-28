<?php /** @var array $changes */ if ($changes): ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th><?= e(t('rev.changes_summary')) ?></th><th><?= e(t('rev.before')) ?></th><th><?= e(t('rev.after')) ?></th></tr></thead>
    <tbody><?php foreach ($changes as [$label, $old, $new]): ?><tr><td><?= e(t($label)) ?></td><td class="muted"><?= e($old !== '' ? $old : '—') ?></td><td><?= e($new !== '' ? $new : '—') ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
<?php endif; ?>
