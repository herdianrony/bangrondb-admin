<?php
/** Default theme: fallback template for every page. */
$accent = $options['accent'] ?? '#6366f1';
$tagline = $options['tagline'] ?? 'Bangron Studio';
?>
<!doctype html>
<html lang="<?= $e($page['locale'] ?? 'id') ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= $e($page['seo']['title'] ?? $page['title']) ?></title>
  <meta name="description" content="<?= $e($page['seo']['description'] ?? '') ?>">
  <link rel="stylesheet" href="<?= $asset('theme.css') ?>">
  <style>:root{--accent:<?= $e($accent) ?>}</style>
</head>
<body data-theme="<?= $e($activeTheme) ?>">
  <header class="site-header">
    <a class="brand" href="/">Bangron Studio</a>
    <span class="tagline"><?= $e($tagline) ?></span>
  </header>
  <main class="site-main">
    <h1 class="page-title"><?= $e($page['title']) ?></h1>
    <?= $renderBlocks($blocks) ?>
  </main>
  <footer class="site-footer">Rendered by theme <strong><?= $e($theme['label'] ?? $theme['slug']) ?></strong> · v<?= $e($page['version'] ?? 1) ?></footer>
</body>
</html>
