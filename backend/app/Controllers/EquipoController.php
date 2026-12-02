<?php
namespace App\Controllers;
use App\Models\{EquipoModel,PrestamoModel,MantenimientoModel};
use App\Services\{AdministracionService,PrestamoService,OperacionException,Validacion};
class EquipoController extends ApiController
{
    public function index(){return $this->ejecutar(fn()=>(new EquipoModel())->select('equipos.*,c.nombre_categoria,m.nombre_marca,es.nombre_estado AS estado')->join('categorias_equipo c','c.id_categoria=equipos.id_categoria')->join('marcas m','m.id_marca=equipos.id_marca')->join('estados_equipo es','es.id_estado_equipo=equipos.id_estado_equipo')->findAll());}
    public function show($id){return $this->ejecutar(function()use($id){$e=(new EquipoModel())->find($id);if(!$e){throw new OperacionException('Equipo inexistente',404);}if((int)$this->usuario()['id_rol']<=2){$e['historial']=(new PrestamoModel())->where('id_equipo',$id)->findAll();}return $e;});}
    public function create(){return $this->ejecutar(fn()=>(new AdministracionService())->equipo($this->datos()),201);}
    public function update($id){return $this->ejecutar(fn()=>(new AdministracionService())->equipo($this->datos(),(int)$id));}
    public function estado($id){return $this->ejecutar(function()use($id){$d=Validacion::campos($this->datos(),['activo'=>'required|in_list[0,1]']);$s=new PrestamoService();return $s->transaccion(function()use($id,$d,$s){$s->bloquearEquipo((int)$id);if((new PrestamoModel())->where('id_equipo',$id)->whereIn('estado',['Activo','Perdido'])->first()||(new MantenimientoModel())->where('id_equipo',$id)->where('estado','En proceso')->first()){throw new OperacionException('Equipo con préstamo o mantenimiento vigente',409);}(new EquipoModel())->update($id,$d);return (new EquipoModel())->find($id);});});}
}
