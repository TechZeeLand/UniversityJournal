<?php
/** Contents list and text of a guide. @var array $g  title, html, toc */
$bn = \App\Core\I18n::locale() === 'bn';
?>
<?php if ($bn): ?><div class="alert alert-info" role="note"><?= icon('info') ?><span><?= e(t('howto.lang_note')) ?></span></div><?php endif; ?>
<?php if (!empty($g['toc'])): ?>
  <nav class="card pad howto-toc" aria-labelledby="howto-toc-h">
    <h2 class="h-sm first" id="howto-toc-h"><?= e(t('howto.contents')) ?></h2>
    <ol>
      <?php foreach ($g['toc'] as $item): ?>
        <li><a href="#<?= e($item['id']) ?>"><?= e(preg_replace('/^\d+\.\s*/', '', $item['label'])) ?></a></li>
      <?php endforeach; ?>
    </ol>
  </nav>
<?php endif; ?>
<article class="prose howto-body" lang="en" dir="ltr"><?= $g['html'] ?></article>
<p class="small"><a href="#main"><?= e(t('howto.top')) ?></a></p>
