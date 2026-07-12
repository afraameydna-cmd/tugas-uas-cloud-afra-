<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$name = $_POST['name'] ?? '';

try {
    $s3 = getS3Client();
    $s3->deleteBucket(['Bucket' => $name]);
    flash('success', "Gudang \"$name\" berhasil dihapus.");
} catch (AwsException $e) {
    $msg = $e->getAwsErrorMessage() ?? $e->getMessage();
    if ($e->getAwsErrorCode() === 'BucketNotEmpty') {
        $msg = 'Gudang tidak kosong. Hapus semua produk/riwayat di dalamnya terlebih dahulu.';
    }
    flash('error', 'Gagal menghapus gudang: ' . $msg);
}

header('Location: /skincare-manager/s3/index.php');
exit;
