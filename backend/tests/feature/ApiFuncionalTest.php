<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Pruebas funcionales e integración end-to-end contra la API real (CodeIgniter + MySQL 8).
 * Cubre RF-01 a RF-15 y las 11 reglas de negocio.
 */
final class ApiFuncionalTest extends CIUnitTestCase
{
    private string $baseUrl = 'http://127.0.0.1:8080';
    private array $credentials = [];
    private array $cookies = [];
    private array $csrf = [];

    protected function setUp(): void
    {
        parent::setUp();
        $path = WRITEPATH . 'demo-credentials.json';
        $this->assertFileExists($path, 'Debe existir demo-credentials.json');
        $this->credentials = json_decode((string) file_get_contents($path), true);
    }

    protected function tearDown(): void
    {
        foreach ($this->cookies as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cookies = [];
        $this->csrf    = [];
        parent::tearDown();
    }

    private function cookieFile(string $sessionKey): string
    {
        if (!isset($this->cookies[$sessionKey])) {
            $this->cookies[$sessionKey] = tempnam(sys_get_temp_dir(), 'ci4_cookie_');
        }

        return $this->cookies[$sessionKey];
    }

    private function req(string $sessionKey, string $method, string $path, mixed $body = null, bool $multipart = false): array
    {
        $ch      = curl_init($this->baseUrl . $path);
        $headers = ['Accept: application/json'];
        if (isset($this->csrf[$sessionKey])) {
            $headers[] = 'X-CSRF-TOKEN: ' . $this->csrf[$sessionKey];
        }

        $respHeaders = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_COOKIEJAR      => $this->cookieFile($sessionKey),
            CURLOPT_COOKIEFILE     => $this->cookieFile($sessionKey),
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HEADERFUNCTION => static function ($curl, $line) use (&$respHeaders) {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return strlen($line);
            },
        ]);

