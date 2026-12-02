<?php

namespace App\Controllers;

use App\Models\AlumnoModel;
use App\Models\DocenteModel;
use App\Services\AdministracionService;
use App\Services\OperacionException;

class PersonaController extends ApiController
{
    public function index($tipo)
    {
        return $this->ejecutar(function () use ($tipo) {
            if ($tipo === 'alumnos') {
                return (new AlumnoModel())
                    ->select("alumnos.*, u.nombre, u.apellidos, u.usuario, CONCAT(u.nombre, ' ', u.apellidos) AS nombre_completo, c.nombre_carrera, c.clave_carrera")
                    ->join('usuarios u', 'u.id_usuario = alumnos.id_usuario')
                    ->join('carreras c', 'c.id_carrera = alumnos.id_carrera')
                    ->orderBy('alumnos.id_alumno', 'DESC')
                    ->findAll();
            }

            return (new DocenteModel())
                ->select("docentes.*, u.nombre, u.apellidos, u.usuario, CONCAT(u.nombre, ' ', u.apellidos) AS nombre_completo")
                ->join('usuarios u', 'u.id_usuario = docentes.id_usuario')
                ->orderBy('docentes.id_docente', 'DESC')
                ->findAll();
        });
    }

    public function create($tipo)
    {
        return $this->ejecutar(
            fn () => (new AdministracionService())->persona($tipo, $this->datos()),
            201
        );
    }

    public function update($tipo, $id)
    {
        return $this->ejecutar(
            fn () => (new AdministracionService())->persona($tipo, $this->datos(), (int) $id)
        );
    }

    public function createGenerico()
    {
        return $this->ejecutar(function () {
            $datos = $this->datos();
            $tipo  = match (strtolower((string) ($datos['tipo'] ?? ''))) {
                'alumno', 'alumnos'   => 'alumnos',
                'docente', 'docentes' => 'docentes',
                default => throw new OperacionException('Indica un tipo válido (alumno o docente)', 422),
            };

            return (new AdministracionService())->persona($tipo, $datos);
        }, 201);
    }
}
