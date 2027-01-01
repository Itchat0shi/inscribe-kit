# Inscribe Kit

Unisat inscription framework for PHP. Users drop a file, enter their Bitcoin address, get a QR code to pay, and receive an on-chain inscription.

## Setup

1. Create a Railway service (PHP)
2. Set environment variables:
   - `UNISAT_API_KEY` — your Unisat API key
   - `DEV_BTC_ADDRESS` — your Bitcoin address (receives your fee)
   - `ADMIN_PASS` — password for the admin panel
3. Push to GitHub, Railway auto-deploys

## Configure Your Fee

Edit the top of `index.php`:

```php
$DEV_FEE = SET_FEE_AMOUNT;      // your cut in sats (e.g. 1000 ≈ $0.50 at $50k/BTC)
$OUTPUT_VALUE = 333;            // dust output to the inscription UTXO   
