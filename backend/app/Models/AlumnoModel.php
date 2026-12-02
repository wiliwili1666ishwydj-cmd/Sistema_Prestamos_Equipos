<?php

namespace App\Models;

use CodeIgniter\Model;

class AlumnoModel extends Model
{
    protected $table = 'alumnos';
    protected $primaryKey = 'id_alumno';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_usuario', 'numero_control', 'id_carrera', 'semestre', 'grupo', 'telefono'
    ];
}
