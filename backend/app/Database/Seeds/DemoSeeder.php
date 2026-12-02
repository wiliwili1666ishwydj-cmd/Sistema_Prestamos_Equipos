<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

class DemoSeeder extends Seeder
{
    private array $export      = [];
    private array $credentials = [];

    public function run()
    {
        if ($this->db->table('usuarios')->countAllResults() > 0) {
            throw new RuntimeException('La base contiene usuarios. No se sobrescriben datos.');
        }

        $this->db->transException(true)->transStart();
        $this->catalogos();
        $this->personas();
        $this->inventario();
        $this->operaciones();
        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            throw new RuntimeException('No se completó la generación de datos.');
        }

        $sql = "-- Datos ficticios de demostración: importar solo sobre estructura vacía.\nUSE prestamos_equipos;\nSTART TRANSACTION;\n";
        foreach ($this->export as [$tabla, $registro]) {
            $campos  = implode(', ', array_keys($registro));
            $valores = implode(', ', array_map(fn ($valor) => $this->db->escape($valor), array_values($registro)));
            $sql .= "INSERT INTO {$tabla} ({$campos}) VALUES ({$valores});\n";
        }
        if (is_writable(ROOTPATH . '../database')) {
            file_put_contents(ROOTPATH . '../database/datos_prueba.sql', $sql . "COMMIT;\n");
        }
        file_put_contents(WRITEPATH . 'demo-credentials.json', json_encode($this->credentials, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo "Datos instalados; credenciales privadas en writable/demo-credentials.json.\n";
    }

    private function insertar(string $tabla, array $registro): void
    {
        $this->db->table($tabla)->insert($registro);
        $this->export[] = [$tabla, $registro];
    }

    private function fecha(int $dias): string
    {
        return date('Y-m-d', strtotime(($dias >= 0 ? '+' : '') . $dias . ' days'));
    }

    private function catalogos(): void
    {
        $catalogos = [
            'roles'             => ['id_rol', 'nombre_rol', ['Administrador', 'Encargado', 'Alumno', 'Docente']],
            'categorias_equipo' => ['id_categoria', 'nombre_categoria', ['Computadoras portátiles', 'Proyectores', 'Audio', 'Video', 'Redes', 'Accesorios', 'Electrónica']],
            'marcas'            => ['id_marca', 'nombre_marca', ['Lenovo', 'Dell', 'HP', 'Epson', 'BenQ', 'Canon', 'Sony', 'Logitech', 'TP-Link', 'Arduino']],
            'estados_equipo'    => ['id_estado_equipo', 'nombre_estado', ['Disponible', 'Prestado', 'Mantenimiento', 'Fuera de servicio']],
            'tipos_incidencia'  => ['id_tipo_incidencia', 'nombre_tipo', ['Daño físico', 'Falla de funcionamiento', 'Pérdida', 'Retraso', 'Accesorios faltantes', 'Otro']],
        ];

        foreach ($catalogos as $tabla => [$pk, $campo, $nombres]) {
            foreach ($nombres as $i => $nombre) {
                $this->insertar($tabla, [
                    $pk          => $i + 1,
                    $campo       => $nombre,
                    'descripcion' => 'Catálogo institucional: ' . $nombre,
                ]);
            }
        }

        $carreras = [
            ['Ingeniería en Sistemas Computacionales', 'ISC'],
            ['Ingeniería Electrónica', 'IEL'],
            ['Ingeniería Mecatrónica', 'IMC'],
            ['Ingeniería en Gestión Empresarial', 'IGE'],
            ['Ingeniería Industrial', 'IIN'],
            ['Ingeniería en Tecnologías de la Información', 'ITI'],
        ];
        foreach ($carreras as $i => [$nombre, $clave]) {
            $this->insertar('carreras', [
                'id_carrera'     => $i + 1,
                'nombre_carrera' => $nombre,
                'clave_carrera'  => $clave,
            ]);
        }
    }

    private function personas(): void
    {
        $nombres = [
            1 => ['Carlos', 'Mendoza Ruiz'],
            2 => ['Sofía', 'Ramírez Torres'],
            3 => ['Diego', 'Castillo Vega'],
            4 => ['Valeria', 'Morales Cruz'],
            5 => ['Luis', 'Hernández López'],
            30 => ['Patricia', 'Gómez Navarro'],
        ];

        for ($id = 1; $id <= 39; $id++) {
            $rol     = $id === 1 ? 1 : ($id <= 4 ? 2 : ($id <= 29 ? 3 : 4));
            $usuario = match ($id) {
                1  => 'admin',
                2  => 'encargado',
                5  => 'alumno',
                30 => 'docente',
                default => ($rol === 2 ? 'encargado' : ($rol === 3 ? 'alumno' : 'docente')) . $id,
            };

            $password = getenv('DEMO_PASSWORD') ?: match ($usuario) {
                'admin'     => 'Admin#2026!Demo',
                'encargado' => 'Encarg#2026!Demo',
                'alumno'    => 'Alumno#2026!Demo',
                'docente'   => 'Docent#2026!Demo',
                default     => 'Demo!' . bin2hex(random_bytes(8)) . 'A1',
            };

            if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9]).{8,}$/', $password)) {
                throw new RuntimeException('DEMO_PASSWORD no cumple los requisitos de seguridad.');
            }

