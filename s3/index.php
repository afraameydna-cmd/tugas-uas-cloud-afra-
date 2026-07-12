<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';
require_once __DIR__ . '/../includes/produk.php';

use Aws\Exception\AwsException;

$pageTitle = 'Gudang Produk';
$activeNav = 's3';

$bucket = $_GET['bucket'] ?? null;
$error = '';

$s3 = getS3Client();

if (!$bucket) {
    // ----- Daftar Gudang (bucket) -----
    $buckets = [];
    try {
        $buckets = $s3->listBuckets()['Buckets'];
    } catch (AwsException $e) {
        $error = $e->getAwsErrorMessage() ?? $e->getMessage();
    }
} else {
    // ----- Daftar produk di dalam satu gudang -----
    $products = [];
    try {
        $result = $s3->listObjectsV2(['Bucket' => $bucket]);
        foreach (($result['Contents'] ?? []) as $obj) {
            if (!isProductKey($obj['Key'])) continue;
            $p = readProduct($s3, $bucket, $obj['Key']);
            if ($p === null) continue;
            $p['_key'] = $obj['Key'];
            $products[] = $p;
        }
    } catch (AwsException $e) {
        $error = $e->getAwsErrorMessage() ?? $e->getMessage();
    }
}

include __DIR__ . '/../includes/layout_header.php';
?>

<?php if (!$bucket): ?>

  <div class="page-header">
    <div>
      <div class="eyebrow">Gudang · Stok Produk</div>
      <h1>Gudang / Kategori</h1>
      <div class="subtitle">Setiap gudang menyimpan produk skincare dari satu kategori (mis. serum, sunscreen, moisturizer).</div>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('createBucketForm').classList.toggle('open-panel')">+ Buat Gudang</button>
  </div>

  <div class="panel" id="createBucketForm" style="display:none;">
    <div class="panel-header"><h2>Buat Gudang / Kategori Baru</h2></div>
    <div class="panel-body pad">
      <form method="POST" action="/skincare-manager/s3/create_bucket.php">
        <label for="name">Nama Gudang (huruf kecil, tanpa spasi)</label>
        <input type="text" name="name" id="name" pattern="[a-z0-9.\-]{3,63}" required placeholder="gudang-serum">
        <button type="submit" class="btn btn-primary">Buat Gudang</button>
      </form>
    </div>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="panel">
    <div class="panel-body">
      <?php if (empty($buckets)): ?>
        <div class="empty-state">Belum ada gudang. Buat gudang pertama Anda di atas.</div>
      <?php else: foreach ($buckets as $b): ?>
        <div class="rail-row state-run">
          <div class="identity">
            <div class="name">🏬 <?= htmlspecialchars($b['Name']) ?></div>
            <div class="meta">dibuat <?= $b['CreationDate']->format('d M Y H:i') ?></div>
          </div>
          <div class="row-actions">
            <a class="btn btn-sm" href="/skincare-manager/s3/index.php?bucket=<?= urlencode($b['Name']) ?>">Buka Gudang</a>
            <a class="btn btn-sm" href="/skincare-manager/s3/riwayat.php?bucket=<?= urlencode($b['Name']) ?>">Riwayat Penjualan</a>
            <a class="btn btn-sm" href="/skincare-manager/s3/permissions.php?bucket=<?= urlencode($b['Name']) ?>">Katalog Online</a>
            <form method="POST" action="/skincare-manager/s3/delete_bucket.php" onsubmit="return confirm('Hapus gudang <?= htmlspecialchars($b['Name']) ?>? Gudang harus kosong.');" style="display:inline;">
              <input type="hidden" name="name" value="<?= htmlspecialchars($b['Name']) ?>">
              <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

