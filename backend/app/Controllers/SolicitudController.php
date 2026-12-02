<?php

namespace App\Controllers;

use App\Models\DetalleSolicitudModel;
use App\Models\SolicitudModel;
use App\Services\OperacionException;
use App\Services\PrestamoService;

class SolicitudController extends ApiController
{
    private function consulta()
    {
        $m = (new SolicitudModel())
            ->select("solicitudes.*, u.nombre, u.apellidos, u.usuario, CONCAT(u.nombre, ' ', u.apellidos) AS solicitante")
            ->join('usuarios u', 'u.id_usuario = solicitudes.id_usuario');

        if ((int) $this->usuario()['id_rol'] > 2) {
            $m->where('solicitudes.id_usuario', $this->usuario()['id_usuario']);
        }

        return $m;
    }

    public function index()
    {
        return $this->ejecutar(function () {
            $m = $this->consulta();
            $idEquipo = (int) $this->request->getGet('id_equipo');
            if ($idEquipo > 0) {
                $m->join('detalle_solicitud ds', 'ds.id_solicitud = solicitudes.id_solicitud')
                    ->where('ds.id_equipo', $idEquipo);
            }

            return $m->orderBy('solicitudes.id_solicitud', 'DESC')->findAll();
        });
    }

    public function show($id)
    {
        return $this->ejecutar(function () use ($id) {
            $s = $this->consulta()->find($id);
            if (!$s) {
                throw new OperacionException('Solicitud no accesible', 403);
            }

            $s['equipos'] = (new DetalleSolicitudModel())
                ->select('detalle_solicitud.*, e.nombre, e.numero_inventario, e.id_estado_equipo, es.nombre_estado AS estado_equipo')
                ->join('equipos e', 'e.id_equipo = detalle_solicitud.id_equipo')
                ->join('estados_equipo es', 'es.id_estado_equipo = e.id_estado_equipo')
                ->where('detalle_solicitud.id_solicitud', $id)
                ->findAll();

            $servicio = new PrestamoService();
            foreach ($s['equipos'] as &$e) {
                $e['disponible_periodo'] = $servicio->disponible(
                    (int) $e['id_equipo'],
                    $s['fecha_requerida'],
                    $s['fecha_devolucion_estimada'],
                    (int) $id
                );
            }

            return $s;
        });
    }

    public function create()
    {
        return $this->ejecutar(
            fn () => (new PrestamoService())->solicitar($this->datos(), $this->usuario()),
            201
        );
    }

    public function estado()
    {
        return $this->ejecutar(
            fn () => (new PrestamoService())->resolver($this->datos(), $this->usuario())
        );
    }
}