            [$nombre, $apellidos] = $nombres[$id] ?? [
                match ($rol) {
                    2 => 'Encargado ' . $id,
                    3 => 'Estudiante ' . ($id - 4),
                    4 => 'Profesor ' . ($id - 29),
                    default => 'Administrador ' . $id,
                },
                'Demo Institucional',
            ];

            $this->insertar('usuarios', [
                'id_usuario' => $id,
                'nombre'     => $nombre,
                'apellidos'  => $apellidos,
                'correo'     => $usuario . '@institucion.demo.invalid',
                'usuario'    => $usuario,
                'contrasena' => password_hash($password, PASSWORD_DEFAULT),
                'id_rol'     => $rol,
                'activo'     => 1,
            ]);

            if (in_array($id, [1, 2, 5, 30], true)) {
                $this->credentials[$usuario] = $password;
            }

            if ($rol === 3) {
                $this->insertar('alumnos', [
                    'id_alumno'      => $id - 4,
                    'id_usuario'     => $id,
                    'numero_control' => sprintf('26ISC%04d', $id - 4),
                    'id_carrera'     => (($id - 5) % 6) + 1,
                    'semestre'       => (($id - 5) % 8) + 1,
                    'grupo'          => ($id % 2 === 0) ? 'A' : 'B',
                    'telefono'       => '555100' . sprintf('%04d', $id),
                ]);
            } elseif ($rol === 4) {
                $departamentos = ['Sistemas y Computación', 'Ciencias Básicas', 'Electrónica y Mecatrónica', 'Ingeniería Industrial'];
                $this->insertar('docentes', [
                    'id_docente'   => $id - 29,
                    'id_usuario'   => $id,
                    'departamento' => $departamentos[($id - 30) % count($departamentos)],
                    'telefono'     => '555200' . sprintf('%04d', $id),
                ]);
            }
        }
    }

    private function inventario(): void
    {
        $tipos = [
            ['Laptop ThinkPad', 1, 1, 'ThinkPad E14'],
            ['Proyector Multimedia', 2, 4, 'PowerLite X49'],
            ['Bocina Amplificada', 3, 7, 'SRS-XP500'],
            ['Cámara Digital EOS', 4, 6, 'EOS Rebel T7'],
            ['Switch Administrable 24P', 5, 9, 'TL-SG1024D'],
            ['Adaptador USB-C a HDMI', 6, 8, 'AD-USBC-HDMI'],
            ['Kit Arduino Uno R3', 7, 10, 'Starter Kit R3'],
            ['Micrófono Condensador', 3, 7, 'ECM-PC60'],
            ['Laptop Latitude', 1, 2, 'Latitude 5430'],
            ['Cable HDMI 4K 5m', 6, 8, 'HDMI-21-5M'],
        ];

        for ($id = 1; $id <= 60; $id++) {
            [$nombre, $categoria, $marca, $modelo] = $tipos[($id - 1) % count($tipos)];
            $estado = ($id >= 16 && $id <= 25) ? 2 : (in_array($id, [1, 2, 3], true) ? 3 : ($id === 60 ? 4 : 1));

            $this->insertar('equipos', [
                'id_equipo'         => $id,
                'numero_inventario' => sprintf('EQ-TEC-%04d', $id),
                'nombre'            => $nombre . ' #' . $id,
                'descripcion'       => 'Unidad tecnológica asignada a préstamo institucional (demostración).',
                'id_categoria'      => $categoria,
                'id_marca'          => $marca,
                'modelo'            => $modelo,
                'numero_serie'      => sprintf('SN-DEMO-%06d', $id),
                'id_estado_equipo'  => $estado,
                'fecha_registro'    => $this->fecha(-90 + ($id % 30)),
                'activo'            => 1,
            ]);
        }
    }

    private function operaciones(): void
    {
        for ($id = 1; $id <= 40; $id++) {
            $usuario = 5 + (($id - 1) % 35);
            $estado  = $id <= 25 ? 'Atendida' : ($id <= 30 ? 'Autorizada' : ($id <= 35 ? 'Pendiente' : 'Rechazada'));

            if ($id <= 15) {
                $inicio = -35;
                $fin    = -28;
            } elseif ($id <= 20) {
                $inicio = -7;
                $fin    = -1; // Préstamos activos vencidos
            } elseif ($id <= 25) {
                $inicio = -3;
                $fin    = 3;  // Préstamos activos vigentes
            } elseif ($id <= 27) {
                $inicio = 0;
                $fin    = 3;  // Solicitudes autorizadas entregables hoy
            } else {
                $inicio = 5;
                $fin    = 8;  // Reservas futuras / pendientes / rechazadas
            }

            $this->insertar('solicitudes', [
                'id_solicitud'              => $id,
                'id_usuario'                => $usuario,
                'folio'                     => sprintf('SOL-DEMO-%06d', $id),
                'fecha_solicitud'           => $this->fecha($inicio - 2) . ' 09:00:00',
                'fecha_requerida'           => $this->fecha($inicio),
                'fecha_devolucion_estimada' => $this->fecha($fin),
                'motivo'                    => 'Práctica académica en laboratorio #' . $id,
                'estado'                    => $estado,
                'id_usuario_registro'       => $usuario,
                'id_usuario_resuelve'       => $estado === 'Pendiente' ? null : 2,
                'fecha_resolucion'          => $estado === 'Pendiente' ? null : $this->fecha($inicio - 1) . ' 10:30:00',
                'observaciones'             => $estado === 'Rechazada' ? 'Actividad reprogramada por el solicitante.' : 'Revisión completada.',
            ]);

            $this->insertar('detalle_solicitud', [
                'id_detalle_solicitud' => $id,
                'id_solicitud'         => $id,
                'id_equipo'            => $id,
            ]);

            if ($id > 25) {
                continue;
            }

            $this->insertar('prestamos', [
                'id_prestamo'               => $id,
                'id_solicitud'              => $id,
                'id_equipo'                 => $id,
                'id_usuario_entrega'        => 2,
                'fecha_entrega'             => $this->fecha($inicio),
                'hora_entrega'              => '09:30:00',
                'fecha_devolucion_estimada' => $this->fecha($fin),
                'condicion_entrega'         => 'Equipo revisado, completo y funcional.',
                'estado'                    => $id <= 15 ? 'Finalizado' : 'Activo',
            ]);

            if ($id <= 15) {
                $this->insertar('devoluciones', [
                    'id_devolucion'        => $id,
                    'id_prestamo'          => $id,
                    'id_equipo'            => $id,
                    'id_usuario_recepcion' => 3,
                    'fecha_devolucion'     => $this->fecha(in_array($id, [7, 8, 9, 10], true) ? -27 : -28),
                    'hora_devolucion'      => '14:15:00',
                    'condicion_devolucion' => $id <= 6 ? 'Daño físico detectado en carcasa/puerto' : 'Buen estado general, sin novedades',
                    'accesorios_devueltos' => 'Cargador y cables completos',
                    'observaciones'        => 'Recepción verificada en mostrador.',
                ]);
            }
        }

        // Solicitud múltiple de demostración (solicitud 31 solicita equipos 31 y 41)
        $this->insertar('detalle_solicitud', [
            'id_detalle_solicitud' => 41,
            'id_solicitud'         => 31,
            'id_equipo'            => 41,
        ]);

        for ($id = 1; $id <= 10; $id++) {
            $this->insertar('incidencias', [
                'id_incidencia'       => $id,
                'id_prestamo'         => $id,
                'id_equipo'           => $id,
                'id_tipo_incidencia'  => $id <= 6 ? 1 : 4,
                'fecha_incidencia'    => $this->fecha($id <= 6 ? -28 : -27) . ' 14:30:00',
                'descripcion'         => $id <= 6 ? 'Daño físico ficticio reportado al recibir el equipo' : 'Entrega realizada con un día de retraso',
                'gravedad'            => $id <= 3 ? 'Grave' : 'Moderada',
                'estado'              => $id <= 3 ? 'Abierta' : 'Resuelta',
                'observaciones'       => $id <= 3 ? 'Pendiente de dictamen técnico' : 'Incidencia atendida y cerrada',
                'id_usuario_registro' => 3,
            ]);
        }

        for ($id = 1; $id <= 6; $id++) {
            $this->insertar('mantenimientos', [
                'id_mantenimiento'     => $id,
                'id_equipo'            => $id,
                'fecha_inicio'         => $this->fecha(-28),
                'fecha_fin'            => $id <= 3 ? null : $this->fecha(-20),
                'descripcion_problema' => 'Revisión técnica derivada de daño en préstamo #' . $id,
                'acciones_realizadas'  => $id <= 3 ? 'Diagnóstico inicial en curso' : 'Sustitución de componente y pruebas de operación',
                'responsable'          => 'Sofía Ramírez Torres',
                'estado'               => $id <= 3 ? 'En proceso' : 'Finalizado',
                'resultado'            => $id <= 3 ? 'Pendiente' : 'Apto',
                'id_usuario_registro'  => 2,
            ]);
        }

        for ($id = 1; $id <= 5; $id++) {
            $this->insertar('sanciones', [
                'id_sancion'          => $id,
                'id_usuario'          => 5 + ($id - 1),
                'id_prestamo'         => $id,
                'motivo'              => 'Incumplimiento en cuidado de equipo (préstamo #' . $id . ')',
                'descripcion'         => 'Amonestación administrativa registrada para historial.',
                'fecha_sancion'       => $this->fecha(-27),
                'tipo_sancion'        => 'Amonestación escrita',
                'estado'              => 'Registrada',
                'id_usuario_registro' => 2,
            ]);
        }

        $this->evidencias();
    }

    private function evidencias(): void
    {
        $directorio = WRITEPATH . 'uploads/evidencias/';
        if (!is_dir($directorio)) {
            mkdir($directorio, 0770, true);
        }

        // 3 documentos PDF válidos y 2 imágenes PNG ficticias válidas
        for ($id = 1; $id <= 5; $id++) {
            if ($id <= 3) {
                $stream  = 'BT /F1 14 Tf 50 750 Td (EVIDENCIA FICTICIA DE DEMOSTRACION - INCIDENCIA ' . $id . ') Tj ET';
                $objects = [
                    '<< /Type /Catalog /Pages 2 0 R >>',
                    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
                    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
                    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
                    '<< /Length ' . strlen($stream) . ">>\nstream\n" . $stream . "\nendstream",
                ];
                $pdf     = "%PDF-1.4\n";
                $offsets = [];
                foreach ($objects as $i => $object) {
                    $offsets[] = strlen($pdf);
                    $pdf .= ($i + 1) . " 0 obj\n" . $object . "\nendobj\n";
                }
                $xref = strlen($pdf);
                $pdf .= "xref\n0 6\n0000000000 65535 f \n";
                foreach ($offsets as $offset) {
                    $pdf .= sprintf("%010d 00000 n \n", $offset);
                }
                $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";

                $archivo = 'demo-' . bin2hex(random_bytes(12)) . '.pdf';
                file_put_contents($directorio . $archivo, $pdf);

                $this->insertar('evidencias', [
                    'id_evidencia'        => $id,
                    'id_incidencia'       => $id,
                    'nombre_original'     => 'evidencia-ficticia-' . $id . '.pdf',
                    'archivo'             => $archivo,
                    'mime'                => 'application/pdf',
                    'tamano'              => strlen($pdf),
                    'descripcion'         => 'Reporte ficticio de revisión técnica (demostración)',
                    'id_usuario_registro' => 2,
                ]);
            } else {
                $archivo = 'demo-' . bin2hex(random_bytes(12)) . '.png';
                $ruta    = $directorio . $archivo;

                if (function_exists('imagecreatetruecolor')) {
                    $img = imagecreatetruecolor(480, 260);
                    $bg  = imagecolorallocate($img, 241, 245, 249);
                    $hdr = imagecolorallocate($img, 18, 60, 105);
                    $txt = imagecolorallocate($img, 255, 255, 255);
                    $sub = imagecolorallocate($img, 30, 41, 59);
                    imagefill($img, 0, 0, $bg);
                    imagefilledrectangle($img, 0, 0, 480, 56, $hdr);
                    imagestring($img, 5, 20, 18, 'EVIDENCIA FICTICIA DEMO #' . $id, $txt);
                    imagestring($img, 4, 20, 95, 'Imagen generada para pruebas del sistema', $sub);
                    imagestring($img, 3, 20, 130, 'Incidencia #' . $id . ' - Sin datos personales reales', $sub);
                    imagepng($img, $ruta);
                    imagedestroy($img);
                } else {
                    // PNG 1x1 válido en base64 como respaldo
                    file_put_contents($ruta, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
                }

                $this->insertar('evidencias', [
                    'id_evidencia'        => $id,
                    'id_incidencia'       => $id,
                    'nombre_original'     => 'imagen-ficticia-' . $id . '.png',
                    'archivo'             => $archivo,
                    'mime'                => 'image/png',
                    'tamano'              => filesize($ruta),
                    'descripcion'         => 'Fotografía ficticia de demostración (sin personas reales)',
                    'id_usuario_registro' => 2,
                ]);
            }
        }
    }
}
