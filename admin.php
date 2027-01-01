<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$ADMIN_PASS = getenv('ADMIN_PASS');
if (!$ADMIN_PASS) die('ADMIN_PASS not set');

session_start();
if (isset($_POST['admin_pass'])) {
    if ($_POST['admin_pass'] === $ADMIN_PASS) {
        $_SESSION['admin'] = true;
    } else {
        die('Wrong password.');
    }
}
if (!isset($_SESSION['admin'])) {
    ?>
    <!doctype html><html><body style="background:#121212;color:#00ff99;font-family:monospace">
    <h2>Admin</h2>
    <form method="post">
        <input type="password" name="admin_pass" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
    </body></html>
    <?php
    exit;
}

$API_KEY = getenv('UNISAT_API_KEY');

function unisat_get($path) {
    global $API_KEY;
    $ch = curl_init('https://open-api.unisat.io' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $API_KEY],
    ]);
    $json = curl_exec($ch);
    curl_close($ch);
    return json_decode($json, true);
}

$summaryData = unisat_get('/v2/inscribe/order/summary');
$summary = $summaryData['data']['orderCount'] ?? [];

$page = max(0, (int)($_GET['page'] ?? 0));
$size = 50;
$cursor = $page * $size;

$listData = unisat_get("/v2/inscribe/order/list?cursor={$cursor}&size={$size}&sort=desc&withFiles=true");
$orders = $listData['data']['list'] ?? [];
$total = $listData['data']['total'] ?? 0;
$totalPages = max(1, (int)ceil($total / $size));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin — Orders</title>
<style>
body { background:#121212; color:#00ff99; font-family:'Courier New',monospace; padding:1rem; max-width:1200px; margin:auto; }
h1 { font-size:1.5rem; text-align:center; }
table { width:100%; border-collapse:collapse; margin-top:1rem; }
th, td { border:1px solid #00cc77; padding:.5rem; text-align:left; font-size:.8rem; word-break:break-all; }
th { background:#003322; }
.badge { padding:2px 6px; border-radius:4px; font-size:.7rem; }
.badge-minted { background:#004400; color:#00ff99; }
.badge-pending { background:#333300; color:#ffcc00; }
.badge-inscribing { background:#002244; color:#66ccff; }
.badge-closed { background:#330033; color:#cc66cc; }
.badge-refunded { background:#440000; color:#ff6666; }
.summary { display:flex; gap:1rem; flex-wrap:wrap; margin:1rem 0; }
.summary div { background:#001a0a; border:1px solid #00cc77; border-radius:8px; padding:.5rem 1rem; }
.view-btn { background:#003322; color:#00ff99; border:1px solid #00cc77; border-radius:4px; padding:2px 8px; cursor:pointer; font-size:.7rem; font-family:monospace; }
.view-btn:hover { background:#005544; }
.detail-box { background:#001a0a; border:1px solid #00cc77; border-radius:6px; padding:.5rem; margin-top:.3rem; font-size:.75rem; }
.detail-box a { color:#33ffaa; }
.pagination { margin-top:1rem; text-align:center; }
.pagination a, .pagination span { display:inline-block; padding:.4rem .8rem; margin:0 .2rem; border:1px solid #00cc77; border-radius:4px; text-decoration:none; color:#00ff99; font-size:.8rem; }
.pagination a:hover { background:#003322; }
.pagination .current { background:#003322; font-weight:bold; }
.pagination .disabled { opacity:.4; pointer-events:none; }
</style>
</head>
<body>
<h1>⚡ Inscribe Orders</h1>

<div class="summary">
    <div>Total: <strong><?= $summary['total'] ?? 0 ?></strong></div>
    <div>Pending: <strong><?= $summary['pendingCount'] ?? 0 ?></strong></div>
    <div>Inscribing: <strong><?= $summary['inscribingCount'] ?? 0 ?></strong></div>
    <div>Minted: <strong><?= $summary['mintedCount'] ?? 0 ?></strong></div>
    <div>Refunded: <strong><?= $summary['refundedCount'] ?? 0 ?></strong></div>
</div>

<table>
<thead>
<tr>
    <th>Order ID</th>
    <th>Status</th>
    <th>Receive Address</th>
    <th>File</th>
    <th>Amount (sats)</th>
    <th>Dev Fee</th>
    <th>Created</th>
    <th>Details</th>
</tr>
</thead>
<tbody>
<?php foreach ($orders as $order): ?>
<?php
    $status = $order['status'] ?? 'unknown';
    $badgeClass = 'badge-' . match($status) {
        'minted'     => 'minted',
        'pending'    => 'pending',
        'inscribing' => 'inscribing',
        'closed'     => 'closed',
        'refunded'   => 'refunded',
        default      => 'closed',
    };
    $file = $order['files'][0] ?? [];
    $createTime = isset($order['createTime']) ? date('Y-m-d H:i', (int)($order['createTime']/1000)) : '—';
    $oid = $order['orderId'] ?? '';
?>
<tr>
    <td><?= htmlspecialchars($oid) ?></td>
    <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span></td>
    <td><?= htmlspecialchars($order['receiveAddress'] ?? '') ?></td>
    <td><?= htmlspecialchars($file['filename'] ?? '') ?></td>
    <td><?= $order['amount'] ?? '' ?></td>
    <td><?= $order['devFee'] ?? '' ?></td>
    <td><?= $createTime ?></td>
    <td>
        <button class="view-btn" onclick="showDetail('<?= htmlspecialchars($oid) ?>', this)">View</button>
        <div class="detail-box" id="detail-<?= htmlspecialchars($oid) ?>"></div>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<div class="pagination">
    <?php if ($page > 0): ?>
    <a href="?page=<?= $page - 1 ?>">← Prev</a>
    <?php else: ?>
    <span class="disabled">← Prev</span>
    <?php endif; ?>

    <span class="current">Page <?= $page + 1 ?> / <?= $totalPages ?></span>

    <?php if ($page < $totalPages - 1): ?>
    <a href="?page=<?= $page + 1 ?>">Next →</a>
    <?php else: ?>
    <span class="disabled">Next →</span>
    <?php endif; ?>
</div>

<script>
async function showDetail(orderId, btn) {
    const box = document.getElementById('detail-' + orderId);
    if (box.dataset.loaded) return;
    box.textContent = 'Loading...';
    const r = await fetch('order-detail.php?orderId=' + encodeURIComponent(orderId));
    const data = await r.json();
    const d = data?.data;
    if (!d) { box.textContent = 'Not found'; return; }
    let html = '';
    const file = d.files?.[0];
    if (file?.inscriptionId) {
        html += `<p>Inscription: <a href="https://unisat.io/inscription/${file.inscriptionId}" target="_blank">${file.inscriptionId}</a></p>`;
    }
    if (d.txid) {
        html += `<p>Tx: <a href="https://uniscan.network/tx/${d.txid}" target="_blank">${d.txid}</a></p>`;
    }
    if (!html) html = '<p>No inscription/tx yet (status: ' + d.status + ')</p>';
    box.innerHTML = html;
    box.dataset.loaded = '1';
}
</script>

<p style="margin-top:1rem"><a href="index.php">← Back to Inscribe</a></p>
</body>
</html>   
