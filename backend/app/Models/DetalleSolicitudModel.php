<?php

namespace App\Models;

use CodeIgniter\Model;

class DetalleSolicitudModel extends Model
{
    protected $table = 'detalle_solicitud';
    protected $primaryKey = 'id_detalle_solicitud';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_solicitud', 'id_equipo', 'observaciones'
    ];
}
