<?php
namespace App\Controllers;

use App\Services\OperacionException;
use CodeIgniter\HTTP\ResponseInterface;

abstract class ApiController extends BaseController
{
    protected function datos(): array
    {
        return $this->request->getJSON(true) ?? $this->request->getPost() ?? [];
    }
    protected function usuario(): array { return session('usuario') ?? []; }
    protected function responder(mixed $data = null, string $message = 'Operación realizada', int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON(['success' => true, 'message' => $message, 'data' => $data]);
    }
    protected function ejecutar(callable $operacion, int $status = 200): ResponseInterface
    {
        try { return $this->responder($operacion(), 'Operación realizada', $status); }
        catch (OperacionException $e) { return $this->response->setStatusCode($e->getCode() ?: 422)->setJSON(['success'=>false,'message'=>$e->getMessage(),'errors'=>$e->errores]); }
        catch (\Throwable $e) {
            log_message('error', '{exception}', ['exception'=>$e]);
            return $this->response->setStatusCode(500)->setJSON(['success'=>false,'message'=>'No fue posible completar la operación.','errors'=>[]]);
        }
    }
}
