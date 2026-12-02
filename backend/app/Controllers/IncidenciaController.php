<?php

namespace App\Controllers;

use App\Models\IncidenciaModel;
use App\Services\SeguimientoService;

class IncidenciaController extends ApiController
{
    public function index()
    {
        return $this->ejecutar(fn () => (new IncidenciaModel())
            ->select('incidencias.*, e.nombre AS equipo, e.numero_inventario, t.nombre_tipo AS tipo, t.nombre_tipo, s.folio')
            ->join('equipos e', 'e.id_equipo = incidencias.id_equipo')
            ->join('tipos_incidencia t', 't.id_tipo_incidencia = incidencias.id_tipo_incidencia')
            ->join('prestamos p', 'p.id_prestamo = incidencias.id_prestamo')
            ->join('solicitudes s', 's.id_solicitud = p.id_solicitud')
            ->orderBy('incidencias.id_incidencia', 'DESC')
            ->findAll());
    }

    public function create()
    {
        return $this->ejecutar(
            fn () => (new SeguimientoService())->incidencia($this->datos(), $this->usuario()),
            201
        );
    }

    public function update($id)
    {
        return $this->ejecutar(
            fn () => (new SeguimientoService())->incidencia($this->datos(), $this->usuario(), (int) $id)
        );
    }
}
