<?php

namespace App\Models;

use CodeIgniter\Model;

class DevolucionModel extends Model
{
    protected $table = 'devoluciones';
    protected $primaryKey = 'id_devolucion';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_prestamo', 'id_equipo', 'id_usuario_recepcion', 'fecha_devolucion', 'hora_devolucion', 'condicion_devolucion', 'accesorios_devueltos', 'observaciones'
    ];
}
