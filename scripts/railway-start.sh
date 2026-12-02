#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"
sed -i "s/Listen [0-9]\+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]\+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/www/html/backend/writable/cache \
         /var/www/html/backend/writable/logs \
         /var/www/html/backend/writable/session \
         /var/www/html/backend/writable/uploads/evidencias
chown -R www-data:www-data /var/www/html/backend/writable

cd /var/www/html/backend

# Si hay base de datos MySQL configurada, esperar disponibilidad y ejecutar migraciones + seeder inicial
if [ -n "${MYSQL_URL:-}" ] || [ -n "${DATABASE_URL:-}" ] || [ -n "${MYSQLHOST:-}" ] || [ -n "${MYSQL_HOST:-}" ]; then
    echo "Verificando conexión a MySQL..."
    php -r '
        $url = getenv("MYSQL_URL") ?: getenv("DATABASE_URL") ?: "";
        if ($url !== "" && str_starts_with($url, "mysql://")) {
            $p = parse_url($url);
            $h = $p["host"] ?? "127.0.0.1";
            $port = (int)($p["port"] ?? 3306);
            $u = urldecode($p["user"] ?? "root");
            $pw = urldecode($p["pass"] ?? "");
            $db = ltrim($p["path"] ?? "", "/");
        } else {
            $h = getenv("MYSQLHOST") ?: getenv("MYSQL_HOST") ?: "127.0.0.1";
            $port = (int)(getenv("MYSQLPORT") ?: getenv("MYSQL_PORT") ?: 3306);
            $u = getenv("MYSQLUSER") ?: getenv("MYSQL_USER") ?: "root";
            $pw = getenv("MYSQLPASSWORD") ?: getenv("MYSQL_PASSWORD") ?: "";
            $db = getenv("MYSQLDATABASE") ?: getenv("MYSQL_DATABASE") ?: "railway";
        }
        for ($i = 0; $i < 30; $i++) {
            $m = @new mysqli($h, $u, $pw, $db, $port);
            if (!$m->connect_errno) {
                echo "MySQL disponible (" . $m->server_info . ")\n";
                exit(0);
            }
            sleep(1);
        }
        fwrite(STDERR, "Advertencia: MySQL no respondió a tiempo (" . ($m->connect_error ?? "timeout") . ")\n");
        exit(0);
    '

    echo "Ejecutando migraciones de CodeIgniter..."
    php spark migrate --all || echo "Advertencia al ejecutar migraciones (revisar variables de MySQL)."

    echo "Verificando datos iniciales..."
    php -r '
        $url = getenv("MYSQL_URL") ?: getenv("DATABASE_URL") ?: "";
        if ($url !== "" && str_starts_with($url, "mysql://")) {
            $p = parse_url($url);
            $h = $p["host"] ?? "127.0.0.1";
            $port = (int)($p["port"] ?? 3306);
            $u = urldecode($p["user"] ?? "root");
            $pw = urldecode($p["pass"] ?? "");
            $db = ltrim($p["path"] ?? "", "/");
        } else {
            $h = getenv("MYSQLHOST") ?: getenv("MYSQL_HOST") ?: "127.0.0.1";
            $port = (int)(getenv("MYSQLPORT") ?: getenv("MYSQL_PORT") ?: 3306);
            $u = getenv("MYSQLUSER") ?: getenv("MYSQL_USER") ?: "root";
            $pw = getenv("MYSQLPASSWORD") ?: getenv("MYSQL_PASSWORD") ?: "";
            $db = getenv("MYSQLDATABASE") ?: getenv("MYSQL_DATABASE") ?: "railway";
        }
        $m = @new mysqli($h, $u, $pw, $db, $port);
        if ($m->connect_errno) exit(1);
        $r = $m->query("SELECT COUNT(*) AS c FROM usuarios");
        if ($r && (int)$r->fetch_assoc()["c"] === 0) exit(0);
        exit(1);
    ' && php spark db:seed DemoSeeder || true

    chown -R www-data:www-data /var/www/html/backend/writable
else
    echo "Aviso: No se detectaron variables de MySQL (MYSQL_URL / MYSQLHOST). Agrega un servicio MySQL en Railway."
fi

echo "Iniciando Apache en puerto ${PORT}..."
exec apache2-foreground
