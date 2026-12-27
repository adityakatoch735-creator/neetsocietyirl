<?php
/* <head> + opening <body>. Expects $PAGE_TITLE, optional $BODY_CLASS, $EXTRA_HEAD. */
if (!defined('BOOT_DONE')) {
    require_once dirname(__DIR__) . '/includes/bootstrap.php';
    define('BOOT_DONE', 1);
}
$bname  = cfg('brand.name');
$bsuf   = cfg('brand.suffix');
$title  = $PAGE_TITLE ?? ($bname . $bsuf);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#220707">
<title><?= e($title) ?> · <?= e($bname . $bsuf) ?></title>
<meta name="description" content="Free NEET preparation portal — chapter-wise roadmap, one-shot lectures, short notes and PYQ practice for Physics, Chemistry, Botany and Zoology.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=3">
<link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<?= $EXTRA_HEAD ?? '' ?>
</head>
<body class="<?= e($BODY_CLASS ?? 'app-body') ?>">
