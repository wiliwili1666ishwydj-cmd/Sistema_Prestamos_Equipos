<?php

namespace App\Models;

use App\Services\OperacionException;
use App\Services\Validacion;

class ReporteModel
{
    public const TIPOS = [
        'inventario'     => 'Inventario general de equipos',
        'solicitudes'    => 'Solicitudes de préstamo',
        'prestamos'      => 'Préstamos de equipo',
        'devoluciones'   => 'Devoluciones registradas',
        'incidencias'    => 'Incidencias reportadas',
        'sanciones'      => 'Sanciones registradas',
        'mantenimientos' => 'Mantenimientos de equipos',
    ];

    public function consultar(array $filtros): array
    {
        $tipo = trim((string) ($filtros['tipo'] ?? 'inventario'));
        if (!array_key_exists($tipo, self::TIPOS)) {
            throw new OperacionException('Tipo de reporte no válido', 422, ['tipo' => 'Selecciona un tipo de reporte permitido.']);
        }

        $inicio = trim((string) ($filtros['fecha_inicio'] ?? ''));
        $fin    = trim((string) ($filtros['fecha_fin'] ?? ''));

        if ($inicio !== '' && $fin !== '') {
            Validacion::fechas($inicio, $fin);
        } elseif ($inicio !== '') {
            Validacion::fechas($inicio, $inicio);
        } elseif ($fin !== '') {
            Validacion::fechas($fin, $fin);
        }

        $idUsuario   = !empty($filtros['id_usuario']) ? (int) $filtros['id_usuario'] : null;
        $idEquipo    = !empty($filtros['id_equipo']) ? (int) $filtros['id_equipo'] : null;
        $idCategoria = !empty($filtros['id_categoria']) ? (int) $filtros['id_categoria'] : null;
        $estado      = trim((string) ($filtros['estado'] ?? ''));

        $db = db_connect();

        $registros = match ($tipo) {
            'inventario'     => $this->reporteInventario($db, $inicio, $fin, $idEquipo, $idCategoria, $estado),
            'solicitudes'    => $this->reporteSolicitudes($db, $inicio, $fin, $idUsuario, $idEquipo, $idCategoria, $estado),
            'prestamos'      => $this->reportePrestamos($db, $inicio, $fin, $idUsuario, $idEquipo, $idCategoria, $estado),
            'devoluciones'   => $this->reporteDevoluciones($db, $inicio, $fin, $idUsuario, $idEquipo, $idCategoria),
            'incidencias'    => $this->reporteIncidencias($db, $inicio, $fin, $idUsuario, $idEquipo, $idCategoria, $estado),
            'sanciones'      => $this->reporteSanciones($db, $inicio, $fin, $idUsuario, $idEquipo, $estado),
            'mantenimientos' => $this->reporteMantenimientos($db, $inicio, $fin, $idEquipo, $idCategoria, $estado),
        };

        return [
            'tipo'      => $tipo,
            'titulo'    => self::TIPOS[$tipo],
            'filtros'   => array_filter([
                'fecha_inicio' => $inicio,
                'fecha_fin'    => $fin,
                'id_usuario'   => $idUsuario,
                'id_equipo'    => $idEquipo,
                'id_categoria' => $idCategoria,
                'estado'       => $estado,
            ], static fn ($v) => $v !== null && $v !== ''),
            'registros' => $registros,
            'total'     => count($registros),
        ];
    }

    private function reporteInventario($db, string $inicio, string $fin, ?int $idEquipo, ?int $idCategoria, string $estado): array
    {
        $b = $db->table('equipos e')
            ->select('e.numero_inventario, e.nombre, c.nombre_categoria AS categoria, m.nombre_marca AS marca, e.modelo, e.numero_serie, es.nombre_estado AS estado, e.fecha_registro, IF(e.activo = 1, "Activo", "Baja") AS registro')
            ->join('categorias_equipo c', 'c.id_categoria = e.id_categoria')
            ->join('marcas m', 'm.id_marca = e.id_marca')
            ->join('estados_equipo es', 'es.id_estado_equipo = e.id_estado_equipo');

        if ($inicio !== '') {
            $b->where('e.fecha_registro >=', $inicio);
        }
        if ($fin !== '') {
            $b->where('e.fecha_registro <=', $fin);
        }
        if ($idEquipo) {
            $b->where('e.id_equipo', $idEquipo);
        }
        if ($idCategoria) {
            $b->where('e.id_categoria', $idCategoria);
        }
        if ($estado !== '') {
            $b->like('es.nombre_estado', $estado);
        }

        return $b->orderBy('e.numero_inventario', 'ASC')->get()->getResultArray();
    }

