<?php
$API_KEY     = getenv('UNISAT_API_KEY');         
$DEV_ADDRESS = getenv('DEV_BTC_ADDRESS');        
$DEV_FEE     = 1000;                            

$ART_DIR     = __DIR__ . '/ready';               
$PENDING_DIR = __DIR__ . '/pending';             
$FEE_RATE    = 3;                                
$OUTPUT_VALUE= 546;                              

if (!is_dir($PENDING_DIR)) {
    mkdir($PENDING_DIR, 0775, true);
}

if (!$API_KEY) {
    die('Error: UNISAT_API_KEY environment variable not set.');
}
if (!$DEV_ADDRESS) {
    die('Error: DEV_BTC_ADDRESS environment variable not set.');
}

function list_art_files($dir) {
    if (!is_dir($dir)) return [];
    $all = scandir($dir);
    $files = [];
    foreach ($all as $f) {
        if ($f == '.' || $f == '..') continue;
        if ($f[0] === '.') continue;
        $p = $dir . '/' . $f;
        if (is_file($p)) $files[] = $f;
    }
    sort($files);
    return $files;
}

function file_mime($path) {
    if (!function_exists('finfo_open')) return 'application/octet-stream';
    $f = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($f, $path);
    finfo_close($f);
    return $mime ?: 'application/octet-stream';
}

$result = null;
$error  = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiveAddress = trim($_POST['receiveAddress'] ?? '');
    $selectedFile   = basename($_POST['file'] ?? '');

    $addrRegex = '/^(bc1[a-z0-9]{25,89}|[13][a-km-zA-HJ-NP-Z1-9]{25,34})$/';
    if (empty($receiveAddress) || !preg_match($addrRegex, $receiveAddress)) {
        $error = 'Invalid Bitcoin address.';
    } elseif ($selectedFile == '') {
        $error = 'Please choose a file.';
    } else {
        $filePath = $ART_DIR . '/' . $selectedFile;
        if (!is_file($filePath)) {
            $error = 'Selected file not found on server.';
        } elseif (filesize($filePath) > 5 * 1024 * 1024) {
            $error = 'File too large to inscribe (max 5 MB).';
            } else {
            // Move file to pending FIRST (prevents double-order)
            $from = $ART_DIR . '/' . $selectedFile;
            $to   = $PENDING_DIR . '/' . $selectedFile;
            if (!rename($from, $to)) {
                $error = 'Could not reserve file. Try again.';
            } else {
                $mime    = file_mime($to);
                $data    = base64_encode(file_get_contents($to));
                $dataURL = "data:{$mime};base64,{$data}";
                $payload = [
                    'receiveAddress' => $receiveAddress,
                    'feeRate'        => $FEE_RATE,
                    'outputValue'    => $OUTPUT_VALUE,
                    'files'          => [[
                        'filename' => $selectedFile,
                        'dataURL'  => $dataURL
                    ]],
                    'devAddress'     => $DEV_ADDRESS,
                    'devFee'         => (int)$DEV_FEE
                ];

                $ch = curl_init('https://open-api.unisat.io/v5/inscribe/order/create');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_TIMEOUT        => 30,
                    CURLOPT_HTTPHEADER     => [
                        'Content-Type: application/json',
                        'Accept: application/json',
                        'Authorization: Bearer ' . $API_KEY
                    ],
                    CURLOPT_POSTFIELDS     => json_encode($payload)
                ]);
                $resp = curl_exec($ch);
                $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlErr = curl_error($ch);
                curl_close($ch);
                if ($resp === false) {
                    rename($to, $from); // move back
                    $error = 'cURL error: ' . $curlErr;
                } else {
                    $json = json_decode($resp, true);
                    if ($http >= 200 && $http < 300 && is_array($json) && ($json['code'] ?? -1) === 0) {
                        $result = $json;
                    } else {
                        rename($to, $from); // move back
                        $error = "HTTP $http response:\n" . $resp;
                    }
                }
            }
        }   
    }
}

$files = list_art_files($ART_DIR);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Inscribe</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Baloo+2:wght@400;600;800&display=swap" rel="stylesheet" /> 

