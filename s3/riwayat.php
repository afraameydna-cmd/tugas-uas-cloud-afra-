<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';
require_once __DIR__ . '/../includes/produk.php';

use Aws\Exception\AwsException;

$pageTitle = 'Riwayat Penjualan';
$activeNav = 's3';

$bucket = $_GET['bucket'] ?? '';
$error = '';
$log = [];
$totalQty = 0;
$totalOmzet = 0.0;

try {
    $s3 = getS3Client();
    $log = array_reverse(readSalesLog($s3, $bucket));
    foreach ($log as $entry) {
        $totalQty += (int) $entry['jumlah'];
        $totalOmzet += (float) $entry['total'];
    }
} catch (AwsException $e) {
    $error = $e->getAwsErrorMessage() ?? $e->getMessage();
}

include __DIR__ . '/../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Gudang · <?= htmlspecialchars($bucket) ?></div>
    <h1>Riwayat Penjualan</h1>
    <div class="breadcrumb">
      <a href="/skincare-manager/s3/index.php">Semua Gudang</a> <span class="sep">/</span>
      <a href="/skincare-manager/s3/index.php?bucket=<?= urlencode($bucket) ?>"><?= htmlspecialchars($bucket) ?></a> <span class="sep">/</span>
      Riwayat Penjualan
    </div>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="stat-grid">
  <div class="stat-card icon-card">
    <div class="icon-box tone-run">📦</div>
    <div class="value"><?= $totalQty ?></div>
    <div class="label">Total Unit Terjual</div>
  </div>
  <div class="stat-card icon-card">
    <div class="icon-box tone-blue">💰</div>
    <div class="value" style="font-size:22px;"><?= formatRupiah($totalOmzet) ?></div>
    <div class="label">Total Omzet</div>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2>Transaksi</h2></div>
  <div class="panel-body">
    <?php if (empty($log)): ?>
      <div class="empty-state">Belum ada transaksi penjualan di gudang ini.</div>
    <?php else: foreach ($log as $entry): ?>
      <div class="rail-row state-run">
        <div class="identity">
          <div class="name">🧾 <?= htmlspecialchars($entry['produk']) ?></div>
          <div class="meta">
            <?= (int) $entry['jumlah'] ?> unit ·
            @<?= formatRupiah($entry['harga']) ?> ·
            Total <?= formatRupiah($entry['total']) ?> ·
            <?= htmlspecialchars($entry['waktu']) ?>
          </div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/layout_footer.php'; ?>
