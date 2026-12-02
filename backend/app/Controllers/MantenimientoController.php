<?php
namespace App\Controllers;
use App\Models\MantenimientoModel;
use App\Services\SeguimientoService;
class MantenimientoController extends ApiController
{
    public function index(){return $this->ejecutar(fn()=>(new MantenimientoModel())->select('mantenimientos.*,e.nombre AS equipo,e.numero_inventario')->join('equipos e','e.id_equipo=mantenimientos.id_equipo')->orderBy('id_mantenimiento','DESC')->findAll());}
    public function create(){return $this->ejecutar(fn()=>(new SeguimientoService())->mantenimiento($this->datos(),$this->usuario()),201);}
    public function update($id){return $this->ejecutar(fn()=>(new SeguimientoService())->mantenimiento($this->datos(),$this->usuario(),(int)$id));}
}
