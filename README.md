# Inscribe Kit

Unisat inscription framework for PHP. Users selects a file, enter their Bitcoin address, get a QR code to pay, and receive an on-chain inscription.

## Files

| File | Purpose |
|------|---------|
| `index.php` | Public inscription form (upload file, get QR) |
| `admin.php` | Private order tracker (password-gated, paginated) |
| `order-detail.php` | Fetches inscription ID / txid for an order |
| `estimate.php` | Pre-submit fee estimate (AJAX) |
| `status.php` | Post-payment status check (AJAX) |
| `env.php` | Loads `.env` file into environment (for non-Railway deployments) |
| `.env.example` | Template for your environment variables |
| `.gitignore` | Excludes `.env` from version control |

## Setup

### 1. Get a Unisat API Key

1. Go to [https://unisat.io](https://unisat.io) and create a free account
2. Navigate to **Open API** → **API Keys**
3. Create a new key — copy it, you'll need it as `UNISAT_API_KEY`

### 2. Set Your Fee

Edit the top of **`index.php`**:

```php
$DEV_FEE = 1000;          // your cut in sats (1000 ≈ $0.50 at $50k/BTC)
$OUTPUT_VALUE = 333;      // dust output to the inscription UTXO   
