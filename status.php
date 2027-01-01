<?php
// status.php
header('Content-Type: application/json');
$API_KEY = getenv('UNISAT_API_KEY');
$orderId = trim($_GET['orderId'] ?? '');

if (!$orderId) { echo json_encode(['error' => 'No orderId']); exit; }

$ch = curl_init('https://open-api.unisat.io/v5/inscribe/order/' . urlencode($orderId));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $API_KEY],
]);
$resp = curl_exec($ch);
curl_close($ch);
echo $resp ?: '{}';   
