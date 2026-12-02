<?php
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\UsuarioModel;
class Autenticacion implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $actual = session('usuario');
        $u = $actual ? (new UsuarioModel())->find($actual['id_usuario']) : null;
        if (!$u || !$u['activo']) {
            session()->remove('usuario');
            return service('response')->setStatusCode(401)->setJSON(['success'=>false,'message'=>'Inicia sesión para continuar']);
        }
        unset($u['contrasena']);
        $u['rol'] = [1=>'Administrador',2=>'Encargado',3=>'Alumno',4=>'Docente'][(int)$u['id_rol']];
        session()->set('usuario',$u);
        if ($arguments && !in_array((string)$u['id_rol'],$arguments,true)) {
            return service('response')->setStatusCode(403)->setJSON(['success'=>false,'message'=>'No tienes permisos para esta operación']);
        }
    }
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
