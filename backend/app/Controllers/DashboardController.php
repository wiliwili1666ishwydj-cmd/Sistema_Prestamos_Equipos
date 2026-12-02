<?php

namespace App\Controllers;

class DashboardController extends ApiController
{
    public function index()
    {
        return $this->ejecutar(function () {
            $db      = db_connect();
            $usuario = $this->usuario();
            $rol     = (int) $usuario['id_rol'];
            $uid     = (int) $usuario['id_usuario'];
            $hoy     = date('Y-m-d');
            $enTres  = date('Y-m-d', strtotime('+3 days'));

            if ($rol === 1) {
                $indicadores = [
                    'total_usuarios'         => (int) $db->table('usuarios')->where('activo', 1)->countAllResults(),
                    'total_equipos'          => (int) $db->table('equipos')->where('activo', 1)->countAllResults(),
                    'equipos_disponibles'    => (int) $db->table('equipos')->where('activo', 1)->where('id_estado_equipo', 1)->countAllResults(),
                    'equipos_prestados'      => (int) $db->table('equipos')->where('activo', 1)->where('id_estado_equipo', 2)->countAllResults(),
                    'equipos_mantenimiento'  => (int) $db->table('equipos')->where('activo', 1)->where('id_estado_equipo', 3)->countAllResults(),
                    'solicitudes_pendientes' => (int) $db->table('solicitudes')->where('estado', 'Pendiente')->countAllResults(),
                    'prestamos_activos'      => (int) $db->table('prestamos')->where('estado', 'Activo')->countAllResults(),
                    'devoluciones_vencidas'  => (int) $db->table('prestamos')->where('estado', 'Activo')->where('fecha_devolucion_estimada <', $hoy)->countAllResults(),
                    'incidencias_abiertas'   => (int) $db->table('incidencias')->whereIn('estado', ['Abierta', 'En seguimiento'])->countAllResults(),
                ];

                return [
                    'rol'                => $usuario['rol'],
                    'indicadores'        => $indicadores,
                    'graficas'           => $this->graficasInstitucionales($db),
                    'actividad_reciente' => $this->actividadOperativa($db),
                ];
            }

            if ($rol === 2) {
                $indicadores = [
                    'solicitudes_pendientes'  => (int) $db->table('solicitudes')->where('estado', 'Pendiente')->countAllResults(),
                    'solicitudes_autorizadas' => (int) $db->table('solicitudes')->where('estado', 'Autorizada')->countAllResults(),
                    'prestamos_activos'       => (int) $db->table('prestamos')->where('estado', 'Activo')->countAllResults(),
                    'proximas_devoluciones'   => (int) $db->table('prestamos')->where('estado', 'Activo')->where('fecha_devolucion_estimada >=', $hoy)->where('fecha_devolucion_estimada <=', $enTres)->countAllResults(),
                    'prestamos_vencidos'      => (int) $db->table('prestamos')->where('estado', 'Activo')->where('fecha_devolucion_estimada <', $hoy)->countAllResults(),
                    'equipos_mantenimiento'   => (int) $db->table('equipos')->where('activo', 1)->where('id_estado_equipo', 3)->countAllResults(),
                    'incidencias_abiertas'    => (int) $db->table('incidencias')->whereIn('estado', ['Abierta', 'En seguimiento'])->countAllResults(),
                ];

                return [
                    'rol'                => $usuario['rol'],
                    'indicadores'        => $indicadores,
                    'graficas'           => $this->graficasInstitucionales($db),
                    'actividad_reciente' => $this->actividadOperativa($db),
                ];
            }

            // Alumno (3) y Docente (4): únicamente métricas y actividad propia
            $indicadores = [
                'solicitudes_pendientes'  => (int) $db->table('solicitudes')->where('id_usuario', $uid)->where('estado', 'Pendiente')->countAllResults(),
                'solicitudes_autorizadas' => (int) $db->table('solicitudes')->where('id_usuario', $uid)->where('estado', 'Autorizada')->countAllResults(),
                'solicitudes_rechazadas'  => (int) $db->table('solicitudes')->where('id_usuario', $uid)->where('estado', 'Rechazada')->countAllResults(),
                'prestamos_activos'       => (int) $db->table('prestamos p')
                    ->join('solicitudes s', 's.id_solicitud = p.id_solicitud')
                    ->where('s.id_usuario', $uid)
                    ->where('p.estado', 'Activo')
                    ->countAllResults(),
                'proximas_devoluciones'   => (int) $db->table('prestamos p')
                    ->join('solicitudes s', 's.id_solicitud = p.id_solicitud')
                    ->where('s.id_usuario', $uid)
                    ->where('p.estado', 'Activo')
                    ->where('p.fecha_devolucion_estimada <=', $enTres)
                    ->countAllResults(),
            ];

            $actividad = $db->query(
                "SELECT
                    s.folio,
                    s.motivo AS descripcion,
                    s.estado,
                    s.fecha_solicitud AS fecha
                 FROM solicitudes s
                 WHERE s.id_usuario = ?
                 ORDER BY s.fecha_solicitud DESC
                 LIMIT 10",
                [$uid]
            )->getResultArray();

            return [
                'rol'                => $usuario['rol'],
                'indicadores'        => $indicadores,
                'graficas'           => [],
                'actividad_reciente' => $actividad,
            ];
        });
    }

