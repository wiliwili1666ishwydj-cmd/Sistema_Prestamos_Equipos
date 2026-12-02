<?php

namespace App\Controllers;

use App\Models\UsuarioModel;
use App\Services\OperacionException;
use App\Services\Validacion;

class AuthController extends ApiController
{
    public function csrf()
    {
        return $this->responder([
            'token'  => csrf_hash(),
            'header' => csrf_header(),
        ]);
    }

    public function login()
    {
        return $this->ejecutar(function () {
            $d = Validacion::campos($this->datos(), [
                'usuario'    => 'required|max_length[50]',
                'contrasena' => 'required|max_length[200]',
            ]);

            $claveFallo = 'login-fail-' . hash('sha256', $this->request->getIPAddress() . '|' . strtolower($d['usuario']));
            $throttler  = service('throttler');

            $u = (new UsuarioModel())->where('usuario', $d['usuario'])->first();
            if (!$u || !$u['activo'] || !password_verify($d['contrasena'], $u['contrasena'])) {
                if (!$throttler->check($claveFallo, 10, 60)) {
                    throw new OperacionException('Demasiados intentos fallidos. Espera un minuto.', 429);
                }
                throw new OperacionException('Usuario o contraseña incorrectos', 401);
            }

            unset($u['contrasena']);
            $u['rol'] = [
                1 => 'Administrador',
                2 => 'Encargado',
                3 => 'Alumno',
                4 => 'Docente',
            ][(int) $u['id_rol']];

            session()->regenerate(true);
            session()->set('usuario', $u);

            return $u;
        });
    }

    public function me()
    {
        return $this->responder($this->usuario());
    }

    public function logout()
    {
        session()->destroy();

        return $this->responder(null, 'Sesión cerrada');
    }
}
