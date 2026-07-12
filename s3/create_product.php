<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';
require_once __DIR__ . '/../includes/produk.php';

use Aws\Exception\AwsException;

$bucket    = $_POST['bucket'] ?? '';
$nama      = trim($_POST['nama'] ?? '');
$kategori  = trim($_POST['kategori'] ?? '');
$harga     = (float) ($_POST['harga'] ?? 0);
$stok      = (int) ($_POST['stok'] ?? 0);
$deskripsi = trim($_POST['deskripsi'] ?? '');

if ($bucket === '' || $nama === '') {
    flash('error', 'Nama produk wajib diisi.');
    header('Location: /skincare-manager/s3/index.php?bucket=' . urlencode($bucket));
    exit;
}

$key = slugify($nama) . '.json';

$product = [
    'nama'      => $nama,
    'kategori'  => $kategori,
    'harga'     => $harga,
    'stok'      => $stok,
    'terjual'   => 0,
    'deskripsi' => $deskripsi,
];

try {
    $s3 = getS3Client();
    writeProduct($s3, $bucket, $key, $product);
    flash('success', "Produk \"$nama\" berhasil ditambahkan ke gudang.");
} catch (AwsException $e) {
    flash('error', 'Gagal menambah produk: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
}

header('Location: /skincare-manager/s3/index.php?bucket=' . urlencode($bucket));
exit;