<style>
:root {
  --bg-color: #fff5f0;
  --text-color: #1a1a1a;
  --pink: #f4a0c0;
  --pink-light: #fce4ef;
  --blue: #b8d4f0;
  --yellow: #fff3b0;
  --black: #1a1a1a;
  --card-bg: #ffffff;
  --border: #1a1a1a;
  --button-pink: #f4a0c0;
  --button-pink-hover: #e87aa8;
  --muted: #666;
}
html, body {
  background-color: var(--bg-color) !important;
  color: var(--text-color) !important;
  font-family: 'Baloo 2', cursive, sans-serif !important;
  min-height: 100vh;
}
body {
  margin: 0;
  padding: 1rem;
  max-width: 720px;
  margin-left: auto;
  margin-right: auto;
  display: block;
}
h1 {
  text-align: center;
  font-family: 'Archivo Black', sans-serif;
  font-size: 2.8rem;
  margin-top: 1.5rem;
  margin-bottom: 1rem;
  color: var(--black);
  letter-spacing: -1px;
  position: relative;
  display: inline-block;
  left: 50%;
  transform: translateX(-50%);
  background: var(--pink);
  padding: 0.4rem 1.2rem;
  border: 3px solid var(--black);
  border-radius: 8px;
  box-shadow: 4px 4px 0px var(--black);
}
h2, h3, h4, h5, h6, label, .form-label {
  color: var(--text-color) !important;
  font-family: 'Baloo 2', cursive, sans-serif !important;
  font-weight: 800;
  font-size: 1.05rem;
}
.card {
  background: var(--card-bg) !important;
  border: 3px solid var(--black) !important;
  border-radius: 8px !important;
  box-shadow: 4px 4px 0px var(--black);
  color: var(--text-color) !important;
  padding: 1.2rem;
  margin-bottom: 1rem;
  border-top: 6px solid var(--pink);
}
.card.border-success {
  border-color: var(--black) !important;
  border-top-color: var(--blue) !important;
  box-shadow: 4px 4px 0px var(--blue);
}
.card.border-danger {
  border-color: var(--black) !important;
  border-top-color: var(--pink) !important;
  box-shadow: 4px 4px 0px var(--button-pink);
}
.row {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
}
label, .form-label {
  margin: .5rem 0 .25rem;
  display: block;
}
input, select, textarea {
  font-size: 1rem;
  padding: .7rem;
  border: 3px solid var(--black);
  border-radius: 6px;
  width: 100%;
  background: var(--pink-light) !important;
  color: var(--text-color) !important;
  font-family: 'Baloo 2', cursive, sans-serif;
}
input:focus, select:focus {
  outline: none;
  background: #fff !important;
  border-color: var(--button-pink);
}
select {
  cursor: pointer;
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%231a1a1a' stroke-width='2' fill='none'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 1rem center;
  padding-right: 2.5rem;
}
button, input[type=submit] {
  background: var(--button-pink) !important;
  color: var(--black) !important;
  cursor: pointer;
  border: 3px solid var(--black);
  border-radius: 8px;
  font-family: 'Baloo 2', cursive, sans-serif;
  font-weight: 800;
  font-size: 1.1rem;
  padding: .8rem 1.5rem;
  margin-top: 1rem;
  transition: transform 0.1s, box-shadow 0.1s;
  box-shadow: 3px 3px 0px var(--black);
}
button:hover:not(:disabled), input[type=submit]:hover:not(:disabled) {
  background: var(--button-pink-hover) !important;
  transform: translate(1px, 1px);
  box-shadow: 2px 2px 0px var(--black);
}
button:disabled, input[type=submit]:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
a, a:visited {
  color: var(--black);
  text-decoration: none;
  font-weight: 700;
  border-bottom: 2px solid var(--pink);
}
a:hover {
  border-bottom-color: var(--button-pink-hover);
}
pre {
  white-space: pre-wrap;
  background: var(--pink-light) !important;
  border: 2px solid var(--black) !important;
  padding: 1rem;
  border-radius: 6px;
  color: var(--text-color) !important;
  font-size: .8rem;
  font-family: monospace;
}
.muted, .text-muted {
  color: var(--muted) !important;
  font-size: .9rem;
}
code {
  background: var(--pink-light);
  padding: .1rem .4rem;
  border-radius: 3px;
  font-size: .85em;
}
.text-danger { color: #c0392b !important; }
.text-success { color: #27ae60 !important; }
@media (max-width: 600px) {
  body { padding: 1rem; }
  h1 { font-size: 1.6rem; }
  .card { padding: 1rem; }
}   
</style>

</head>
<body>
<h1>Itchit Inscribe</h1>
<div class="card mb-3 p-3">
  <p class="muted">
    1) Pick a file from the server <code>ready/</code> folder.<br>
    2) Enter the Bitcoin address to receive the inscription (Taproot <code>bc1p...</code> recommended).<br>
    3) Submit to create an order. You'll get a <strong>payAddress</strong> and total <strong>amount</strong> to send.
  </p>
</div>
<div class="card mb-3 p-3">
  <form method="post">
    <label for="file">Choose a file:</label>
    <select id="file" name="file" required>
      <option value="">-- Select a file from /ready --</option>
      <?php foreach ($files as $f): ?>
        <option value="<?php echo htmlspecialchars($f); ?>"><?php echo htmlspecialchars($f); ?></option>
      <?php endforeach; ?>
    </select>
    <label for="receiveAddress">Receive address (user):</label>
    <input id="receiveAddress" name="receiveAddress" placeholder="bc1p..." required>
    <button type="submit" class="btn btn-primary mt-3">Create Inscribe Order</button>
  </form>
</div>
<?php if ($error): ?>
  <div class="card border-danger mb-3 p-3">
    <h3 class="text-danger">Error</h3>
    <pre><?php echo htmlspecialchars($error); ?></pre>
  </div>
<?php endif; ?>
<?php if ($result): ?>
  <div class="card border-success mb-3 p-3">
    <h3 class="text-success">Order Created</h3>
    <?php
      $data = $result['data'] ?? null;
      if (is_array($data)) {
        $orderId    = $data['orderId']    ?? '';
        $payAddress = $data['payAddress'] ?? '';
        $amount     = $data['amount']     ?? '';
        echo "<p><strong>orderId:</strong> " . htmlspecialchars($orderId) . "</p>";
        echo "<p><strong>payAddress:</strong> " . htmlspecialchars($payAddress) . "</p>";
        echo "<p><strong>amount (sats):</strong> " . htmlspecialchars($amount) . "</p>";
        echo "<p class='muted'>Send exactly the <strong>amount</strong> to <strong>payAddress</strong> to start inscribing.</p>";
      }
    ?>
    <details style="margin-top:.5rem;">
      <summary>Full JSON response</summary>
      <pre><?php echo htmlspecialchars(json_encode($result, JSON_PRETTY_PRINT)); ?></pre>
    </details>
  </div>
<?php endif; ?>
<div class="card p-3">
  <h3>Notes</h3>
  <ul>
    <li>Please only select a file if you plan to pay</li>
    <li>Use a Taproot wallet for your receiving address</li>
    <li>Send your payment in a timely manner</li>
  </ul>
  <p class="muted">Please only send the payment amount in SATS no more no less</p>
</div>
</body>
</html>   
