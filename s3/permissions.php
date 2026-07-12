<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$pageTitle = 'Katalog Online';
$activeNav = 's3';

$bucket = $_GET['bucket'] ?? '';
$error = '';
$isPublic = null;

$s3 = getS3Client();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'make_public') {
            $s3->putPublicAccessBlock([
                'Bucket' => $bucket,
                'PublicAccessBlockConfiguration' => [
                    'BlockPublicAcls'       => false,
                    'IgnorePublicAcls'      => false,
                    'BlockPublicPolicy'     => false,
                    'RestrictPublicBuckets' => false,
                ],
            ]);
            $policy = [
                'Version'   => '2012-10-17',
                'Statement' => [[
                    'Sid'       => 'PublicReadGetObject',
                    'Effect'    => 'Allow',
                    'Principal' => '*',
                    'Action'    => 's3:GetObject',
                    'Resource'  => "arn:aws:s3:::{$bucket}/*",
                ]],
            ];
            $s3->putBucketPolicy(['Bucket' => $bucket, 'Policy' => json_encode($policy)]);
            flash('success', 'Katalog gudang ini sekarang bersifat publik (read-only).');
        } elseif ($action === 'make_private') {
            $s3->putPublicAccessBlock([
                'Bucket' => $bucket,
                'PublicAccessBlockConfiguration' => [
                    'BlockPublicAcls'       => true,
                    'IgnorePublicAcls'      => true,
                    'BlockPublicPolicy'     => true,
                    'RestrictPublicBuckets' => true,
                ],
            ]);
            try { $s3->deleteBucketPolicy(['Bucket' => $bucket]); } catch (AwsException $e) { /* ignore if none */ }
            flash('success', 'Katalog gudang ini sekarang bersifat privat/internal.');
        }
    } catch (AwsException $e) {
        flash('error', 'Gagal mengubah izin: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
    }
    header('Location: /skincare-manager/s3/permissions.php?bucket=' . urlencode($bucket));
    exit;
}

try {
    $block = $s3->getPublicAccessBlock(['Bucket' => $bucket])['PublicAccessBlockConfiguration'];
    $isPublic = !$block['BlockPublicAcls'] && !$block['BlockPublicPolicy'];
} catch (AwsException $e) {
    // No public access block configured usually means default (blocked) or bucket uses ACLs only
    $isPublic = false;
}

include __DIR__ . '/../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Gudang · <?= htmlspecialchars($bucket) ?></div>
    <h1>Visibilitas Katalog Online</h1>
    <div class="subtitle">Kontrol apakah data produk di gudang ini bisa dilihat publik sebagai katalog online (read-only), atau hanya internal toko.</div>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2>Status Saat Ini</h2>
    <span class="badge <?= $isPublic ? 'state-warn' : 'state-run' ?>">
      <span class="led"></span><?= $isPublic ? 'Publik' : 'Privat' ?>
    </span>
  </div>
  <div class="panel-body pad">
    <p style="color:var(--text-muted); font-size:13.5px; margin-top:0;">
      <?php if ($isPublic): ?>
        Siapa saja dengan tautan produk dapat melihat (GET) data produk di gudang ini — cocok untuk katalog online publik.
      <?php else: ?>
        Hanya tim internal toko (kredensial berwenang) yang dapat mengakses data gudang ini.
      <?php endif; ?>
    </p>
    <form method="POST">
      <?php if ($isPublic): ?>
        <input type="hidden" name="action" value="make_private">
        <button type="submit" class="btn btn-warn">Jadikan Internal (Privat)</button>
      <?php else: ?>
        <input type="hidden" name="action" value="make_public">
        <button type="submit" class="btn btn-primary" onclick="return confirm('Semua data produk di gudang ini akan bisa dilihat publik sebagai katalog online. Lanjutkan?');">Jadikan Katalog Publik</button>
      <?php endif; ?>
      <a class="btn btn-ghost" href="/skincare-manager/s3/index.php?bucket=<?= urlencode($bucket) ?>">Kembali ke Gudang</a>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/layout_footer.php'; ?>
