<?php

namespace App\Models;

use CodeIgniter\Model;

class TipoIncidenciaModel extends Model
{
    protected $table = 'tipos_incidencia';
    protected $primaryKey = 'id_tipo_incidencia';
    protected $returnType = 'array';
    protected $allowedFields = [
        'nombre_tipo', 'descripcion'
    ];
}
