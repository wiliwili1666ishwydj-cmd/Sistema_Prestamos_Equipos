<?php

namespace App\Services;

use App\Models\EquipoModel;
use App\Models\IncidenciaModel;
use App\Models\MantenimientoModel;
use App\Models\PrestamoModel;
use App\Models\SancionModel;
use App\Models\SolicitudModel;

class SeguimientoService
{
    public function incidencia(array $d, array $actor, ?int $id = null): array
    {
        if ($id) {
            $d = Validacion::campos($d, [
                'estado'        => 'required|in_list[Abierta,En seguimiento,Resuelta]',
                'observaciones' => 'required|max_length[250]',
                'descripcion'   => 'permit_empty|max_length[250]',
            ]);
            $m = new IncidenciaModel();
            $i = $m->find($id);
            if (!$i) {
                throw new OperacionException('Incidencia inexistente', 404);
            }
            if ($d['estado'] === 'Resuelta' && (int) $i['id_tipo_incidencia'] === 3 && (new PrestamoModel())->find($i['id_prestamo'])['estado'] === 'Perdido') {
                throw new OperacionException('La pérdida requiere recuperar el equipo y registrar su devolución antes de resolverla', 409);
            }
            $m->update($id, $d);

            return $m->find($id);
        }

        $d = Validacion::campos($d, [
            'id_prestamo'        => 'required|is_natural_no_zero',
            'id_equipo'          => 'required|is_natural_no_zero',
            'id_tipo_incidencia' => 'required|is_not_unique[tipos_incidencia.id_tipo_incidencia]',
            'descripcion'        => 'required|max_length[250]',
            'gravedad'           => 'permit_empty|max_length[30]',
        ]);

        $s = new PrestamoService();

        return $s->transaccion(function () use ($d, $actor, $s) {
            $p = (new PrestamoModel())->find($d['id_prestamo']);
            if (!$p || (int) $p['id_equipo'] !== (int) $d['id_equipo']) {
                throw new OperacionException('Equipo ajeno al préstamo', 422);
            }

            $s->bloquearEquipo((int) $d['id_equipo']);
            $m                         = new IncidenciaModel();
            $d['id_usuario_registro']  = $actor['id_usuario'];
            $d['fecha_incidencia']     = date('Y-m-d H:i:s');
            $d['estado']               = 'Abierta';
            $id                        = $m->insert($d);

            if ((int) $d['id_tipo_incidencia'] === 3 && $p['estado'] === 'Activo') {
                (new EquipoModel())->update($p['id_equipo'], ['id_estado_equipo' => 4]);
                (new PrestamoModel())->update($p['id_prestamo'], ['estado' => 'Perdido']);
            } elseif (in_array((int) $d['id_tipo_incidencia'], [1, 2, 5], true) && $p['estado'] === 'Finalizado') {
                (new EquipoModel())->update($p['id_equipo'], ['id_estado_equipo' => 3]);
            }

            return $m->find($id);
        });
    }

    public function mantenimiento(array $d, array $actor, ?int $id = null): array
    {
        $s = new PrestamoService();

        return $s->transaccion(function () use ($d, $actor, $id, $s) {
            $m = new MantenimientoModel();
            if (!$id) {
                $d = Validacion::campos($d, [
                    'id_equipo'            => 'required|is_natural_no_zero',
                    'descripcion_problema' => 'required|max_length[250]',
                ]);
                $s->bloquearEquipo((int) $d['id_equipo']);
                if ((new PrestamoModel())->where('id_equipo', $d['id_equipo'])->whereIn('estado', ['Activo', 'Perdido'])->first()) {
                    throw new OperacionException('Recupera físicamente el equipo antes del mantenimiento', 409);
                }
                if ($m->where('id_equipo', $d['id_equipo'])->where('estado', 'En proceso')->first()) {
                    throw new OperacionException('Ya existe mantenimiento activo', 409);
                }
                $d += [
                    'id_usuario_registro' => $actor['id_usuario'],
                    'responsable'         => trim($actor['nombre'] . ' ' . ($actor['apellidos'] ?? '')),
                    'fecha_inicio'        => date('Y-m-d'),
                    'estado'              => 'En proceso',
                ];
                $id = $m->insert($d);
                (new EquipoModel())->update($d['id_equipo'], ['id_estado_equipo' => 3]);

                return $m->find($id);
            }

            $actual = $m->find($id);
            if (!$actual) {
                throw new OperacionException('Mantenimiento inexistente', 404);
            }

            $s->bloquearEquipo((int) $actual['id_equipo']);
            if ($actual['estado'] !== 'En proceso') {
                throw new OperacionException('Mantenimiento ya finalizado', 409);
            }

            $v = Validacion::campos($d, [
                'acciones_realizadas' => 'required|max_length[250]',
                'estado'              => 'required|in_list[En proceso,Finalizado]',
            ]);

            if ($d['estado'] === 'Finalizado') {
                if (!array_key_exists('apto', $d) || !is_bool($d['apto'])) {
                    throw new OperacionException('Confirma si el equipo funciona correctamente', 422);
                }
                if ((new PrestamoModel())->where('id_equipo', $actual['id_equipo'])->whereIn('estado', ['Activo', 'Perdido'])->first()) {
                    throw new OperacionException('El equipo continúa en préstamo', 409);
                }
                if ($d['apto'] && (new IncidenciaModel())->where('id_equipo', $actual['id_equipo'])->whereIn('id_tipo_incidencia', [1, 2, 3, 5])->where('estado !=', 'Resuelta')->first()) {
                    throw new OperacionException('Resuelve las incidencias que inhabilitan el equipo', 409);
                }
                $v['fecha_fin'] = date('Y-m-d');
                $v['resultado'] = $d['apto'] ? 'Apto' : 'No apto';
                (new EquipoModel())->update($actual['id_equipo'], ['id_estado_equipo' => $d['apto'] ? 1 : 4]);
            }

            $m->update($id, $v);

            return $m->find($id);
        });
    }

    public function sancion(array $d, array $actor): array
    {
        $d = Validacion::campos($d, [
            'id_usuario'   => 'required|is_natural_no_zero',
            'id_prestamo'  => 'required|is_natural_no_zero',
            'tipo_sancion' => 'required|max_length[80]',
            'motivo'       => 'required|max_length[150]',
            'descripcion'  => 'permit_empty|max_length[250]',
        ]);

        $p   = (new PrestamoModel())->find($d['id_prestamo']);
        $sol = $p ? (new SolicitudModel())->find($p['id_solicitud']) : null;
        if (!$sol || (int) $sol['id_usuario'] !== (int) $d['id_usuario']) {
            throw new OperacionException('Préstamo no corresponde al usuario', 422);
        }

        return (new PrestamoService())->transaccion(function () use ($d, $actor) {
            db_connect()->query('SELECT id_prestamo FROM prestamos WHERE id_prestamo = ? FOR UPDATE', [$d['id_prestamo']]);
            $m = new SancionModel();
            if ($m->where('id_prestamo', $d['id_prestamo'])->where('tipo_sancion', $d['tipo_sancion'])->where('motivo', $d['motivo'])->first()) {
                throw new OperacionException('Esta sanción ya está registrada', 409);
            }
            $d += [
                'fecha_sancion'       => date('Y-m-d'),
                'id_usuario_registro' => $actor['id_usuario'],
                'estado'              => 'Registrada',
            ];
            $id = $m->insert($d);

            return $m->find($id);
        });
    }
}
