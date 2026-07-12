<?php
// LocalStack mode: tidak ada session AWS credentials untuk di-logout.
// Disisakan sebagai redirect saja supaya link lama tidak 404.
header('Location: /skincare-manager/dashboard.php');
exit;
