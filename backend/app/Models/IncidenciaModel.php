<?php

namespace App\Models;

use CodeIgniter\Model;

class IncidenciaModel extends Model
{
    protected $table = 'incidencias';
    protected $primaryKey = 'id_incidencia';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_prestamo', 'id_equipo', 'id_tipo_incidencia', 'fecha_incidencia', 'descripcion', 'gravedad', 'estado', 'observaciones', 'id_usuario_registro'
    ];
}