    private function reporteSolicitudes($db, string $inicio, string $fin, ?int $idUsuario, ?int $idEquipo, ?int $idCategoria, string $estado): array
    {
        $b = $db->table('solicitudes s')
            ->select("s.folio, CONCAT(u.nombre, ' ', u.apellidos) AS solicitante, s.fecha_requerida, s.fecha_devolucion_estimada, s.motivo, s.estado, COUNT(DISTINCT ds.id_equipo) AS total_equipos")
            ->join('usuarios u', 'u.id_usuario = s.id_usuario')
            ->join('detalle_solicitud ds', 'ds.id_solicitud = s.id_solicitud', 'left')
            ->join('equipos e', 'e.id_equipo = ds.id_equipo', 'left');

        if ($inicio !== '') {
            $b->where('s.fecha_requerida >=', $inicio);
        }
        if ($fin !== '') {
            $b->where('s.fecha_requerida <=', $fin);
        }
        if ($idUsuario) {
            $b->where('s.id_usuario', $idUsuario);
        }
        if ($idEquipo) {
            $b->where('ds.id_equipo', $idEquipo);
        }
        if ($idCategoria) {
            $b->where('e.id_categoria', $idCategoria);
        }
        if ($estado !== '') {
            $b->like('s.estado', $estado);
        }

        return $b->groupBy('s.id_solicitud')->orderBy('s.id_solicitud', 'DESC')->get()->getResultArray();
    }

    private function reportePrestamos($db, string $inicio, string $fin, ?int $idUsuario, ?int $idEquipo, ?int $idCategoria, string $estado): array
    {
        $hoy = date('Y-m-d');
        $b = $db->table('prestamos p')
            ->select("p.id_prestamo, s.folio, CONCAT(u.nombre, ' ', u.apellidos) AS solicitante, e.numero_inventario, e.nombre AS equipo, c.nombre_categoria AS categoria, p.fecha_entrega, p.fecha_devolucion_estimada, IF(p.estado = 'Activo' AND p.fecha_devolucion_estimada < " . $db->escape($hoy) . ", 'Vencido', p.estado) AS estado")
            ->join('solicitudes s', 's.id_solicitud = p.id_solicitud')
            ->join('usuarios u', 'u.id_usuario = s.id_usuario')
            ->join('equipos e', 'e.id_equipo = p.id_equipo')
            ->join('categorias_equipo c', 'c.id_categoria = e.id_categoria');

        if ($inicio !== '') {
            $b->where('p.fecha_entrega >=', $inicio);
        }
        if ($fin !== '') {
            $b->where('p.fecha_entrega <=', $fin);
        }
        if ($idUsuario) {
            $b->where('s.id_usuario', $idUsuario);
        }
        if ($idEquipo) {
            $b->where('p.id_equipo', $idEquipo);
        }
        if ($idCategoria) {
            $b->where('e.id_categoria', $idCategoria);
        }
        if ($estado !== '') {
            if (stripos($estado, 'vencid') !== false) {
                $b->where('p.estado', 'Activo')->where('p.fecha_devolucion_estimada <', $hoy);
            } else {
                $b->like('p.estado', $estado);
            }
        }

        return $b->orderBy('p.id_prestamo', 'DESC')->get()->getResultArray();
    }

    private function reporteDevoluciones($db, string $inicio, string $fin, ?int $idUsuario, ?int $idEquipo, ?int $idCategoria): array
    {
        $b = $db->table('devoluciones d')
            ->select("d.id_devolucion, s.folio, CONCAT(u.nombre, ' ', u.apellidos) AS solicitante, e.numero_inventario, e.nombre AS equipo, d.fecha_devolucion, d.condicion_devolucion, d.accesorios_devueltos, CONCAT(r.nombre, ' ', r.apellidos) AS recibio")
            ->join('prestamos p', 'p.id_prestamo = d.id_prestamo')
            ->join('solicitudes s', 's.id_solicitud = p.id_solicitud')
            ->join('usuarios u', 'u.id_usuario = s.id_usuario')
            ->join('usuarios r', 'r.id_usuario = d.id_usuario_recepcion')
            ->join('equipos e', 'e.id_equipo = d.id_equipo');

        if ($inicio !== '') {
            $b->where('d.fecha_devolucion >=', $inicio);
        }
        if ($fin !== '') {
            $b->where('d.fecha_devolucion <=', $fin);
        }
        if ($idUsuario) {
            $b->where('s.id_usuario', $idUsuario);
        }
        if ($idEquipo) {
            $b->where('d.id_equipo', $idEquipo);
        }
        if ($idCategoria) {
            $b->where('e.id_categoria', $idCategoria);
        }

        return $b->orderBy('d.id_devolucion', 'DESC')->get()->getResultArray();
    }

