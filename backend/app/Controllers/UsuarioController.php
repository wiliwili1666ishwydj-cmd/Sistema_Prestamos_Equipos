<?php
namespace App\Controllers;
use App\Models\UsuarioModel;
use App\Services\{AdministracionService,OperacionException};
class UsuarioController extends ApiController
{
    private function consulta(){return (new UsuarioModel())->select('usuarios.id_usuario,nombre,apellidos,correo,usuario,usuarios.id_rol,activo,roles.nombre_rol AS rol')->join('roles','roles.id_rol=usuarios.id_rol');}
    public function index(){return $this->ejecutar(fn()=>$this->consulta()->findAll());}
    public function show($id){return $this->ejecutar(function()use($id){$u=$this->consulta()->find($id);if(!$u){throw new OperacionException('Usuario inexistente',404);}return $u;});}
    public function create(){return $this->ejecutar(fn()=>(new AdministracionService())->usuario($this->datos()),201);}
    public function update($id){return $this->ejecutar(fn()=>(new AdministracionService())->usuario($this->datos(),(int)$id));}
    public function estado($id){return $this->ejecutar(fn()=>(new AdministracionService())->estadoUsuario((int)$id,$this->datos()));}
}
