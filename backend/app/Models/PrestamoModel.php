<?php

namespace App\Models;

use CodeIgniter\Model;

class PrestamoModel extends Model
{
    protected $table = 'prestamos';
    protected $primaryKey = 'id_prestamo';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_solicitud', 'id_equipo', 'id_usuario_entrega', 'fecha_entrega', 'hora_entrega', 'fecha_devolucion_estimada', 'condicion_entrega', 'estado', 'observaciones'
    ];
}
