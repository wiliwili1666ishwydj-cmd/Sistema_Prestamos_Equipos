<?php

namespace App\Models;

use CodeIgniter\Model;

class EvidenciaModel extends Model
{
    protected $table = 'evidencias';
    protected $primaryKey = 'id_evidencia';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_incidencia', 'nombre_original', 'archivo', 'mime', 'tamano', 'descripcion', 'fecha_registro', 'id_usuario_registro'
    ];
}
