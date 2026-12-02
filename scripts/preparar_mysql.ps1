$ErrorActionPreference = 'Stop'
$raiz = Split-Path $PSScriptRoot -Parent
$runtime = Join-Path $raiz 'runtime'
$base = Join-Path $runtime 'mysql-8.4.13.1-winx64'
$datos = Join-Path $runtime 'mysql-data'
$config = Join-Path $runtime 'mysql.ini'
$cliente = Join-Path $runtime 'mysql-client.ini'
$init = Join-Path $runtime 'mysql-init.sql'
if (Test-Path $datos) { throw 'La carpeta de datos ya existe; no se reinicializara.' }
if (Get-NetTCPConnection -State Listen -LocalPort 3307 -ErrorAction SilentlyContinue) { throw 'Puerto 3307 ocupado; no se modifico ningun proceso.' }
if (!(Test-Path (Join-Path $base 'bin/mysqld.exe'))) { throw 'Falta distribucion MySQL verificada.' }
function NuevaClave {
    $bytes = New-Object byte[] 32
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($bytes)
    $rng.Dispose()
    return ([Convert]::ToBase64String($bytes))
}
$rootClave = NuevaClave
$appClave = NuevaClave
$utf8 = New-Object Text.UTF8Encoding($false)
$baseSql = $base.Replace([char]92,[char]47)
$datosSql = $datos.Replace([char]92,[char]47)
$configTexto = "[mysqld]
basedir=$baseSql
datadir=$datosSql
port=3307
bind-address=127.0.0.1
mysqlx=0
character-set-server=utf8mb4
collation-server=utf8mb4_unicode_ci
default-time-zone=+00:00
log-error=" + (Join-Path $runtime 'mysql-error.log').Replace([char]92,[char]47) + "
"
[IO.File]::WriteAllText($config,$configTexto,$utf8)
& (Join-Path $base 'bin/mysqld.exe') "--defaults-file=$config" --initialize-insecure
if ($LASTEXITCODE -ne 0) { throw 'Fallo inicializacion MySQL; consultar runtime/mysql-error.log.' }
$sql = "ALTER USER 'root'@'localhost' IDENTIFIED BY '$rootClave';
CREATE DATABASE IF NOT EXISTS prestamos_equipos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'prestamos_app'@'localhost' IDENTIFIED BY '$appClave';
GRANT ALL PRIVILEGES ON prestamos_equipos.* TO 'prestamos_app'@'localhost';
"
[IO.File]::WriteAllText($init,$sql,$utf8)
[IO.File]::WriteAllText($cliente,"[client]
user=root
password=$rootClave
host=127.0.0.1
port=3307
",$utf8)
$backend = Join-Path $raiz 'backend'
New-Item -ItemType Directory -Path $backend -Force | Out-Null
$envPath = Join-Path $backend '.env'
if (Test-Path $envPath) { throw 'Existe .env; preservar y combinar antes de continuar.' }
$envTexto = "CI_ENVIRONMENT = production
app.baseURL = 'http://localhost:8080/'
database.default.hostname = 127.0.0.1
database.default.database = prestamos_equipos
database.default.username = prestamos_app
database.default.password = '$appClave'
database.default.DBDriver = MySQLi
database.default.port = 3307
database.default.charset = utf8mb4
database.default.DBCollat = utf8mb4_unicode_ci
"
[IO.File]::WriteAllText($envPath,$envTexto,$utf8)
$p = Start-Process -FilePath (Join-Path $base 'bin/mysqld.exe') -ArgumentList @("--defaults-file=$config","--init-file=$init") -PassThru -WindowStyle Hidden
[IO.File]::WriteAllText((Join-Path $runtime 'mysql.pid'),[string]$p.Id,$utf8)
$ok = $false
for ($i=0; $i -lt 60; $i++) {
    Start-Sleep -Seconds 1
    $p.Refresh()
    if ($p.HasExited) { throw 'MySQL termino antes de quedar listo.' }
    & (Join-Path $base 'bin/mysqladmin.exe') "--defaults-extra-file=$cliente" ping 2>$null | Out-Null
    if ($LASTEXITCODE -eq 0) { $ok=$true; break }
}
if (!$ok) { throw 'MySQL no respondio dentro del plazo.' }
Remove-Item -LiteralPath $init
& (Join-Path $base 'bin/mysql.exe') "--defaults-extra-file=$cliente" -N -e 'SELECT VERSION(), @@port, @@bind_address; SHOW DATABASES LIKE "prestamos_equipos";'
if ($LASTEXITCODE -ne 0) { throw 'Fallo consulta de verificacion.' }
Write-Output 'MYSQL_READY; credenciales guardadas localmente sin mostrarlas.'
