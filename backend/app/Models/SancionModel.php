<?php

namespace App\Models;

use CodeIgniter\Model;

class SancionModel extends Model
{
    protected $table = 'sanciones';
    protected $primaryKey = 'id_sancion';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_usuario', 'id_prestamo', 'motivo', 'descripcion', 'fecha_sancion', 'tipo_sancion', 'fecha_inicio', 'fecha_fin', 'estado', 'id_usuario_registro'
    ];
}
