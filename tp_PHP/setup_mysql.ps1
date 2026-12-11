$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot

$dataDirectory = Join-Path $env:LOCALAPPDATA 'tp_PHP\mysql-data'
$stateDirectory = Join-Path $env:LOCALAPPDATA 'tp_PHP'
$rootPasswordFile = Join-Path $stateDirectory 'mysql-root.password'
$localConfigFile = Join-Path $PSScriptRoot 'config.local.php'
$mysqlClient = 'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe'

if (Test-Path -LiteralPath $localConfigFile) {
    throw 'La configuration locale existe déjà; aucune configuration n’a été remplacée.'
}
if (Test-Path -LiteralPath $rootPasswordFile) {
    throw 'Le fichier de mot de passe MySQL existe déjà; aucune configuration n’a été remplacée.'
}
if (Test-Path -LiteralPath (Join-Path $dataDirectory 'mysql')) {
    throw 'Le dossier de données MySQL est déjà initialisé; aucune donnée n’a été modifiée.'
}
if (-not (Test-Path -LiteralPath $mysqlClient)) {
    throw "Le client MySQL est introuvable : $mysqlClient"
}

$modules = php -c .\php.ini -m
if ($LASTEXITCODE -ne 0 -or $modules -notcontains 'pdo_mysql' -or $modules -notcontains 'fileinfo') {
    throw 'Les extensions PDO MySQL et fileinfo doivent être chargées par php.ini.'
}

& .\start_mysql.ps1
if ($LASTEXITCODE -ne 0) {
    throw 'Le serveur MySQL local n’a pas pu démarrer.'
}

function New-RandomPassword {
    $bytes = New-Object byte[] 32
    $generator = [Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $generator.GetBytes($bytes)
    } finally {
        $generator.Dispose()
    }
    return ([BitConverter]::ToString($bytes) -replace '-', '').ToLowerInvariant()
}

function Invoke-MySqlSql([string] $sql, [string] $password) {
    $startInfo = New-Object System.Diagnostics.ProcessStartInfo
    $startInfo.FileName = $mysqlClient
    $startInfo.Arguments = '--no-defaults --protocol=TCP --host=127.0.0.1 --port=3307 --user=root --batch --skip-column-names'
    $startInfo.UseShellExecute = $false
    $startInfo.CreateNoWindow = $true
    $startInfo.RedirectStandardInput = $true
    $startInfo.RedirectStandardOutput = $true
    $startInfo.RedirectStandardError = $true
    if ($password -ne '') {
        $startInfo.EnvironmentVariables['MYSQL_PWD'] = $password
    }

    $process = [System.Diagnostics.Process]::Start($startInfo)
    $process.StandardInput.Write($sql)
    $process.StandardInput.Close()
    $output = $process.StandardOutput.ReadToEnd()
    $errorOutput = $process.StandardError.ReadToEnd()
    $process.WaitForExit()
    if ($process.ExitCode -ne 0) {
        throw "MySQL a refusé la configuration (code $($process.ExitCode)). $errorOutput"
    }
}

$rootPassword = New-RandomPassword
$appPassword = New-RandomPassword
$setupSql = @"
ALTER USER 'root'@'localhost' IDENTIFIED BY '$rootPassword';
CREATE DATABASE tp_php CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'tp_php'@'127.0.0.1' IDENTIFIED BY '$appPassword';
GRANT SELECT, INSERT, UPDATE, DELETE ON tp_php.* TO 'tp_php'@'127.0.0.1';
"@
Invoke-MySqlSql $setupSql ''

$phpConfig = @"
<?php
return [
    'dsn' => 'mysql:host=127.0.0.1;port=3307;dbname=tp_php;charset=utf8mb4',
    'user' => 'tp_php',
    'password' => '$appPassword',
];
"@
$utf8 = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($localConfigFile, $phpConfig, $utf8)
[System.IO.File]::WriteAllText($rootPasswordFile, $rootPassword, $utf8)

$currentUser = [Security.Principal.WindowsIdentity]::GetCurrent().User
foreach ($secretFile in @($localConfigFile, $rootPasswordFile)) {
    $acl = Get-Acl -LiteralPath $secretFile
    $acl.SetAccessRuleProtection($true, $false)
    foreach ($rule in @($acl.Access)) {
        $acl.RemoveAccessRuleSpecific($rule)
    }
    $accessRule = New-Object System.Security.AccessControl.FileSystemAccessRule(
        $currentUser,
        [Security.AccessControl.FileSystemRights]::FullControl,
        [Security.AccessControl.AccessControlType]::Allow
    )
    $acl.SetAccessRule($accessRule)
    Set-Acl -LiteralPath $secretFile -AclObject $acl
}

$schema = [System.IO.File]::ReadAllText((Join-Path $PSScriptRoot 'tp01_crud\schema.sql'))
Invoke-MySqlSql $schema $rootPassword
Write-Output 'Base tp_php initialisée; compte applicatif et schéma CRUD configurés.'
