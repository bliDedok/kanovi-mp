param(
    [Parameter(Mandatory = $true)]
    [string]$BackupFile,
    [string]$SourceDatabase = "kanovi_pos_test",
    [string]$TargetDatabase = "kanovi_pos_restore_test",
    [string]$Username = "root",
    [string]$HostName = "127.0.0.1",
    [int]$Port = 3306
)

if (-not (Test-Path $BackupFile)) {
    Write-Error "Berkas cadangan tidak ditemukan: $BackupFile"
    exit 1
}

if ($TargetDatabase -eq $SourceDatabase) {
    Write-Error "Pemulihan ditolak: TargetDatabase ($TargetDatabase) tidak boleh sama dengan SourceDatabase ($SourceDatabase)."
    exit 1
}

Write-Host "Menyiapkan basis data tujuan terpisah '$TargetDatabase'..."
mysql --host=$HostName --port=$Port --user=$Username -e "CREATE DATABASE IF NOT EXISTS $TargetDatabase CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if ($LASTEXITCODE -ne 0) { exit 1 }

Write-Host "Memulihkan '$BackupFile' ke '$TargetDatabase'..."
Get-Content -Raw -Path $BackupFile | mysql --host=$HostName --port=$Port --user=$Username $TargetDatabase
if ($LASTEXITCODE -eq 0) {
    Write-Host "Pemulihan selesai ke '$TargetDatabase'. Lanjutkan verifikasi jumlah baris dan saldo bahan (M02)."
} else {
    Write-Error "Gagal memulihkan basis data."
    exit 1
}
