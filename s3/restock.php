<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';
require_once __DIR__ . '/../includes/produk.php';

use Aws\Exception\AwsException;

$bucket = $_POST['bucket'] ?? '';
$key    = $_POST['key'] ?? '';
$jumlah = max(1, (int) ($_POST['jumlah'] ?? 0));

try {
    $s3 = getS3Client();
    $product = readProduct($s3, $bucket, $key);
    if ($product === null) {
        throw new RuntimeException('Produk tidak ditemukan.');
    }
    $product['stok'] = (int) $product['stok'] + $jumlah;
    writeProduct($s3, $bucket, $key, $product);
    flash('success', "Stok \"{$product['nama']}\" bertambah $jumlah, sekarang {$product['stok']}.");
} catch (AwsException $e) {
    flash('error', 'Gagal menambah stok: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
} catch (\Throwable $e) {
    flash('error', 'Gagal menambah stok: ' . $e->getMessage());
}

header('Location: /skincare-manager/s3/index.php?bucket=' . urlencode($bucket));
exit;
