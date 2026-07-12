<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$bucket = $_POST['bucket'] ?? '';
$key    = $_POST['key'] ?? '';
$prefix = $_POST['prefix'] ?? '';

try {
    $s3 = getS3Client();
    $s3->deleteObject(['Bucket' => $bucket, 'Key' => $key]);
    flash('success', 'Produk berhasil dihapus dari gudang.');
} catch (AwsException $e) {
    flash('error', 'Gagal menghapus produk: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
}

header('Location: /skincare-manager/s3/index.php?bucket=' . urlencode($bucket));
exit;
