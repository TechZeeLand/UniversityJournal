<?php /** @var array $actor @var array $a @var array $v @var array $changes @var ?array $diff */ use App\Core\Csrf; ?>
<section class="section">
  <div class="wrap">
    <h1 class="h-md"><?= e(t('portal.mod_title')) ?></h1>
    <?php \App\Core\View::partial('portal/_nav', ['active' => 'articles', 'actor' => $actor]); ?>
    <p><a href="/moderator/articles/<?= (int) $a['id'] ?>/versions">‹ <?= e(t('rev.versions')) ?></a></p>
    <div class="card pad">
      <p class="kicker"><?= e(t('rev.version_n', ['n' => (int) $v['version_no']])) ?> · <?= e(t('rev.replaced_on', ['date' => fmt_dt($v['decided_at'])])) ?></p>
      <h2 class="h-md"<?= art_attrs($v) ?>><?= e($v['title']) ?></h2>
      <p class="muted"><?= e(t('rev.compare_live')) ?></p>
      <?php \App\Core\View::partial('portal/_changes', ['changes' => $changes]); ?>
      <h3 class="h-sm"><?= e(t('rev.diff_body')) ?></h3>
      <?php \App\Core\View::partial('portal/_diff', ['diff' => $diff, 'newText' => (string) $v['body']]); ?>
    </div>
    <form method="post" action="/moderator/versions/<?= (int) $v['id'] ?>/restore" class="form card pad" data-confirm="<?= e(t('rev.confirm_restore')) ?>">
      <?= Csrf::field() ?>
      <p><?= e(t('rev.restore_d')) ?></p>
      <button class="btn btn-primary" type="submit"><?= icon('rotate-ccw') ?> <?= e(t('rev.restore')) ?></button>
    </form>
  </div>
</section>
