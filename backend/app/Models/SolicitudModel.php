<?php

namespace App\Models;

use CodeIgniter\Model;

class SolicitudModel extends Model
{
    protected $table = 'solicitudes';
    protected $primaryKey = 'id_solicitud';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_usuario', 'folio', 'fecha_solicitud', 'fecha_requerida', 'fecha_devolucion_estimada', 'motivo', 'estado', 'observaciones', 'id_usuario_registro', 'id_usuario_resuelve', 'fecha_resolucion'
    ];
}
