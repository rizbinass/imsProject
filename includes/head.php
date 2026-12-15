<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'STOKPEDIA - Sistem Manajemen Inventaris';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(url('src/css/output.css')) ?>" />
  <link rel="icon" type="image/png" href="<?= e(url('assets/logo.png')) ?>" />
</head>
<body class="bg-page font-sans text-gray-800">