<?php else: ?>

  <div class="page-header">
    <div>
      <div class="eyebrow">Gudang · <?= htmlspecialchars($bucket) ?></div>
      <h1>Daftar Produk</h1>
      <div class="breadcrumb">
        <a href="/skincare-manager/s3/index.php">Semua Gudang</a> <span class="sep">/</span>
        <?= htmlspecialchars($bucket) ?>
      </div>
    </div>
    <div class="row-actions">
      <a class="btn" href="/skincare-manager/s3/riwayat.php?bucket=<?= urlencode($bucket) ?>">📜 Riwayat Penjualan</a>
      <button class="btn btn-primary" onclick="document.getElementById('createProductForm').classList.toggle('open-panel')">+ Tambah Produk</button>
    </div>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="panel" id="createProductForm" style="display:none;">
    <div class="panel-header"><h2>Tambah Produk Baru</h2></div>
    <div class="panel-body pad">
      <form method="POST" action="/skincare-manager/s3/create_product.php">
        <input type="hidden" name="bucket" value="<?= htmlspecialchars($bucket) ?>">
        <label for="nama">Nama Produk</label>
        <input type="text" name="nama" id="nama" required placeholder="Serum Vitamin C 20ml">
        <div class="form-row">
          <div>
            <label for="kategori">Kategori</label>
            <input type="text" name="kategori" id="kategori" placeholder="Serum">
          </div>
          <div>
            <label for="harga">Harga (Rp)</label>
            <input type="number" name="harga" id="harga" min="0" required placeholder="85000">
          </div>
        </div>
        <label for="stok">Stok Awal</label>
        <input type="number" name="stok" id="stok" min="0" required placeholder="20">
        <label for="deskripsi">Deskripsi (opsional)</label>
        <input type="text" name="deskripsi" id="deskripsi" placeholder="Serum pencerah wajah">
        <button type="submit" class="btn btn-primary">Simpan Produk</button>
      </form>
    </div>
  </div>

  <div class="panel">
    <div class="panel-body">
      <?php if (empty($products)): ?>
        <div class="empty-state">Belum ada produk di gudang ini. Tambah produk pertama di atas.</div>
      <?php else: ?>
      <div class="product-grid">
      <?php foreach ($products as $p):
        $low = (int) $p['stok'] <= LOW_STOCK_THRESHOLD;
        $visual = productVisual($p['kategori'] ?? '');
      ?>
        <div class="product-card <?= $low ? 'is-low' : '' ?>">
          <div class="product-thumb" style="background: radial-gradient(120% 120% at 30% 20%, <?= $visual['liquid'] ?>22, transparent 60%), var(--bg-panel-raised);">
            <?= productVisualSvg($p['kategori'] ?? '', $p['_key']) ?>
          </div>

          <div class="product-body">
            <div class="product-top">
              <div class="product-name"><?= htmlspecialchars($p['nama']) ?></div>
              <?php if ($low): ?><span class="badge state-warn"><span class="led"></span>Stok Menipis</span><?php endif; ?>
            </div>
            <div class="product-cat"><?= htmlspecialchars($p['kategori'] ?: 'Tanpa kategori') ?></div>

            <div class="product-stats">
              <div class="stat-chip">
                <span class="stat-chip-label">Harga</span>
                <span class="stat-chip-value"><?= formatRupiah($p['harga']) ?></span>
              </div>
              <div class="stat-chip">
                <span class="stat-chip-label">Stok</span>
                <span class="stat-chip-value <?= $low ? 'chip-warn' : '' ?>"><?= (int) $p['stok'] ?></span>
              </div>
              <div class="stat-chip">
                <span class="stat-chip-label">Terjual</span>
                <span class="stat-chip-value"><?= (int) $p['terjual'] ?></span>
              </div>
            </div>

            <div class="product-actions">
              <form method="POST" action="/skincare-manager/s3/restock.php" class="inline-form">
                <input type="hidden" name="bucket" value="<?= htmlspecialchars($bucket) ?>">
                <input type="hidden" name="key" value="<?= htmlspecialchars($p['_key']) ?>">
                <input type="number" name="jumlah" min="1" value="10" class="qty-input">
                <button type="submit" class="btn btn-sm">+ Restock</button>
              </form>
              <form method="POST" action="/skincare-manager/s3/sell.php" class="inline-form">
                <input type="hidden" name="bucket" value="<?= htmlspecialchars($bucket) ?>">
                <input type="hidden" name="key" value="<?= htmlspecialchars($p['_key']) ?>">
                <input type="number" name="jumlah" min="1" value="1" class="qty-input">
                <button type="submit" class="btn btn-sm btn-primary">Catat Jual</button>
              </form>
              <form method="POST" action="/skincare-manager/s3/delete.php" onsubmit="return confirm('Hapus produk ini?');" class="inline-form">
                <input type="hidden" name="bucket" value="<?= htmlspecialchars($bucket) ?>">
                <input type="hidden" name="key" value="<?= htmlspecialchars($p['_key']) ?>">
                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

<?php endif; ?>

<style>.open-panel{display:block !important;}</style>

<?php include __DIR__ . '/../includes/layout_footer.php'; ?>
