<?php
declare(strict_types=1);

requireAdmin();
$pageTitle = ($adminPageTitle ?? 'Dashboard Admin') . ' — Admin ' . setting('shop_name', 'S.O Barbershop & Tattoo');
$flash = getFlash();
$adminUser = currentUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/jpeg" href="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(baseUrl('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="admin-body">
<div class="ob-admin-wrapper">
  <?php require_once __DIR__ . '/sidebar_admin.php'; ?>

  <div class="ob-admin-main">
    <header class="ob-admin-topbar d-flex justify-content-between align-items-center no-print">
      <div class="d-flex align-items-center gap-2">
        <button class="btn btn-outline-dark btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebarMobile" aria-label="Menu Admin">
          <i class="bi bi-list fs-5"></i>
        </button>
        <h1 class="h5 fw-bold mb-0 font-display"><?= e($adminPageTitle ?? 'Dashboard') ?></h1>
      </div>

      <div class="d-flex align-items-center gap-3">
        <span class="badge <?= isSuperAdmin() ? 'bg-dark text-warning' : 'bg-secondary-subtle text-secondary-emphasis' ?> font-tech">
          <?= e(roleLabel((string) ($adminUser['role'] ?? 'admin'))) ?>
        </span>
        <span class="small text-muted d-none d-sm-inline">
          <i class="bi bi-person-circle me-1"></i><?= e($adminUser['name'] ?? 'Admin') ?>
        </span>
        <a href="<?= e(baseUrl('auth/logout.php')) ?>" class="btn btn-outline-danger btn-sm">
          <i class="bi bi-box-arrow-right"></i><span class="d-none d-md-inline ms-1">Logout</span>
        </a>
      </div>
    </header>

    <main class="p-3 p-md-4 flex-grow-1">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show border-0 shadow-sm no-print" role="alert">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>
