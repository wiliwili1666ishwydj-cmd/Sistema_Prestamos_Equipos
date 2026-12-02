<?php

namespace App\Services;

use App\Models\DetalleSolicitudModel;
use App\Models\DevolucionModel;
use App\Models\EquipoModel;
use App\Models\IncidenciaModel;
use App\Models\MantenimientoModel;
use App\Models\PrestamoModel;
use App\Models\SolicitudModel;
use App\Models\UsuarioModel;

class PrestamoService
{
    public function transaccion(callable $fn): mixed
    {
        $db = db_connect();
        $db->transBegin();
        try {
            $r = $fn();
            if (!$db->transStatus()) {
                throw new OperacionException('Conflicto de datos. No se realizaron cambios.', 409);
            }
            $db->transCommit();

            return $r;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    public function bloquearEquipo(int $id): array
    {
        $e = db_connect()->query('SELECT * FROM equipos WHERE id_equipo = ? FOR UPDATE', [$id])->getRowArray();
        if (!$e) {
            throw new OperacionException('Equipo inexistente', 404);
        }

        return $e;
    }

    public function disponible(int $equipo, string $inicio, string $fin, int $excluir = 0): bool
    {
        $e = (new EquipoModel())->find($equipo);
        if (!$e || !$e['activo'] || (int) $e['id_estado_equipo'] !== 1) {
            return false;
        }

        if ((new PrestamoModel())->where('id_equipo', $equipo)->whereIn('estado', ['Activo', 'Perdido'])->first()) {
            return false;
        }

        $q = (new SolicitudModel())
            ->select('solicitudes.id_solicitud')
            ->join('detalle_solicitud d', 'd.id_solicitud = solicitudes.id_solicitud')
            ->where('d.id_equipo', $equipo)
            ->where('solicitudes.estado', 'Autorizada')
            ->where('solicitudes.id_solicitud !=', $excluir)
            ->where('fecha_requerida <=', substr($fin, 0, 10))
            ->where('fecha_devolucion_estimada >=', substr($inicio, 0, 10));

        return !$q->first();
    }

    public function solicitar(array $d, array $actor): array
    {
        if (isset($d['fecha_requerida'])) {
            $d['fecha_requerida'] = substr((string) $d['fecha_requerida'], 0, 10);
        }
        if (isset($d['fecha_devolucion_estimada'])) {
            $d['fecha_devolucion_estimada'] = substr((string) $d['fecha_devolucion_estimada'], 0, 10);
        }

        Validacion::campos($d, [
            'motivo'                    => 'required|max_length[250]',
            'fecha_requerida'           => 'required|valid_date[Y-m-d]',
            'fecha_devolucion_estimada' => 'required|valid_date[Y-m-d]',
        ]);
        Validacion::fechas($d['fecha_requerida'], $d['fecha_devolucion_estimada']);

        if ($d['fecha_requerida'] < date('Y-m-d')) {
            throw new OperacionException('La fecha requerida no puede estar en el pasado', 422, [
                'fecha_requerida' => 'Selecciona hoy o una fecha posterior.',
            ]);
        }

        $ids = $d['equipos'] ?? [];
        if (!is_array($ids) || !count($ids) || count($ids) > 60) {
            throw new OperacionException('Selecciona al menos un equipo', 422, ['equipos' => 'Selección requerida']);
        }

        foreach ($ids as $id) {
            if (!filter_var($id, FILTER_VALIDATE_INT) || $id < 1) {
                throw new OperacionException('Equipo inválido', 422);
            }
        }

        $ids = array_map('intval', $ids);
        if (count($ids) !== count(array_unique($ids))) {
            throw new OperacionException('No repitas equipos en una solicitud', 422);
        }

        sort($ids);
        $uid = (int) $actor['id_rol'] === 1
            ? (int) (!empty($d['id_usuario']) ? $d['id_usuario'] : $actor['id_usuario'])
            : (int) $actor['id_usuario'];

        $u = (new UsuarioModel())->find($uid);
        if (!$u || !$u['activo'] || !in_array((int) $u['id_rol'], [1, 3, 4], true)) {
            throw new OperacionException('Solicitante no autorizado', 422);
        }

        return $this->transaccion(function () use ($ids, $d, $actor, $uid) {
            foreach ($ids as $id) {
                $this->bloquearEquipo($id);
                if (!$this->disponible($id, $d['fecha_requerida'], $d['fecha_devolucion_estimada'])) {
                    throw new OperacionException('Equipo no disponible para el periodo solicitado', 409);
                }
            }

            $m  = new SolicitudModel();
            $id = $m->insert([
                'id_usuario'                => $uid,
                'id_usuario_registro'       => $actor['id_usuario'],
                'folio'                     => 'SOL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4))),
                'fecha_solicitud'           => date('Y-m-d H:i:s'),
                'fecha_requerida'           => $d['fecha_requerida'],
                'fecha_devolucion_estimada' => $d['fecha_devolucion_estimada'],
                'motivo'                    => $d['motivo'],
                'estado'                    => 'Pendiente',
            ]);

            foreach ($ids as $equipo) {
                (new DetalleSolicitudModel())->insert([
                    'id_solicitud' => $id,
                    'id_equipo'    => $equipo,
                ]);
            }

            return $m->find($id);
        });
    }

    public function resolver(array $d, array $actor): array
    {
        Validacion::campos($d, [
            'id_solicitud'  => 'required|is_natural_no_zero',
            'decision'      => 'required|in_list[Autorizada,Rechazada]',
            'observaciones' => 'permit_empty|max_length[250]',
        ]);

        if ($d['decision'] === 'Rechazada' && trim((string) ($d['observaciones'] ?? '')) === '') {
            throw new OperacionException('Indica el motivo de rechazo', 422, [
                'observaciones' => 'El motivo de rechazo es obligatorio.',
            ]);
        }

        return $this->transaccion(function () use ($d, $actor) {
            $s = db_connect()->query('SELECT * FROM solicitudes WHERE id_solicitud = ? FOR UPDATE', [$d['id_solicitud']])->getRowArray();
            if (!$s) {
                throw new OperacionException('Solicitud inexistente', 404);
            }
            if ($s['estado'] !== 'Pendiente') {
                throw new OperacionException('Solicitud ya atendida', 409);
            }

            $u = (new UsuarioModel())->find($s['id_usuario']);
            if (!$u || !$u['activo']) {
                throw new OperacionException('Solicitante inactivo', 409);
            }

            if ($d['decision'] === 'Autorizada') {
                $det = (new DetalleSolicitudModel())
                    ->where('id_solicitud', $s['id_solicitud'])
                    ->orderBy('id_equipo')
                    ->findAll();

                foreach ($det as $row) {
                    $this->bloquearEquipo((int) $row['id_equipo']);
                    if (!$this->disponible((int) $row['id_equipo'], $s['fecha_requerida'], $s['fecha_devolucion_estimada'], (int) $s['id_solicitud'])) {
                        throw new OperacionException('Conflicto de disponibilidad o reserva', 409);
                    }
                }
            }

            $m = new SolicitudModel();
            $m->update($s['id_solicitud'], [
                'estado'              => $d['decision'],
                'observaciones'       => $d['observaciones'] ?? null,
                'id_usuario_resuelve' => $actor['id_usuario'],
                'fecha_resolucion'    => date('Y-m-d H:i:s'),
            ]);

            return $m->find($s['id_solicitud']);
        });
    }

    public function entregar(array $d, array $actor): array
    {
        Validacion::campos($d, [
            'id_solicitud'      => 'required|is_natural_no_zero',
            'condicion_entrega' => 'required|max_length[200]',
        ]);

        return $this->transaccion(function () use ($d, $actor) {
            $s = db_connect()->query('SELECT * FROM solicitudes WHERE id_solicitud = ? FOR UPDATE', [$d['id_solicitud']])->getRowArray();
            if (!$s) {
                throw new OperacionException('Solicitud inexistente', 404);
            }
            if ($s['estado'] !== 'Autorizada') {
                throw new OperacionException('Solicitud no autorizada o ya entregada', 409);
            }

            $u = (new UsuarioModel())->find($s['id_usuario']);
            if (!$u || !$u['activo']) {
                throw new OperacionException('Solicitante inactivo', 409);
            }

            $hoy         = date('Y-m-d');
            $fechaFin    = substr((string) $s['fecha_devolucion_estimada'], 0, 10);
            $fechaInicio = substr((string) $s['fecha_requerida'], 0, 10);
            if ($hoy > $fechaFin) {
                throw new OperacionException('La fecha estimada de devolución ya venció', 409);
            }

            $rangoInicio = $hoy < $fechaInicio ? $hoy : $fechaInicio;
            $det         = (new DetalleSolicitudModel())
                ->where('id_solicitud', $s['id_solicitud'])
                ->orderBy('id_equipo')
                ->findAll();

            $result = [];
            foreach ($det as $row) {
                $id = (int) $row['id_equipo'];
                $this->bloquearEquipo($id);

                if ((new PrestamoModel())->where('id_solicitud', $s['id_solicitud'])->where('id_equipo', $id)->first()) {
                    throw new OperacionException('El equipo ya fue entregado para esta solicitud', 409);
                }

                if (!$this->disponible($id, $rangoInicio, $fechaFin, (int) $s['id_solicitud'])) {
                    throw new OperacionException('Equipo no disponible', 409);
                }

                $m   = new PrestamoModel();
                $pid = $m->insert([
                    'id_solicitud'              => $s['id_solicitud'],
                    'id_equipo'                 => $id,
                    'id_usuario_entrega'        => $actor['id_usuario'],
                    'fecha_entrega'             => $hoy,
                    'hora_entrega'              => date('H:i:s'),
                    'fecha_devolucion_estimada' => $fechaFin,
                    'condicion_entrega'         => $d['condicion_entrega'],
                    'estado'                    => 'Activo',
                ]);
                (new EquipoModel())->update($id, ['id_estado_equipo' => 2]);
                $result[] = $m->find($pid);
            }

            (new SolicitudModel())->update($s['id_solicitud'], ['estado' => 'Atendida']);

            return $result;
        });
    }

    public function devolver(array $d, array $actor): array
    {
        Validacion::campos($d, [
            'id_prestamo'          => 'required|is_natural_no_zero',
            'id_equipo'            => 'required|is_natural_no_zero',
            'condicion_devolucion' => 'required|max_length[200]',
            'accesorios_devueltos' => 'required|max_length[200]',
            'observaciones'        => 'permit_empty|max_length[250]',
            'resultado'            => 'required|in_list[Bueno,Danado,Perdido]',
        ]);

        return $this->transaccion(function () use ($d, $actor) {
            $p = db_connect()->query('SELECT * FROM prestamos WHERE id_prestamo = ? FOR UPDATE', [$d['id_prestamo']])->getRowArray();
            if (!$p) {
                throw new OperacionException('Préstamo inexistente', 404);
            }
            if ((int) $p['id_equipo'] !== (int) $d['id_equipo']) {
                throw new OperacionException('El equipo no corresponde al préstamo', 422);
            }
            if ($p['estado'] !== 'Activo') {
                throw new OperacionException('Equipo ya devuelto o préstamo no activo', 409);
            }

            $this->bloquearEquipo((int) $p['id_equipo']);

            if ($d['resultado'] === 'Perdido') {
                $this->incidenciaAutomatica($p, 3, 'Pérdida reportada: ' . $d['condicion_devolucion'], $actor);
                (new EquipoModel())->update($p['id_equipo'], ['id_estado_equipo' => 4]);
                (new PrestamoModel())->update($p['id_prestamo'], ['estado' => 'Perdido']);

                return [
                    'id_prestamo'       => $p['id_prestamo'],
                    'estado'            => 'Perdido',
                    'estado_equipo'     => 'Fuera de servicio',
                    'devolucion_fisica' => false,
                ];
            }

            if ((new DevolucionModel())->where('id_prestamo', $p['id_prestamo'])->first()) {
                throw new OperacionException('Equipo ya devuelto', 409);
            }

            $m  = new DevolucionModel();
            $id = $m->insert([
                'id_prestamo'          => $p['id_prestamo'],
                'id_equipo'            => $p['id_equipo'],
                'id_usuario_recepcion' => $actor['id_usuario'],
                'fecha_devolucion'     => date('Y-m-d'),
                'hora_devolucion'      => date('H:i:s'),
                'condicion_devolucion' => $d['condicion_devolucion'],
                'accesorios_devueltos' => $d['accesorios_devueltos'],
                'observaciones'        => $d['observaciones'] ?? null,
            ]);
            (new PrestamoModel())->update($p['id_prestamo'], ['estado' => 'Finalizado']);

            if (date('Y-m-d') > substr((string) $p['fecha_devolucion_estimada'], 0, 10)) {
                $this->incidenciaAutomatica($p, 4, 'Devolución posterior a la fecha estimada', $actor);
            }

            $danado = $d['resultado'] === 'Danado';
            if ($danado) {
                $this->incidenciaAutomatica($p, 1, $d['condicion_devolucion'], $actor);
            }

            if (!empty($d['accesorios_faltantes'])) {
                $this->incidenciaAutomatica($p, 5, 'Accesorios faltantes: ' . $d['accesorios_devueltos'], $actor);
                $danado = true;
            }

            $abiertas = (new IncidenciaModel())
                ->where('id_equipo', $p['id_equipo'])
                ->whereIn('id_tipo_incidencia', [1, 2, 3, 5])
                ->where('estado !=', 'Resuelta')
                ->countAllResults();

            $danado = $danado || $abiertas > 0;
            if ($danado && !(new MantenimientoModel())->where('id_equipo', $p['id_equipo'])->where('estado', 'En proceso')->first()) {
                (new MantenimientoModel())->insert([
                    'id_equipo'            => $p['id_equipo'],
                    'id_usuario_registro'  => $actor['id_usuario'],
                    'responsable'          => $actor['nombre'] . ' ' . ($actor['apellidos'] ?? ''),
                    'fecha_inicio'         => date('Y-m-d'),
                    'descripcion_problema' => $d['condicion_devolucion'],
                    'estado'               => 'En proceso',
                ]);
            }

            (new EquipoModel())->update($p['id_equipo'], ['id_estado_equipo' => $danado ? 3 : 1]);

            $dev                  = $m->find($id);
            $dev['estado_equipo'] = $danado ? 'Mantenimiento' : 'Disponible';

            return $dev;
        });
    }

    public function incidenciaAutomatica(array $p, int $tipo, string $texto, array $actor): void
    {
        $m = new IncidenciaModel();
        if ($m->where('id_prestamo', $p['id_prestamo'])->where('id_tipo_incidencia', $tipo)->first()) {
            return;
        }
        $m->insert([
            'id_prestamo'         => $p['id_prestamo'],
            'id_equipo'           => $p['id_equipo'],
            'id_tipo_incidencia'  => $tipo,
            'descripcion'         => mb_substr($texto, 0, 250),
            'fecha_incidencia'    => date('Y-m-d H:i:s'),
            'id_usuario_registro' => $actor['id_usuario'],
            'estado'              => 'Abierta',
        ]);
    }
}
