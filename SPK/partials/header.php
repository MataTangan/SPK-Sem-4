<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'SPK Laptop';
$activePage = $activePage ?? '';
$isLanding = $isLanding ?? false;
$navItems = [
    'dashboard' => ['label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'url' => 'dashboard.php'],
    'laptop' => ['label' => 'Data Laptop', 'icon' => 'bi-laptop', 'url' => 'data_laptop.php'],
    'kriteria' => ['label' => 'Kriteria', 'icon' => 'bi-sliders2', 'url' => 'data_kriteria.php'],
    'saw' => ['label' => 'SAW', 'icon' => 'bi-calculator', 'url' => 'perhitungan_saw.php'],
    'topsis' => ['label' => 'TOPSIS', 'icon' => 'bi-diagram-3', 'url' => 'perhitungan_topsis.php'],
    'hasil' => ['label' => 'Hasil Ranking', 'icon' => 'bi-trophy', 'url' => 'hasil.php'],
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle); ?> - SPK Laptop</title>
    <script>
        document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('spk-theme') || 'dark');
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= $isLanding ? 'landing-body' : 'admin-body'; ?>">
<?php if ($isLanding): ?>
    <nav class="navbar navbar-expand-lg landing-nav fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <span class="brand-mark">S</span> SPK Laptop
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" aria-controls="landingNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="landingNav">
                <div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <a class="nav-link" href="#metode">Metode</a>
                    <a class="nav-link" href="#fitur">Fitur</a>
                    <a class="btn btn-cyan px-4" href="dashboard.php">Masuk Dashboard</a>
                    <button class="theme-toggle" type="button" data-theme-toggle aria-label="Ubah tema">
                        <i class="bi bi-moon-stars"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>
<?php else: ?>
    <div class="admin-shell">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <span class="brand-mark">S</span>
                <div>
                    <strong>SPK Laptop</strong>
                    <small>Decision Intelligence</small>
                </div>
            </div>
            <div class="sidebar-system">
                <span>AI Ranking Core</span>
                <strong>SAW x TOPSIS</strong>
            </div>
            <nav class="sidebar-nav">
                <?php foreach ($navItems as $key => $item): ?>
                    <a class="sidebar-link <?= $activePage === $key ? 'active' : ''; ?>" href="<?= e($item['url']); ?>">
                        <i class="bi <?= e($item['icon']); ?>"></i>
                        <span><?= e($item['label']); ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="sidebar-footer">
                <button class="theme-pill" type="button" data-theme-toggle>
                    <i class="bi bi-moon-stars"></i>
                    <span>Dark Mode</span>
                </button>
            </div>
        </aside>
        <main class="content">
            <header class="topbar">
                <button class="icon-btn d-lg-none" type="button" data-sidebar-toggle aria-label="Buka menu">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <p class="eyebrow mb-1">Sistem Pendukung Keputusan</p>
                    <h1 class="page-title"><?= e($pageTitle); ?></h1>
                </div>
                <div class="topbar-actions">
                    <span class="status-chip">System Online</span>
                    <span class="date-chip"><i class="bi bi-calendar3"></i> <?= date('d M Y'); ?></span>
                    <a class="icon-btn" href="index.php" data-bs-toggle="tooltip" data-bs-title="Landing page">
                        <i class="bi bi-house"></i>
                    </a>
                </div>
            </header>
            <section class="page-wrap">
                <?php renderFlash(); ?>
                <?php if (!empty($dbError)): ?>
                    <div class="alert alert-warning glass-alert">
                        Koneksi database belum siap. Jalankan <a href="install.php" class="alert-link">install.php</a> atau import <code>sql/database.sql</code>.
                        <div class="small mt-2"><?= e($dbError); ?></div>
                    </div>
                <?php endif; ?>
<?php endif; ?>