    private function graficasInstitucionales($db): array
    {
        $equiposEstado = $db->query(
            "SELECT
                es.nombre_estado AS nombre,
                COUNT(e.id_equipo) AS total
             FROM estados_equipo es
             LEFT JOIN equipos e
               ON e.id_estado_equipo = es.id_estado_equipo
              AND e.activo = 1
             GROUP BY es.id_estado_equipo, es.nombre_estado
             ORDER BY es.id_estado_equipo"
        )->getResultArray();

        $prestamosPeriodo = $db->query(
            "SELECT
                DATE_FORMAT(p.fecha_entrega, '%Y-%m') AS nombre,
                COUNT(*) AS total
             FROM prestamos p
             GROUP BY DATE_FORMAT(p.fecha_entrega, '%Y-%m')
             ORDER BY nombre ASC
             LIMIT 12"
        )->getResultArray();

        $categoriasSolicitadas = $db->query(
            "SELECT
                c.nombre_categoria AS nombre,
                COUNT(ds.id_detalle_solicitud) AS total
             FROM detalle_solicitud ds
             JOIN equipos e ON e.id_equipo = ds.id_equipo
             JOIN categorias_equipo c ON c.id_categoria = e.id_categoria
             GROUP BY c.id_categoria, c.nombre_categoria
             ORDER BY total DESC
             LIMIT 7"
        )->getResultArray();

        $incidenciasTipo = $db->query(
            "SELECT
                t.nombre_tipo AS nombre,
                COUNT(i.id_incidencia) AS total
             FROM tipos_incidencia t
             LEFT JOIN incidencias i ON i.id_tipo_incidencia = t.id_tipo_incidencia
             GROUP BY t.id_tipo_incidencia, t.nombre_tipo
             HAVING total > 0
             ORDER BY total DESC"
        )->getResultArray();

        $solicitudesEstado = $db->query(
            "SELECT
                s.estado AS nombre,
                COUNT(*) AS total
             FROM solicitudes s
             GROUP BY s.estado
             ORDER BY total DESC"
        )->getResultArray();

        return [
            'equipos_por_estado'         => $equiposEstado,
            'prestamos_por_periodo'      => $prestamosPeriodo,
            'equipos_mas_solicitados'    => $categoriasSolicitadas,
            'categorias_mas_solicitadas' => $categoriasSolicitadas,
            'incidencias_por_tipo'       => $incidenciasTipo,
            'solicitudes_por_estado'     => $solicitudesEstado,
        ];
    }

    private function actividadOperativa($db): array
    {
        return $db->query(
            "SELECT
                s.folio,
                CONCAT(u.nombre, ' ', u.apellidos, ' · ', s.motivo) AS descripcion,
                s.estado,
                s.fecha_solicitud AS fecha
             FROM solicitudes s
             JOIN usuarios u ON u.id_usuario = s.id_usuario
             ORDER BY s.fecha_solicitud DESC
             LIMIT 10"
        )->getResultArray();
    }
}
