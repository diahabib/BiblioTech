<?php
// Template de base pour toutes les pages
require_once 'config.php';
require_once 'functions.php';
require_once 'language.php';

$current_lang = LanguageManager::getInstance()->getCurrentLanguage();
$is_rtl = is_rtl();
?>
<!DOCTYPE html>
<html <?php echo get_dir_attribute(); ?> lang="<?php echo $current_lang; ?>" class="<?php echo get_rtl_class(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' . __('site.name') : __('site.name'); ?></title>
    <meta name="description" content="<?php echo isset($page_description) ? $page_description : __('site.description'); ?>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <link rel="stylesheet" href="assets/css/rtl.css">
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: <?php echo $is_rtl ? "'Noto Sans Arabic', 'Inter', sans-serif" : "'Inter', sans-serif"; ?>;
        }
        <?php if (isset($additional_styles)): ?>
            <?php echo $additional_styles; ?>
        <?php endif; ?>
    </style>
</head>
<body>
    <?php include 'navigation.php'; ?>
