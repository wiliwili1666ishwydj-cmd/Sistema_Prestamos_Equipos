<?php

namespace App\Controllers;

use App\Models\CarreraModel;
use App\Models\CategoriaEquipoModel;
use App\Models\EstadoEquipoModel;
use App\Models\MarcaModel;
use App\Models\RolModel;
use App\Models\TipoIncidenciaModel;
use App\Services\OperacionException;
use App\Services\Validacion;

class CatalogoController extends ApiController
{
    protected function modelo(string $tipo)
    {
        return match ($tipo) {
            'carreras'   => new CarreraModel(),
            'categorias' => new CategoriaEquipoModel(),
            'marcas'     => new MarcaModel(),
            default      => throw new OperacionException('Catálogo desconocido', 404),
        };
    }

    protected function campos(string $tipo): array
    {
        return match ($tipo) {
            'carreras'   => ['id_carrera', 'nombre_carrera', 100],
            'categorias' => ['id_categoria', 'nombre_categoria', 60],
            'marcas'     => ['id_marca', 'nombre_marca', 60],
        };
    }

    public function todos()
    {
        return $this->ejecutar(fn () => [
            'roles'            => (new RolModel())->orderBy('id_rol', 'ASC')->findAll(),
            'carreras'         => (new CarreraModel())->orderBy('nombre_carrera', 'ASC')->findAll(),
            'categorias'       => (new CategoriaEquipoModel())->orderBy('nombre_categoria', 'ASC')->findAll(),
            'marcas'           => (new MarcaModel())->orderBy('nombre_marca', 'ASC')->findAll(),
            'estados'          => (new EstadoEquipoModel())->orderBy('id_estado_equipo', 'ASC')->findAll(),
            'tipos_incidencia' => (new TipoIncidenciaModel())->orderBy('id_tipo_incidencia', 'ASC')->findAll(),
        ]);
    }

    public function index($tipo)
    {
        return $this->ejecutar(fn () => $this->modelo($tipo)->findAll());
    }

    public function create($tipo)
    {
        return $this->guardar($tipo, null);
    }

    public function update($tipo, $id)
    {
        return $this->guardar($tipo, (int) $id);
    }

    public function createGenerico()
    {
        $datos = $this->datos();
        $tipo  = match (strtolower((string) ($datos['tipo'] ?? ''))) {
            'categoria', 'categorias' => 'categorias',
            'marca', 'marcas'         => 'marcas',
            'carrera', 'carreras'     => 'carreras',
            default => '',
        };
        if ($tipo === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Tipo de catálogo no válido',
                'errors'  => ['tipo' => 'Usa categoria, marca o carrera.'],
            ]);
        }

        return $this->guardar($tipo, null);
    }

    protected function guardar(string $tipo, ?int $id)
    {
        return $this->ejecutar(function () use ($tipo, $id) {
            $m = $this->modelo($tipo);
            [$pk, $nombre, $maxLen] = $this->campos($tipo);

            $d = $this->datos();
            if (isset($d['nombre']) && !isset($d[$nombre])) {
                $d[$nombre] = $d['nombre'];
            }

            $rules = [$nombre => "required|max_length[{$maxLen}]"];
            $rules += $tipo === 'carreras'
                ? ['clave_carrera' => 'required|max_length[20]']
                : ['descripcion' => 'permit_empty|max_length[150]'];

            $d = Validacion::campos($d, $rules);

            if ($id && !$m->find($id)) {
                throw new OperacionException('Registro inexistente', 404);
            }

            $q = $this->modelo($tipo)->where($nombre, $d[$nombre]);
            if ($id) {
                $q->where($pk . ' !=', $id);
            }
            if ($q->first()) {
                throw new OperacionException('Nombre duplicado', 409, [$nombre => 'Ya existe un registro con ese nombre.']);
            }

            if ($tipo === 'carreras') {
                $qClave = (new CarreraModel())->where('clave_carrera', $d['clave_carrera']);
                if ($id) {
                    $qClave->where('id_carrera !=', $id);
                }
                if ($qClave->first()) {
                    throw new OperacionException('Clave de carrera duplicada', 409, ['clave_carrera' => 'Ya existe una carrera con esa clave.']);
                }
            }

            if ($id) {
                $m->update($id, $d);
            } else {
                $id = (int) $m->insert($d);
            }

            return $m->find($id);
        }, $id ? 200 : 201);
    }

    public function delete($tipo, $id)
    {
        return $this->ejecutar(function () use ($tipo, $id) {
            $m = $this->modelo($tipo);
            if (!$m->find($id)) {
                throw new OperacionException('Registro inexistente', 404);
            }
            try {
                $m->delete($id);
            } catch (\Throwable $e) {
                throw new OperacionException('No se puede eliminar: existen registros relacionados', 409);
            }

            return null;
        });
    }
}
