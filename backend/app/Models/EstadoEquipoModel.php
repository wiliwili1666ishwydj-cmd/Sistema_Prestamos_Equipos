<?php

namespace App\Models;

use CodeIgniter\Model;

class EstadoEquipoModel extends Model
{
    protected $table = 'estados_equipo';
    protected $primaryKey = 'id_estado_equipo';
    protected $returnType = 'array';
    protected $allowedFields = [
        'nombre_estado', 'descripcion'
    ];
}
