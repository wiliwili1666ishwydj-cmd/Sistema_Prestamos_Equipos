<?php

namespace App\Models;

use CodeIgniter\Model;

class EquipoModel extends Model
{
    protected $table = 'equipos';
    protected $primaryKey = 'id_equipo';
    protected $returnType = 'array';
    protected $allowedFields = [
        'numero_inventario', 'nombre', 'descripcion', 'id_categoria', 'id_marca', 'modelo', 'numero_serie', 'id_estado_equipo', 'fecha_registro', 'activo'
    ];
}
