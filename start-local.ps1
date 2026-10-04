$ErrorActionPreference = 'Stop'
$projectRoot = $PSScriptRoot
$xamppRoot = 'E:\XAMPP 8.2.12'
$mysqlExecutable = Join-Path $xamppRoot 'mysql\bin\mysqld.exe'
$phpExecutable = Join-Path $xamppRoot 'php\php.exe'
$logDir = Join-Path $projectRoot 'storage\logs'
$started = @{}
function Test-LocalPort([int]$Port) {
    $client = [System.Net.Sockets.TcpClient]::new()
    try { $client.Connect('127.0.0.1', $Port); return $true }
    catch { return $false }
    finally { $client.Dispose() }
}
if (-not (Test-LocalPort 3307)) {
    $configPath = Join-Path $projectRoot 'storage\mysql\my.ini'
    if (-not (Test-Path -LiteralPath $configPath)) { throw 'Instance database lokal belum dibuat. Ikuti README untuk konfigurasi MySQL Anda.' }
    $tempDir = Join-Path $projectRoot 'storage\framework'
    $mysqlProcess = Start-Process -FilePath $mysqlExecutable -ArgumentList ('--defaults-file="' + $configPath + '"'), ('--tmpdir="' + $tempDir + '"'), '--bind-address=127.0.0.1', '--console' -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $logDir 'local-mysql.log') -RedirectStandardError (Join-Path $logDir 'local-mysql-error.log')
    $started.database = $mysqlProcess.Id
    for ($attempt=0; $attempt -lt 20; $attempt++) { if (Test-LocalPort 3307) { break }; Start-Sleep -Milliseconds 300 }
    if (-not (Test-LocalPort 3307)) { throw 'Database gagal menyala. Periksa storage/logs/local-mysql-error.log.' }
}
if (-not (Test-LocalPort 8000)) {
    $publicDir = Join-Path $projectRoot 'public'
    $webProcess = Start-Process -FilePath $phpExecutable -ArgumentList '-d', 'upload_max_filesize=5M', '-d', 'post_max_size=64M', '-d', 'max_file_uploads=12', '-S', '127.0.0.1:8000', '-t', '.', '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php' -WorkingDirectory $publicDir -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $logDir 'local-web.log') -RedirectStandardError (Join-Path $logDir 'local-web-error.log')
    $started.website = $webProcess.Id
}
if ($started.Count -gt 0) { $started | ConvertTo-Json | Set-Content -LiteralPath (Join-Path $logDir 'local-processes.json') }
Write-Host 'GadingPro Surabaya: http://127.0.0.1:8000'
