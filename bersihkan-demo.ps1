$ErrorActionPreference = 'Stop'
if (!(Test-Path 'artisan') -or !(Test-Path 'app/Http/Controllers/MateriNlpController.php')) { throw 'Jalankan dari root Laravel setelah ekstrak patch.' }
$backup = Join-Path (Split-Path (Get-Location).Path -Parent) ('backup-demo-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
$files = @(
    'app/Http/Controllers/MateriDemoController.php',
    'app/Services/MateriDemo.php',
    'app/Services/BankBloomDemo.php',
    'public/assets/js/materi-demo.js',
    'tests/Feature/MateriDemoFlowTest.php',
    'tests/uji_bank_bloom_demo.php'
)
foreach ($file in $files) {
    if (Test-Path -LiteralPath $file) {
        $target = Join-Path $backup $file
        New-Item -ItemType Directory -Force -Path (Split-Path $target -Parent) | Out-Null
        Move-Item -LiteralPath $file -Destination $target
    }
}
Write-Host "Backup file demo: $backup"
