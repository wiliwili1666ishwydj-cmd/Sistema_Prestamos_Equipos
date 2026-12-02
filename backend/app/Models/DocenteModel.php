<?php

namespace App\Models;

use CodeIgniter\Model;

class DocenteModel extends Model
{
    protected $table = 'docentes';
    protected $primaryKey = 'id_docente';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_usuario', 'departamento', 'telefono'
    ];
}
