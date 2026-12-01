<?php
/** Cite this article: one block per switched-on format (text + Copy button; BibTeX and RIS also download). @var array $a @var list<array{key:string,text:string,html:string,file:?string}> $cite */
?>
<section class="cite-box card pad" id="cite" aria-labelledby="cite-h">
  <h2 id="cite-h" class="h-sm first"><?= icon('quote') ?> <?= e(t('cite.title')) ?></h2>
  <p class="muted small"><?= e(t('cite.intro')) ?></p>
  <?php foreach ($cite as $c): $cid = 'cite-' . $c['key']; ?>
    <div class="cite-row">
      <div class="cite-head">
        <h3><?= e(t('cite.f_' . $c['key'])) ?></h3>
        <span class="cite-actions">
          <button type="button" class="btn btn-ghost btn-sm" data-copy="<?= e($cid) ?>" data-done="<?= e(t('ui.copied')) ?>" data-fail="<?= e(t('ui.copy_fail')) ?>"><?= icon('copy') ?> <span><?= e(t('ui.copy')) ?></span></button>
          <?php if ($c['file']): ?><a class="btn btn-ghost btn-sm" href="/article/<?= (int) $a['id'] ?>/cite.<?= e($c['file']) ?>" download><?= icon('download') ?> <span>.<?= e($c['file']) ?></span></a><?php endif; ?>
        </span>
      </div>
      <?php if ($c['file']): ?><pre class="cite-text cite-code" id="<?= e($cid) ?>" dir="ltr"><?= $c['html'] ?></pre>
      <?php else: ?><p class="cite-text" id="<?= e($cid) ?>" dir="auto"><?= $c['html'] ?></p><?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>
