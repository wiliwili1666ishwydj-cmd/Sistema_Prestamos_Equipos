<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoriaEquipoModel extends Model
{
    protected $table = 'categorias_equipo';
    protected $primaryKey = 'id_categoria';
    protected $returnType = 'array';
    protected $allowedFields = [
        'nombre_categoria', 'descripcion'
    ];
}
