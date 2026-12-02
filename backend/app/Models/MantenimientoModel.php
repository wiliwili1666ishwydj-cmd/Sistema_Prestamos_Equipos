<?php

namespace App\Models;

use CodeIgniter\Model;

class MantenimientoModel extends Model
{
    protected $table = 'mantenimientos';
    protected $primaryKey = 'id_mantenimiento';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_equipo', 'fecha_inicio', 'fecha_fin', 'descripcion_problema', 'acciones_realizadas', 'responsable', 'costo', 'estado', 'resultado', 'id_usuario_registro'
    ];
}
