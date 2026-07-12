<?php
/**
 * Expects $activeNav to be set by the including page: 'dashboard' | 's3' | 'ec2' | 'cloudwatch' | 'health' | 'settings'
 */
$activeNav = $activeNav ?? '';
$displayName = function_exists('currentDisplayName') ? currentDisplayName() : ($_SESSION['username'] ?? 'User');
$initials = strtoupper(substr($displayName, 0, 2));
$localstackEndpoint = defined('LOCALSTACK_ENDPOINT') ? LOCALSTACK_ENDPOINT : 'http://localhost:4566';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'Console' ?> · Skincare Stock Manager</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/skincare-manager/assets/css/style.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand"><span class="dot"></span> Skincare Stock Manager</div>

    <div class="section-label">TOKO</div>
    <a class="nav-item <?= $activeNav === 's3' ? 'active' : '' ?>" href="/skincare-manager/s3/index.php"><span class="ico">🧴</span> Gudang & Stok</a>
    <a class="nav-item <?= $activeNav === 'ec2' ? 'active' : '' ?>" href="/skincare-manager/ec2/index.php"><span class="ico">🏪</span> Cabang Toko</a>

    <div class="section-label">LAINNYA</div>
    <a class="nav-item <?= $activeNav === 'cloudwatch' ? 'active' : '' ?>" href="/skincare-manager/cloudwatch.php"><span class="ico">📈</span> Traffic Cabang</a>
    <a class="nav-item <?= $activeNav === 'health' ? 'active' : '' ?>" href="/skincare-manager/healthcheck.php"><span class="ico">💓</span> Health Check</a>
    <a class="nav-item <?= $activeNav === 'settings' ? 'active' : '' ?>" href="/skincare-manager/settings.php"><span class="ico">⚙</span> Pengaturan</a>

    <div class="status-widget">
      <div class="row1"><span class="led"></span> LocalStack</div>
      <div class="meta">Status: Healthy</div>
      <div class="meta">Endpoint: <?= htmlspecialchars($localstackEndpoint) ?></div>
      <a class="btn btn-primary btn-sm status-widget btn" href="/skincare-manager/healthcheck.php">♥ Cek Kesehatan</a>
    </div>

    <div class="footer-note">Skincare Stock Manager v1.0.0<br>© <?= date('Y') ?> LocalStack</div>
  </aside>

  <div style="flex:1; display:flex; flex-direction:column; min-width:0;">
    <div class="topbar">
      <div class="search-box">
        🔍 <input type="text" placeholder="Cari produk, gudang, cabang...">
      </div>
      <div class="region-select">📍 <?= htmlspecialchars(currentRegion()) ?></div>
      <div class="icon-btn">🌙</div>
      <a class="user-chip" href="/skincare-manager/settings.php" style="display:flex; text-decoration:none;">
        <span class="avatar"><?= htmlspecialchars($initials) ?></span>
        <span class="name"><?= htmlspecialchars($displayName) ?></span> ▾
      </a>
    </div>

    <main class="main">
      <?php if ($msg = flash('success')): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>
      <?php if ($msg = flash('error')): ?>
        <div class="alert alert-error"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>