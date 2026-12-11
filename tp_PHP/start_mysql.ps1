$ErrorActionPreference = 'Stop'

$server = 'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqld.exe'
$baseDirectory = 'C:\Program Files\MySQL\MySQL Server 8.4'
$dataDirectory = Join-Path $env:LOCALAPPDATA 'tp_PHP\mysql-data'
$stateDirectory = Join-Path $env:LOCALAPPDATA 'tp_PHP'
$pidFile = Join-Path $stateDirectory 'mysqld.pid'
$stdoutLog = Join-Path $stateDirectory 'mysqld.stdout.log'
$stderrLog = Join-Path $stateDirectory 'mysqld.stderr.log'
$port = 3307

if (-not (Test-Path -LiteralPath $server)) {
    throw "MySQL Server est introuvable : $server"
}

New-Item -ItemType Directory -Force -Path $stateDirectory | Out-Null
if (Test-Path -LiteralPath $pidFile) {
    $existingId = 0
    if ([int]::TryParse((Get-Content -LiteralPath $pidFile -Raw), [ref] $existingId)) {
        $existingProcess = Get-Process -Id $existingId -ErrorAction SilentlyContinue
        if ($null -ne $existingProcess -and $existingProcess.Path -eq $server) {
            Write-Output "MySQL fonctionne déjà (PID $existingId, port $port)."
            exit 0
        }
    }
    Remove-Item -LiteralPath $pidFile -Force
}

$portInUse = Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue
if ($null -ne $portInUse) {
    throw "Le port $port est déjà utilisé par un autre processus."
}

if (-not (Test-Path -LiteralPath $dataDirectory)) {
    New-Item -ItemType Directory -Force -Path $dataDirectory | Out-Null
}
$systemTables = Join-Path $dataDirectory 'mysql'
if (-not (Test-Path -LiteralPath $systemTables)) {
    $contents = Get-ChildItem -LiteralPath $dataDirectory -Force
    if ($contents.Count -gt 0) {
        throw 'Le dossier MySQL existe mais ne semble pas initialisé; aucune donnée n’a été modifiée.'
    }
    & $server --no-defaults --initialize-insecure "--basedir=$baseDirectory" "--datadir=$dataDirectory"
    if ($LASTEXITCODE -ne 0) {
        throw 'L’initialisation MySQL a échoué. Consultez la sortie ci-dessus.'
    }
}

$arguments = @(
    '--no-defaults',
    "--basedir=`"$baseDirectory`"",
    "--datadir=`"$dataDirectory`"",
    "--port=$port",
    '--bind-address=127.0.0.1',
    '--mysqlx=0',
    '--console'
)
$process = Start-Process -FilePath $server -ArgumentList $arguments -PassThru `
    -RedirectStandardOutput $stdoutLog -RedirectStandardError $stderrLog
Set-Content -LiteralPath $pidFile -Value $process.Id -NoNewline

$ready = $false
for ($attempt = 0; $attempt -lt 30; $attempt++) {
    Start-Sleep -Milliseconds 500
    if ($process.HasExited) {
        Remove-Item -LiteralPath $pidFile -Force -ErrorAction SilentlyContinue
        throw "MySQL s’est arrêté au démarrage. Consultez $stderrLog"
    }
    $listener = Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue
    if ($null -ne $listener) {
        $ready = $true
        break
    }
}

if (-not $ready) {
    throw "MySQL n’a pas ouvert le port $port. Consultez $stderrLog"
}

Write-Output "MySQL est prêt sur 127.0.0.1:$port (PID $($process.Id))."