    private function reporteIncidencias($db, string $inicio, string $fin, ?int $idUsuario, ?int $idEquipo, ?int $idCategoria, string $estado): array
    {
        $b = $db->table('incidencias i')
            ->select("i.id_incidencia, s.folio, CONCAT(u.nombre, ' ', u.apellidos) AS solicitante, e.numero_inventario, e.nombre AS equipo, t.nombre_tipo AS tipo, DATE(i.fecha_incidencia) AS fecha, i.descripcion, i.estado")
            ->join('prestamos p', 'p.id_prestamo = i.id_prestamo')
            ->join('solicitudes s', 's.id_solicitud = p.id_solicitud')
            ->join('usuarios u', 'u.id_usuario = s.id_usuario')
            ->join('equipos e', 'e.id_equipo = i.id_equipo')
            ->join('tipos_incidencia t', 't.id_tipo_incidencia = i.id_tipo_incidencia');

        if ($inicio !== '') {
            $b->where('DATE(i.fecha_incidencia) >=', $inicio);
        }
        if ($fin !== '') {
            $b->where('DATE(i.fecha_incidencia) <=', $fin);
        }
        if ($idUsuario) {
            $b->where('s.id_usuario', $idUsuario);
        }
        if ($idEquipo) {
            $b->where('i.id_equipo', $idEquipo);
        }
        if ($idCategoria) {
            $b->where('e.id_categoria', $idCategoria);
        }
        if ($estado !== '') {
            $b->like('i.estado', $estado);
        }

        return $b->orderBy('i.id_incidencia', 'DESC')->get()->getResultArray();
    }

    private function reporteSanciones($db, string $inicio, string $fin, ?int $idUsuario, ?int $idEquipo, string $estado): array
    {
        $b = $db->table('sanciones sa')
            ->select("sa.id_sancion, CONCAT(u.nombre, ' ', u.apellidos) AS usuario, s.folio, e.nombre AS equipo, sa.tipo_sancion, sa.motivo, sa.fecha_sancion, sa.estado")
            ->join('usuarios u', 'u.id_usuario = sa.id_usuario')
            ->join('prestamos p', 'p.id_prestamo = sa.id_prestamo')
            ->join('solicitudes s', 's.id_solicitud = p.id_solicitud')
            ->join('equipos e', 'e.id_equipo = p.id_equipo');

        if ($inicio !== '') {
            $b->where('sa.fecha_sancion >=', $inicio);
        }
        if ($fin !== '') {
            $b->where('sa.fecha_sancion <=', $fin);
        }
        if ($idUsuario) {
            $b->where('sa.id_usuario', $idUsuario);
        }
        if ($idEquipo) {
            $b->where('p.id_equipo', $idEquipo);
        }
        if ($estado !== '') {
            $b->like('sa.estado', $estado);
        }

        return $b->orderBy('sa.id_sancion', 'DESC')->get()->getResultArray();
    }

    private function reporteMantenimientos($db, string $inicio, string $fin, ?int $idEquipo, ?int $idCategoria, string $estado): array
    {
        $b = $db->table('mantenimientos m')
            ->select('m.id_mantenimiento, e.numero_inventario, e.nombre AS equipo, c.nombre_categoria AS categoria, m.fecha_inicio, m.fecha_fin, m.descripcion_problema, m.acciones_realizadas, m.responsable, m.estado, m.resultado')
            ->join('equipos e', 'e.id_equipo = m.id_equipo')
            ->join('categorias_equipo c', 'c.id_categoria = e.id_categoria');

        if ($inicio !== '') {
            $b->where('m.fecha_inicio >=', $inicio);
        }
        if ($fin !== '') {
            $b->where('m.fecha_inicio <=', $fin);
        }
        if ($idEquipo) {
            $b->where('m.id_equipo', $idEquipo);
        }
        if ($idCategoria) {
            $b->where('e.id_categoria', $idCategoria);
        }
        if ($estado !== '') {
            $b->like('m.estado', $estado);
        }

        return $b->orderBy('m.id_mantenimiento', 'DESC')->get()->getResultArray();
    }
}
