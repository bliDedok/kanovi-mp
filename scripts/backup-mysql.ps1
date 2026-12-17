param(
    [string]$Database = "kanovi_pos_test",
    [string]$Username = "root",
    [string]$HostName = "127.0.0.1",
    [int]$Port = 3306,
    [string]$OutputDir = "storage\backups"
)

# Catatan: Jangan simpan password di skrip ini. Gunakan variabel lingkungan MYSQL_PWD jika perlu.
New-Item -ItemType Directory -Force -Path $OutputDir | Out-Null
$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$outFile = Join-Path $OutputDir "${Database}_${timestamp}.sql"

Write-Host "Membuat cadangan MySQL dari database '$Database' ke '$outFile'..."
mysqldump --host=$HostName --port=$Port --user=$Username --single-transaction --routines --triggers $Database | Out-File -FilePath $outFile -Encoding utf8

if ($LASTEXITCODE -eq 0) {
    Write-Host "Berhasil! Berkas cadangan tersimpan di: $outFile (dikecualikan oleh .gitignore)."
} else {
    Write-Error "Gagal membuat cadangan MySQL. Pastikan layanan MySQL berjalan dan mysqldump tersedia di PATH."
    exit 1
}
