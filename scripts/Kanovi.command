#!/bin/bash
set -euo pipefail
export PATH="/opt/homebrew/bin:/usr/local/bin:$PATH"
cd "$(dirname "$0")/.."
if ! command -v php >/dev/null; then
    echo "PHP belum ditemukan. Baca docs/operasi-lokal.md."
    exit 1
fi
if [[ ! -f vendor/autoload.php || ! -f .env ]]; then
    echo "Siapkan dependensi dan .env seperti di docs/operasi-lokal.md."
    exit 1
fi
php artisan kanovi:cek
if [[ "${1:-}" == "--check" ]]; then exit 0; fi
echo "Buka http://127.0.0.1:8000 di peramban Mac. Tekan Control+C untuk berhenti."
exec php artisan serve --host=127.0.0.1 --port=8000 --tries=1
