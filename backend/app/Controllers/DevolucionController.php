<?php
namespace App\Controllers;
use App\Models\DevolucionModel;
use App\Services\PrestamoService;
class DevolucionController extends ApiController
{
    public function index(){return $this->ejecutar(fn()=>(new DevolucionModel())->select('devoluciones.*,e.nombre AS equipo,e.numero_inventario')->join('equipos e','e.id_equipo=devoluciones.id_equipo')->orderBy('id_devolucion','DESC')->findAll());}
    public function create(){return $this->ejecutar(fn()=>(new PrestamoService())->devolver($this->datos(),$this->usuario()),201);}
}
