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
    $stokTersedia = (int) $product['stok'];
    if ($jumlah > $stokTersedia) {
        throw new RuntimeException("Stok tidak cukup. Sisa stok: $stokTersedia.");
    }

    $product['stok']    = $stokTersedia - $jumlah;
    $product['terjual'] = (int) $product['terjual'] + $jumlah;
    writeProduct($s3, $bucket, $key, $product);

    appendSalesLog($s3, $bucket, [
        'produk'  => $product['nama'],
        'jumlah'  => $jumlah,
        'harga'   => (float) $product['harga'],
        'total'   => (float) $product['harga'] * $jumlah,
        'waktu'   => date('Y-m-d H:i:s'),
    ]);

    flash('success', "Penjualan dicatat: $jumlah x {$product['nama']} (" . formatRupiah($product['harga'] * $jumlah) . ").");
} catch (AwsException $e) {
    flash('error', 'Gagal mencatat penjualan: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
} catch (\Throwable $e) {
    flash('error', 'Gagal mencatat penjualan: ' . $e->getMessage());
}

header('Location: /skincare-manager/s3/index.php?bucket=' . urlencode($bucket));
exit;
