$ErrorActionPreference = 'Stop'
$projectRoot = $PSScriptRoot
$xamppRoot = 'E:\XAMPP 8.2.12'
$phpExecutable = Join-Path $xamppRoot 'php\php.exe'
$logDir = Join-Path $projectRoot 'storage\logs'
$started = @{}

function Test-LocalPort([int]$Port) {
    $client = [System.Net.Sockets.TcpClient]::new()

    try {
        $client.Connect('127.0.0.1', $Port)
        return $true
    }
    catch {
        return $false
    }
    finally {
        $client.Dispose()
    }
}

if (-not (Test-LocalPort 3306)) {
    throw 'Aktifkan MySQL pada XAMPP Control Panel terlebih dahulu (port 3306).'
}

if (-not (Test-LocalPort 8000)) {
    $publicDir = Join-Path $projectRoot 'public'
    $webOptions = @{
        FilePath = $phpExecutable
        ArgumentList = @(
            '-d', 'upload_max_filesize=5M',
            '-d', 'post_max_size=64M',
            '-d', 'max_file_uploads=12',
            '-S', '127.0.0.1:8000',
            '-t', '.',
            '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'
        )
        WorkingDirectory = $publicDir
        WindowStyle = 'Hidden'
        PassThru = $true
        RedirectStandardOutput = Join-Path $logDir 'local-web.log'
        RedirectStandardError = Join-Path $logDir 'local-web-error.log'
    }

    $webProcess = Start-Process @webOptions
    $started.website = $webProcess.Id
}

if ($started.Count -gt 0) {
    $processFile = Join-Path $logDir 'local-processes.json'
    $started | ConvertTo-Json | Set-Content -LiteralPath $processFile
}

Write-Host 'GadingPro Surabaya: http://127.0.0.1:8000'
