$ErrorActionPreference = 'Stop'

$server = 'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqld.exe'
$mysqlAdmin = 'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqladmin.exe'
$stateDirectory = Join-Path $env:LOCALAPPDATA 'tp_PHP'
$pidFile = Join-Path $stateDirectory 'mysqld.pid'
$rootPasswordFile = Join-Path $stateDirectory 'mysql-root.password'

if (-not (Test-Path -LiteralPath $pidFile)) {
    Write-Output 'Aucun PID MySQL local n’est enregistré.'
    exit 0
}

$serverId = 0
if (-not [int]::TryParse((Get-Content -LiteralPath $pidFile -Raw), [ref] $serverId)) {
    throw 'Le fichier PID MySQL est invalide.'
}

$process = Get-Process -Id $serverId -ErrorAction SilentlyContinue
if ($null -eq $process) {
    Remove-Item -LiteralPath $pidFile -Force
    Write-Output 'Le serveur MySQL était déjà arrêté.'
    exit 0
}
if ($process.Path -ne $server) {
    throw 'Le PID enregistré ne correspond pas au serveur MySQL; arrêt annulé.'
}

$rootPassword = Get-Content -LiteralPath $rootPasswordFile -Raw
$env:MYSQL_PWD = $rootPassword
try {
    & $mysqlAdmin --no-defaults --protocol=TCP --host=127.0.0.1 --port=3307 --user=root shutdown
    if ($LASTEXITCODE -ne 0) {
        throw 'La demande d’arrêt MySQL a échoué.'
    }
} finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}
Wait-Process -Id $serverId -Timeout 15 -ErrorAction SilentlyContinue
Remove-Item -LiteralPath $pidFile -Force -ErrorAction SilentlyContinue
Write-Output 'MySQL est arrêté.'
