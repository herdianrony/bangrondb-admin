<?php
/** Slug-specific template: only used for page "tentang". */
?>
<!doctype html>
<html lang="<?= $e($page['locale'] ?? 'id') ?>">
<head>
  <meta charset="utf-8">
  <title><?= $e($page['title']) ?> — Tema Minimal</title>
  <link rel="stylesheet" href="<?= $asset('theme.css') ?>">
  <style>:root{--accent:<?= $e($options['accent'] ?? '#22d3ee') ?>}</style>
</head>
<body class="minimal about-page">
  <header><span class="eyebrow">Template khusus: page-tentang.php</span></header>
  <main>
    <h1><?= $e($page['title']) ?></h1>
    <p class="lead">Halaman ini dirender oleh template khusus slug, bukan index.php.</p>
    <?= $renderBlocks($blocks) ?>
  </main>
</body>
</html>
