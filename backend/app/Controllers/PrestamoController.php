<?php

namespace App\Controllers;

use App\Models\PrestamoModel;
use App\Services\PrestamoService;

class PrestamoController extends ApiController
{
    public function index()
    {
        return $this->ejecutar(function () {
            $m = (new PrestamoModel())
                ->select("prestamos.*, s.folio, s.id_usuario, u.nombre, u.apellidos, CONCAT(u.nombre, ' ', u.apellidos) AS solicitante, e.nombre AS equipo, e.numero_inventario")
                ->join('solicitudes s', 's.id_solicitud = prestamos.id_solicitud')
                ->join('usuarios u', 'u.id_usuario = s.id_usuario')
                ->join('equipos e', 'e.id_equipo = prestamos.id_equipo');

            if ((int) $this->usuario()['id_rol'] > 2) {
                $m->where('s.id_usuario', $this->usuario()['id_usuario']);
            } elseif ($idUsuario = (int) $this->request->getGet('id_usuario')) {
                $m->where('s.id_usuario', $idUsuario);
            }

            if ($idEquipo = (int) $this->request->getGet('id_equipo')) {
                $m->where('prestamos.id_equipo', $idEquipo);
            }

            return $m->orderBy('prestamos.id_prestamo', 'DESC')->findAll();
        });
    }

    public function create()
    {
        return $this->ejecutar(
            fn () => (new PrestamoService())->entregar($this->datos(), $this->usuario()),
            201
        );
    }
}
