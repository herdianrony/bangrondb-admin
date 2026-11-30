<?php
/** Minimal theme: generic fallback. */
$accent = $options['accent'] ?? '#22d3ee';
?>
<!doctype html>
<html lang="<?= $e($page['locale'] ?? 'id') ?>">
<head>
  <meta charset="utf-8">
  <title><?= $e($page['seo']['title'] ?? $page['title']) ?></title>
  <link rel="stylesheet" href="<?= $asset('theme.css') ?>">
  <style>:root{--accent:<?= $e($accent) ?>}</style>
</head>
<body class="minimal">
  <nav><a href="/">home</a><span><?= $e($page['slug']) ?></span></nav>
  <article>
    <h1><?= $e($page['title']) ?></h1>
    <?= $renderBlocks($blocks) ?>
  </article>
  <footer>minimal theme · <?= $e($theme['slug']) ?></footer>
</body>
</html>
