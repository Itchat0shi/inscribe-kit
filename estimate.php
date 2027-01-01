<?php
// estimate.php
header('Content-Type: application/json');
$API_KEY = getenv('UNISAT_API_KEY');
$DEV_ADDRESS = getenv('DEV_BTC_ADDRESS');
$DEV_FEE = 1000;
$OUTPUT_VALUE = 546;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); die('{}'); }

$feeRate = max(1, (int)($_POST['feeRate'] ?? 1));
$file = $_FILES['file'] ?? null;

if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['error' => 'No file']); exit;
}

$mime = 'application/octet-stream';
$f = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($f, $file['tmp_name']) ?: $mime;
finfo_close($f);

$dataURL = "data:{$mime};base64," . base64_encode(file_get_contents($file['tmp_name']));

$payload = [
    'receiveAddress' => 'bc1q', // dummy, may not be required for estimate
    'feeRate'        => $feeRate,
    'outputValue'    => $OUTPUT_VALUE,
    'files'          => [[ 'filename' => basename($file['name']), 'dataURL' => $dataURL ]],
    'devAddress'     => $DEV_ADDRESS,
    'devFee'         => (int)$DEV_FEE,
];

$ch = curl_init('https://open-api.unisat.io/v5/inscribe/order/estimate-fee');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $API_KEY,
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
]);
$resp = curl_exec($ch);
curl_close($ch);
echo $resp ?: '{}';   
