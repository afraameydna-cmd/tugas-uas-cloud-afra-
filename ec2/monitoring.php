<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$pageTitle = 'Traffic Cabang';
$activeNav = 'ec2';

$id = $_GET['id'] ?? '';
$error = '';
$datapoints = [];

try {
    $cw = getCloudWatchClient();
    $result = $cw->getMetricStatistics([
        'Namespace'  => 'AWS/EC2',
        'MetricName' => 'CPUUtilization',
        'Dimensions' => [['Name' => 'InstanceId', 'Value' => $id]],
        'StartTime'  => (new DateTime('-3 hours'))->format(DateTime::ATOM),
        'EndTime'    => (new DateTime())->format(DateTime::ATOM),
        'Period'     => 300,
        'Statistics' => ['Average'],
    ]);
    $datapoints = $result['Datapoints'];
    usort($datapoints, fn($a, $b) => $a['Timestamp'] <=> $b['Timestamp']);
} catch (AwsException $e) {
    $error = $e->getAwsErrorMessage() ?? $e->getMessage();
}

include __DIR__ . '/../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Cabang · <?= htmlspecialchars($id) ?></div>
    <h1>Traffic Pengunjung</h1>
    <div class="subtitle">Rata-rata beban aktivitas cabang, 3 jam terakhir (interval 5 menit) via CloudWatch.</div>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="panel">
  <div class="panel-header"><h2>Beban Aktivitas Cabang (%)</h2></div>
  <div class="panel-body pad">
    <?php if (empty($datapoints)): ?>
      <div class="empty-state">Belum ada data metrik. CloudWatch butuh beberapa menit setelah instance aktif untuk mulai mengumpulkan data.</div>
    <?php else: ?>
      <div class="metric-bars">
        <?php foreach ($datapoints as $dp):
          $pct = round($dp['Average'], 1);
        ?>
          <div class="bar" style="height: <?= max($pct, 2) ?>%;" title="<?= $dp['Timestamp']->format('H:i') ?> — <?= $pct ?>%"></div>
        <?php endforeach; ?>
      </div>
      <div class="metric-axis">
        <span><?= $datapoints[0]['Timestamp']->format('H:i') ?></span>
        <span><?= end($datapoints)['Timestamp']->format('H:i') ?></span>
      </div>
    <?php endif; ?>
  </div>
</div>

<a class="btn btn-ghost" href="/skincare-manager/ec2/index.php">Kembali ke Daftar Cabang</a>

<?php include __DIR__ . '/../includes/layout_footer.php'; ?>
