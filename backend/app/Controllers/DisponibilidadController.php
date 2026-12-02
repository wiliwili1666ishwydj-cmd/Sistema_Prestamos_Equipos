<?php

namespace App\Controllers;

use App\Models\EquipoModel;
use App\Models\EstadoEquipoModel;
use App\Services\OperacionException;
use App\Services\PrestamoService;
use App\Services\Validacion;

class DisponibilidadController extends ApiController
{
    public function index()
    {
        return $this->ejecutar(function () {
            $d = $this->request->getGet();

            $inicio = !empty($d['fecha_requerida']) ? substr((string) $d['fecha_requerida'], 0, 10) : date('Y-m-d');
            $fin    = !empty($d['fecha_devolucion_estimada']) ? substr((string) $d['fecha_devolucion_estimada'], 0, 10) : $inicio;
            Validacion::fechas($inicio, $fin);

            $m = (new EquipoModel())
                ->select('equipos.*, c.nombre_categoria, m.nombre_marca, es.nombre_estado AS estado')
                ->join('categorias_equipo c', 'c.id_categoria = equipos.id_categoria')
                ->join('marcas m', 'm.id_marca = equipos.id_marca')
                ->join('estados_equipo es', 'es.id_estado_equipo = equipos.id_estado_equipo')
                ->where('equipos.activo', 1);

            if (!empty($d['id_categoria'])) {
                $m->where('equipos.id_categoria', (int) $d['id_categoria']);
            }
            if (!empty($d['id_marca'])) {
                $m->where('equipos.id_marca', (int) $d['id_marca']);
            }

            if (isset($d['id_estado_equipo']) && $d['id_estado_equipo'] !== '') {
                $estadoId = (int) $d['id_estado_equipo'];
                if (!(new EstadoEquipoModel())->find($estadoId)) {
                    throw new OperacionException('Estado no válido', 422, ['id_estado_equipo' => 'Estado de equipo desconocido.']);
                }
                $m->where('equipos.id_estado_equipo', $estadoId);
            } elseif (!empty($d['estado'])) {
                $mapa = [
                    'disponible'       => 1,
                    'prestado'         => 2,
                    'mantenimiento'    => 3,
                    'fuera de servicio' => 4,
                    'fuera_de_servicio' => 4,
                ];
                $clave = mb_strtolower(trim((string) $d['estado']));
                if (!isset($mapa[$clave])) {
                    throw new OperacionException('Estado no válido', 422, ['estado' => 'Filtro de estado no reconocido.']);
                }
                $m->where('equipos.id_estado_equipo', $mapa[$clave]);
            }

            if (!empty($d['busqueda'])) {
                $busqueda = trim((string) $d['busqueda']);
                $m->groupStart()
                    ->like('equipos.nombre', $busqueda)
                    ->orLike('equipos.numero_inventario', $busqueda)
                    ->orLike('equipos.modelo', $busqueda)
                    ->groupEnd();
            }

            $rows     = $m->orderBy('equipos.id_equipo', 'ASC')->findAll();
            $servicio = new PrestamoService();
            foreach ($rows as &$e) {
                $e['disponible_periodo'] = $servicio->disponible((int) $e['id_equipo'], $inicio, $fin);
                $e['reservado']          = ((int) $e['id_estado_equipo'] === 1 && !$e['disponible_periodo']);
            }

            return $rows;
        });
    }
}
