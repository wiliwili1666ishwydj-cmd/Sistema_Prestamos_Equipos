<?php
declare(strict_types=1);
$raiz = dirname(__DIR__);
$runtime = $raiz . '/runtime';
$base = $runtime . '/mysql-8.4.13.1-winx64';
$datos = $runtime . '/mysql-data';
$config = $runtime . '/mysql.ini';
if (is_dir($datos) || file_exists($raiz . '/backend/.env')) {
    fwrite(STDERR, "Hay datos o configuracion existentes; no se sobrescribiran.
");
    exit(1);
}
$socket = @fsockopen('127.0.0.1', 3307);
if ($socket) { fclose($socket); exit("Puerto 3307 ocupado.
"); }
$rootClave = base64_encode(random_bytes(32));
$appClave = base64_encode(random_bytes(32));
file_put_contents($config, "[mysqld]
basedir=$base
datadir=$datos
port=3307
bind-address=127.0.0.1
mysqlx=0
character-set-server=utf8mb4
collation-server=utf8mb4_unicode_ci
default-time-zone=+00:00
log-error=$runtime/mysql-error.log
");
$cmd = [$base . '/bin/mysqld.exe', '--defaults-file=' . $config, '--initialize-insecure'];
$p = proc_open($cmd, [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes);
if (!is_resource($p)) { exit(1); }
fclose($pipes[0]);
$out = stream_get_contents($pipes[1]); fclose($pipes[1]);
$err = stream_get_contents($pipes[2]); fclose($pipes[2]);
if (proc_close($p) !== 0) { fwrite(STDERR, "Fallo inicializacion. Consultar log local.
"); exit(1); }
file_put_contents($runtime . '/mysql-init.sql', "ALTER USER 'root'@'localhost' IDENTIFIED BY '$rootClave';
CREATE DATABASE IF NOT EXISTS prestamos_equipos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'prestamos_app'@'localhost' IDENTIFIED BY '$appClave';
GRANT ALL PRIVILEGES ON prestamos_equipos.* TO 'prestamos_app'@'localhost';
");
file_put_contents($runtime . '/mysql-client.ini', "[client]
user=root
password=$rootClave
host=127.0.0.1
port=3307
");
file_put_contents($raiz . '/backend/.env', "CI_ENVIRONMENT = production
app.baseURL = 'http://localhost:8080/'
database.default.hostname = 127.0.0.1
database.default.database = prestamos_equipos
database.default.username = prestamos_app
database.default.password = '$appClave'
database.default.DBDriver = MySQLi
database.default.port = 3307
database.default.charset = utf8mb4
database.default.DBCollat = utf8mb4_unicode_ci
");
echo "MYSQL_INITIALIZED; configuracion local preparada sin mostrar secretos.
";
