<?php

namespace App\Controllers;

use App\Models\SancionModel;
use App\Services\SeguimientoService;

class SancionController extends ApiController
{
    public function index()
    {
        return $this->ejecutar(function () {
            $m = (new SancionModel())
                ->select("sanciones.*, u.nombre, u.apellidos, CONCAT(u.nombre, ' ', u.apellidos) AS usuario, u.usuario AS nombre_usuario, s.folio, e.nombre AS equipo")
                ->join('usuarios u', 'u.id_usuario = sanciones.id_usuario')
                ->join('prestamos p', 'p.id_prestamo = sanciones.id_prestamo')
                ->join('solicitudes s', 's.id_solicitud = p.id_solicitud')
                ->join('equipos e', 'e.id_equipo = p.id_equipo');

            if ((int) $this->usuario()['id_rol'] > 2) {
                $m->where('sanciones.id_usuario', $this->usuario()['id_usuario']);
            }

            return $m->orderBy('sanciones.id_sancion', 'DESC')->findAll();
        });
    }

    public function create()
    {
        return $this->ejecutar(
            fn () => (new SeguimientoService())->sancion($this->datos(), $this->usuario()),
            201
        );
    }
}