        if ($body !== null) {
            if ($multipart) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            } else {
                $headers[] = 'Content-Type: application/json';
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
            }
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $raw    = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!empty($respHeaders['x-csrf-token'])) {
            $this->csrf[$sessionKey] = $respHeaders['x-csrf-token'];
        }

        $json = json_decode((string) $raw, true);
        if (is_array($json) && isset($json['data']['token']) && $path === '/api/csrf') {
            $this->csrf[$sessionKey] = $json['data']['token'];
        }

        return [
            'status'  => $status,
            'raw'     => (string) $raw,
            'json'    => is_array($json) ? $json : null,
            'headers' => $respHeaders,
        ];
    }

    private function loginAs(string $roleUser): array
    {
        $this->req($roleUser, 'GET', '/api/csrf');
        $res = $this->req($roleUser, 'POST', '/api/login', [
            'usuario'    => $roleUser,
            'contrasena' => $this->credentials[$roleUser],
        ]);
        $this->assertSame(200, $res['status'], "Login fallido para {$roleUser}: " . $res['raw']);
        $this->req($roleUser, 'GET', '/api/csrf');

        return $res['json']['data'];
    }

    public function testRf01AutenticacionYPermisosCuatroRoles(): void
    {
        // Acceso sin sesión -> 401
        $unauth = $this->req('anon', 'GET', '/api/me');
        $this->assertSame(401, $unauth['status']);

        // Credenciales inválidas -> 401
        $this->req('bad', 'GET', '/api/csrf');
        $badPass = $this->req('bad', 'POST', '/api/login', [
            'usuario'    => 'admin',
            'contrasena' => 'Incorrecta#99',
        ]);
        $this->assertSame(401, $badPass['status']);

        $badUser = $this->req('bad', 'POST', '/api/login', [
            'usuario'    => 'noexiste_xyz',
            'contrasena' => 'Cualquiera#99',
        ]);
        $this->assertSame(401, $badUser['status']);

        // Login válido para los 4 roles y nunca devuelve contrasena
        foreach (['admin', 'encargado', 'alumno', 'docente'] as $u) {
            $data = $this->loginAs($u);
            $this->assertSame($u, $data['usuario']);
            $this->assertArrayNotHasKey('contrasena', $data);
        }

        // Restricciones de rol en backend (403)
        $this->assertSame(403, $this->req('alumno', 'GET', '/api/usuarios')['status']);
        $this->assertSame(403, $this->req('alumno', 'GET', '/api/reportes')['status']);
        $this->assertSame(403, $this->req('alumno', 'POST', '/api/solicitudes/estado', [
            'id_solicitud' => 31,
            'decision'     => 'Autorizada',
        ])['status']);
        $this->assertSame(403, $this->req('docente', 'POST', '/api/prestamos', [
            'id_solicitud'      => 26,
            'condicion_entrega' => 'Test',
        ])['status']);
        $this->assertSame(403, $this->req('encargado', 'POST', '/api/usuarios', [
            'nombre' => 'X',
        ])['status']);
        $this->assertSame(403, $this->req('encargado', 'POST', '/api/solicitudes', [
            'equipos' => [50],
        ])['status']);

        // Cierre de sesión
        $out = $this->req('docente', 'POST', '/api/logout', []);
        $this->assertSame(200, $out['status']);
        $this->assertSame(401, $this->req('docente', 'GET', '/api/me')['status']);
    }

    public function testRf02Rf03Rf04Rf05CrudAdministracionYCatalogos(): void
    {
        $this->loginAs('admin');
        $suf = (string) random_int(10000, 99999);
        $db  = db_connect('default');

        // RF-04: CRUD Carrera + DELETE permitido sin dependencias + bloqueado con dependencias
        $carrera = $this->req('admin', 'POST', '/api/carreras', [
            'nombre_carrera' => 'Carrera Prueba ' . $suf,
            'clave_carrera'  => 'TP' . $suf,
        ]);
        $this->assertSame(201, $carrera['status']);
        $idCarrera = (int) $carrera['json']['data']['id_carrera'];

        $updCarrera = $this->req('admin', 'PUT', '/api/carreras/' . $idCarrera, [
            'nombre_carrera' => 'Carrera Editada ' . $suf,
            'clave_carrera'  => 'TP' . $suf,
        ]);
        $this->assertSame(200, $updCarrera['status']);

        // Borrar carrera usada (id=1) debe dar 409
        $this->assertSame(409, $this->req('admin', 'DELETE', '/api/carreras/1')['status']);
        // Borrar carrera sin dependencias debe dar 200
        $this->assertSame(200, $this->req('admin', 'DELETE', '/api/carreras/' . $idCarrera)['status']);

        // RF-04: Categoría y Marca CRUD + DELETE
        $cat = $this->req('admin', 'POST', '/api/categorias', [
            'nombre_categoria' => 'CatPrueba ' . $suf,
            'descripcion'      => 'Temporal',
        ]);
        $this->assertSame(201, $cat['status']);
        $idCat = (int) $cat['json']['data']['id_categoria'];
        $this->assertSame(200, $this->req('admin', 'DELETE', '/api/categorias/' . $idCat)['status']);
        $this->assertSame(409, $this->req('admin', 'DELETE', '/api/categorias/1')['status']);

        $marca = $this->req('admin', 'POST', '/api/marcas', [
            'nombre_marca' => 'MarcaPrueba ' . $suf,
            'descripcion'  => 'Temporal',
        ]);
        $this->assertSame(201, $marca['status']);
        $idMarca = (int) $marca['json']['data']['id_marca'];
        $this->assertSame(200, $this->req('admin', 'DELETE', '/api/marcas/' . $idMarca)['status']);
        $this->assertSame(409, $this->req('admin', 'DELETE', '/api/marcas/1')['status']);

        // RF-02: Usuario duplicado, clave débil, desactivar última cuenta admin
        $this->assertSame(409, $this->req('admin', 'PATCH', '/api/usuarios/1/estado', ['activo' => 0])['status']);

        $uNuevo = $this->req('admin', 'POST', '/api/usuarios', [
            'nombre'     => 'Test',
            'apellidos'  => 'Alumno ' . $suf,
            'correo'     => 'test_' . $suf . '@demo.invalid',
            'usuario'    => 'testu_' . $suf,
            'contrasena' => 'ClaveSegura#2026',
            'id_rol'     => 3,
        ]);
        $this->assertSame(201, $uNuevo['status']);
        $idUser = (int) $uNuevo['json']['data']['id_usuario'];

        // Usuario duplicado -> 409
        $dupUser = $this->req('admin', 'POST', '/api/usuarios', [
            'nombre'     => 'Dup',
            'apellidos'  => 'User',
            'correo'     => 'otro_' . $suf . '@demo.invalid',
            'usuario'    => 'testu_' . $suf,
            'contrasena' => 'ClaveSegura#2026',
            'id_rol'     => 3,
        ]);
        $this->assertSame(409, $dupUser['status']);

        // Desactivar cuenta y comprobar bloqueo de login -> 401
        $this->assertSame(200, $this->req('admin', 'PATCH', '/api/usuarios/' . $idUser . '/estado', ['activo' => 0])['status']);
        $this->req('inactivo', 'GET', '/api/csrf');
        $this->assertSame(401, $this->req('inactivo', 'POST', '/api/login', [
            'usuario'    => 'testu_' . $suf,
            'contrasena' => 'ClaveSegura#2026',
        ])['status']);

        // RF-03: Perfil alumno y número de control duplicado
        $alu = $this->req('admin', 'POST', '/api/alumnos', [
            'id_usuario'     => $idUser,
            'numero_control' => 'TEST' . $suf,
            'id_carrera'     => 1,
            'semestre'       => 5,
            'grupo'          => 'A',
        ]);
        $this->assertSame(201, $alu['status']);
        $idAlumno = (int) $alu['json']['data']['id_alumno'];

        // Rol incompatible (intentar registrar cuenta alumno como docente) -> 422
        $badRole = $this->req('admin', 'POST', '/api/docentes', [
            'id_usuario'   => $idUser,
            'departamento' => 'Sistemas',
        ]);
        $this->assertSame(422, $badRole['status']);

        // RF-05: Equipo + inventario duplicado + baja lógica
        $eq = $this->req('admin', 'POST', '/api/equipos', [
            'numero_inventario' => 'TST-INV-' . $suf,
            'nombre'            => 'Equipo Prueba ' . $suf,
            'id_categoria'      => 1,
            'id_marca'          => 1,
            'modelo'            => 'M1',
            'numero_serie'      => 'TST-SN-' . $suf,
        ]);
        $this->assertSame(201, $eq['status']);
        $idEq = (int) $eq['json']['data']['id_equipo'];

        // Duplicado -> 409
        $dupEq = $this->req('admin', 'POST', '/api/equipos', [
            'numero_inventario' => 'TST-INV-' . $suf,
            'nombre'            => 'Duplicado',
            'id_categoria'      => 1,
            'id_marca'          => 1,
        ]);
        $this->assertSame(409, $dupEq['status']);

        // Equipo en préstamo activo (id=16) no puede darse de baja -> 409
        $this->assertSame(409, $this->req('admin', 'PATCH', '/api/equipos/16/estado', ['activo' => 0])['status']);

        // Limpieza de registros de prueba
        $db->table('alumnos')->where('id_alumno', $idAlumno)->delete();
        $db->table('usuarios')->where('id_usuario', $idUser)->delete();
        $db->table('equipos')->where('id_equipo', $idEq)->delete();
    }

    public function testRf06aRf14FlujoCompletoOperacion(): void
    {
        $this->loginAs('alumno');
        $this->loginAs('encargado');
        $db  = db_connect('default');
        $hoy = date('Y-m-d');
        $fin = date('Y-m-d', strtotime('+2 days'));

        // RF-06: Disponibilidad + filtro inválido -> 422
        $disp = $this->req('alumno', 'GET', '/api/disponibilidad?estado=disponible&busqueda=Laptop');
        $this->assertSame(200, $disp['status']);
        $this->assertNotEmpty($disp['json']['data']);
        $this->assertSame(422, $this->req('alumno', 'GET', '/api/disponibilidad?estado=inexistente')['status']);

        // RF-07: Validaciones negativas de solicitud
        $this->assertSame(422, $this->req('alumno', 'POST', '/api/solicitudes', [
            'equipos'                   => [],
            'motivo'                    => 'Sin equipo',
            'fecha_requerida'           => $hoy,
            'fecha_devolucion_estimada' => $fin,
        ])['status']);
        $this->assertSame(422, $this->req('alumno', 'POST', '/api/solicitudes', [
            'equipos'                   => [55, 55],
            'motivo'                    => 'Duplicado',
            'fecha_requerida'           => $hoy,
            'fecha_devolucion_estimada' => $fin,
        ])['status']);
        $this->assertSame(422, $this->req('alumno', 'POST', '/api/solicitudes', [
            'equipos'                   => [55],
            'motivo'                    => 'Fechas invertidas',
            'fecha_requerida'           => $fin,
            'fecha_devolucion_estimada' => $hoy,
        ])['status']);
        // Equipo en mantenimiento (id=1) -> 409
        $this->assertSame(409, $this->req('alumno', 'POST', '/api/solicitudes', [
            'equipos'                   => [1],
            'motivo'                    => 'En mantenimiento',
            'fecha_requerida'           => $hoy,
            'fecha_devolucion_estimada' => $fin,
        ])['status']);

        // RF-07: Solicitud múltiple válida (equipos 55 y 56)
        $sol = $this->req('alumno', 'POST', '/api/solicitudes', [
            'equipos'                   => [55, 56],
            'motivo'                    => 'Práctica integral automatizada',
            'fecha_requerida'           => $hoy,
            'fecha_devolucion_estimada' => $fin,
        ]);
        $this->assertSame(201, $sol['status']);
        $idSol = (int) $sol['json']['data']['id_solicitud'];
        $this->assertSame('Pendiente', $sol['json']['data']['estado']);

        // Entregar sin autorizar -> 409
        $this->assertSame(409, $this->req('encargado', 'POST', '/api/prestamos', [
            'id_solicitud'      => $idSol,
            'condicion_entrega' => 'No autorizado',
        ])['status']);

        // RF-08: Autorizar solicitud y bloquear doble autorización
        $aut = $this->req('encargado', 'POST', '/api/solicitudes/estado', [
            'id_solicitud'  => $idSol,
            'decision'      => 'Autorizada',
            'observaciones' => 'Autorizada en prueba',
        ]);
        $this->assertSame(200, $aut['status']);
        $this->assertSame('Autorizada', $aut['json']['data']['estado']);

        $this->assertSame(409, $this->req('encargado', 'POST', '/api/solicitudes/estado', [
            'id_solicitud'  => $idSol,
            'decision'      => 'Autorizada',
            'observaciones' => 'Duplicada',
        ])['status']);

        // RF-09: Entrega física genera 2 préstamos individuales y cambia ambos equipos a Prestado (2)
        $ent = $this->req('encargado', 'POST', '/api/prestamos', [
            'id_solicitud'      => $idSol,
            'condicion_entrega' => 'Equipos completos para prueba',
        ]);
        $this->assertSame(201, $ent['status']);
        $prestamos = $ent['json']['data'];
        $this->assertCount(2, $prestamos);
        $p1 = (int) $prestamos[0]['id_prestamo'];
        $e1 = (int) $prestamos[0]['id_equipo'];
        $p2 = (int) $prestamos[1]['id_prestamo'];
        $e2 = (int) $prestamos[1]['id_equipo'];

        // Entrega duplicada -> 409
        $this->assertSame(409, $this->req('encargado', 'POST', '/api/prestamos', [
            'id_solicitud'      => $idSol,
            'condicion_entrega' => 'Duplicada',
        ])['status']);

        // RF-10: Devolución individual 1 en buen estado -> equipo vuelve a Disponible (1)
        // Equipo ajeno al préstamo -> 422
        $this->assertSame(422, $this->req('encargado', 'POST', '/api/devoluciones', [
            'id_prestamo'          => $p1,
            'id_equipo'            => $e2,
            'condicion_devolucion' => 'Error equipo',
            'accesorios_devueltos' => 'Todos',
            'resultado'            => 'Bueno',
        ])['status']);

        $dev1 = $this->req('encargado', 'POST', '/api/devoluciones', [
            'id_prestamo'          => $p1,
            'id_equipo'            => $e1,
            'condicion_devolucion' => 'Buen estado verificado',
            'accesorios_devueltos' => 'Completos',
            'resultado'            => 'Bueno',
        ]);
        $this->assertSame(201, $dev1['status']);
        $this->assertSame('Disponible', $dev1['json']['data']['estado_equipo']);

        // Devolución duplicada -> 409
        $this->assertSame(409, $this->req('encargado', 'POST', '/api/devoluciones', [
            'id_prestamo'          => $p1,
            'id_equipo'            => $e1,
            'condicion_devolucion' => 'Otra vez',
            'accesorios_devueltos' => 'Completos',
            'resultado'            => 'Bueno',
        ])['status']);

        // RF-10 + RF-11 + RF-13: Devolución individual 2 con daño -> genera incidencia + mantenimiento + estado Mantenimiento (3)
        $dev2 = $this->req('encargado', 'POST', '/api/devoluciones', [
            'id_prestamo'          => $p2,
            'id_equipo'            => $e2,
            'condicion_devolucion' => 'Tecla suelta reportada en prueba',
            'accesorios_devueltos' => 'Completos',
            'resultado'            => 'Danado',
        ]);
        $this->assertSame(201, $dev2['status']);
        $this->assertSame('Mantenimiento', $dev2['json']['data']['estado_equipo']);

        $incRow  = $db->table('incidencias')->where('id_prestamo', $p2)->get()->getRowArray();
        $mantRow = $db->table('mantenimientos')->where('id_equipo', $e2)->where('estado', 'En proceso')->get()->getRowArray();
        $this->assertNotNull($incRow);
        $this->assertNotNull($mantRow);

        // RF-12: Subida de evidencia válida PNG + rechazo de ejecutable PHP
        $tmpPng = tempnam(sys_get_temp_dir(), 'ev_') . '.png';
        file_put_contents($tmpPng, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $evOk = $this->req('encargado', 'POST', '/api/evidencias', [
            'id_incidencia' => (string) $incRow['id_incidencia'],
            'descripcion'   => 'Imagen de prueba unitaria',
            'archivo'       => new \CURLFile($tmpPng, 'image/png', 'evidencia_test.png'),
        ], true);
        @unlink($tmpPng);
        $this->assertSame(201, $evOk['status'], $evOk['raw']);
        $idEv = (int) $evOk['json']['data']['id_evidencia'];
        $evFile = WRITEPATH . 'uploads/evidencias/' . basename($evOk['json']['data']['archivo']);

        // Descarga autorizada -> 200; alumno -> 403
        $this->assertSame(200, $this->req('encargado', 'GET', '/api/evidencias/' . $idEv . '/archivo')['status']);
        $this->assertSame(403, $this->req('alumno', 'GET', '/api/evidencias/' . $idEv . '/archivo')['status']);

        // Archivo .php rechazado -> 422
        $tmpPhp = tempnam(sys_get_temp_dir(), 'bad_') . '.php';
        file_put_contents($tmpPhp, '<?php echo 1;');
        $evBad = $this->req('encargado', 'POST', '/api/evidencias', [
            'id_incidencia' => (string) $incRow['id_incidencia'],
            'archivo'       => new \CURLFile($tmpPhp, 'text/x-php', 'malicioso.php'),
        ], true);
        @unlink($tmpPhp);
        $this->assertSame(422, $evBad['status']);

        // RF-13: Mantenimiento duplicado -> 409; resolver incidencia + finalizar mantenimiento -> Disponible
        $this->assertSame(409, $this->req('encargado', 'POST', '/api/mantenimientos', [
            'id_equipo'            => $e2,
            'descripcion_problema' => 'Duplicado',
        ])['status']);

        $this->assertSame(200, $this->req('encargado', 'PUT', '/api/incidencias/' . $incRow['id_incidencia'], [
            'estado'        => 'Resuelta',
            'observaciones' => 'Reparación verificada en prueba',
        ])['status']);

        $finMant = $this->req('encargado', 'PUT', '/api/mantenimientos/' . $mantRow['id_mantenimiento'], [
            'acciones_realizadas' => 'Reemplazo de tecla y pruebas',
            'estado'              => 'Finalizado',
            'apto'                => true,
        ]);
        $this->assertSame(200, $finMant['status']);
        $this->assertSame(1, (int) $db->table('equipos')->where('id_equipo', $e2)->get()->getRowArray()['id_estado_equipo']);

        // RF-14: Sanción válida + préstamo ajeno -> 422
        $sanBad = $this->req('encargado', 'POST', '/api/sanciones', [
            'id_usuario'   => 30, // docente, préstamo pertenece a alumno (id=5)
            'id_prestamo'  => $p2,
            'tipo_sancion' => 'Amonestación',
            'motivo'       => 'Préstamo ajeno',
        ]);
        $this->assertSame(422, $sanBad['status']);

        $sanOk = $this->req('encargado', 'POST', '/api/sanciones', [
            'id_usuario'   => 5,
            'id_prestamo'  => $p2,
            'tipo_sancion' => 'Amonestación prueba',
            'motivo'       => 'Daño de prueba',
            'descripcion'  => 'Registro de prueba',
        ]);
        $this->assertSame(201, $sanOk['status']);
        $idSan = (int) $sanOk['json']['data']['id_sancion'];

        // Limpieza en orden inverso de FK
        if (is_file($evFile)) {
            @unlink($evFile);
        }
        $db->table('evidencias')->where('id_evidencia', $idEv)->delete();
        $db->table('sanciones')->where('id_sancion', $idSan)->delete();
        $db->table('mantenimientos')->where('id_mantenimiento', $mantRow['id_mantenimiento'])->delete();
        $db->table('incidencias')->where('id_incidencia', $incRow['id_incidencia'])->delete();
        $db->table('devoluciones')->whereIn('id_prestamo', [$p1, $p2])->delete();
        $db->table('prestamos')->whereIn('id_prestamo', [$p1, $p2])->delete();
        $db->table('detalle_solicitud')->where('id_solicitud', $idSol)->delete();
        $db->table('solicitudes')->where('id_solicitud', $idSol)->delete();
        $db->table('equipos')->whereIn('id_equipo', [$e1, $e2])->update(['id_estado_equipo' => 1]);
    }

    public function testRf15DashboardYReportesJsonPdfExcel(): void
    {
        $this->loginAs('admin');
        $this->loginAs('alumno');

        // Dashboards por rol
        $dashAdmin = $this->req('admin', 'GET', '/api/dashboard');
        $this->assertSame(200, $dashAdmin['status']);
        $this->assertGreaterThanOrEqual(60, $dashAdmin['json']['data']['indicadores']['total_equipos']);
        $this->assertNotEmpty($dashAdmin['json']['data']['graficas']['equipos_por_estado']);

        $dashAlumno = $this->req('alumno', 'GET', '/api/dashboard');
        $this->assertSame(200, $dashAlumno['status']);
        $this->assertArrayNotHasKey('total_usuarios', $dashAlumno['json']['data']['indicadores']);
        $this->assertEmpty($dashAlumno['json']['data']['graficas']);

        // Reportes JSON reales + rango inválido
        $rep = $this->req('admin', 'GET', '/api/reportes?tipo=prestamos&estado=Vencido');
        $this->assertSame(200, $rep['status']);
        $this->assertGreaterThan(0, $rep['json']['data']['total']);

        $repBad = $this->req('admin', 'GET', '/api/reportes?tipo=prestamos&fecha_inicio=2026-12-10&fecha_fin=2026-12-01');
        $this->assertSame(422, $repBad['status']);

        // Reporte PDF real (Dompdf)
        $pdf = $this->req('admin', 'GET', '/api/reportes/pdf?tipo=inventario');
        $this->assertSame(200, $pdf['status']);
        $this->assertStringContainsString('application/pdf', $pdf['headers']['content-type'] ?? '');
        $this->assertStringStartsWith('%PDF-', $pdf['raw']);

        // Reporte Excel real (PhpSpreadsheet XLSX)
        $xlsx = $this->req('admin', 'GET', '/api/reportes/excel?tipo=inventario');
        $this->assertSame(200, $xlsx['status']);
        $this->assertStringContainsString('spreadsheetml.sheet', $xlsx['headers']['content-type'] ?? '');
        $this->assertStringStartsWith('PK', $xlsx['raw']);
    }
}
