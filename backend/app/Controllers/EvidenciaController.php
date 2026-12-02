<?php

namespace App\Controllers;

use App\Models\EvidenciaModel;
use App\Models\IncidenciaModel;
use App\Services\OperacionException;

class EvidenciaController extends ApiController
{
    public function index()
    {
        return $this->ejecutar(function () {
            $m = new EvidenciaModel();
            if ($id = $this->request->getGet('id_incidencia')) {
                $m->where('id_incidencia', (int) $id);
            }

            return $m->orderBy('id_evidencia', 'DESC')->findAll();
        });
    }

    public function create()
    {
        return $this->ejecutar(function () {
            $id = (int) $this->request->getPost('id_incidencia');
            if (!(new IncidenciaModel())->find($id)) {
                throw new OperacionException('Incidencia inexistente', 422);
            }

            $f       = $this->request->getFile('archivo');
            $allowed = [
                'image/jpeg'      => ['jpg', 'jpeg'],
                'image/png'       => ['png'],
                'application/pdf' => ['pdf'],
            ];

            if (!$f || !$f->isValid() || $f->getSize() > 5 * 1024 * 1024) {
                throw new OperacionException('Archivo inválido o superior a 5 MB', 422);
            }

            $mime = $f->getMimeType();
            $ext  = strtolower(pathinfo($f->getClientName(), PATHINFO_EXTENSION));
            if (!isset($allowed[$mime]) || !in_array($ext, $allowed[$mime], true)) {
                throw new OperacionException('Archivo no permitido: utiliza JPG, PNG o PDF', 422);
            }

            if (str_starts_with($mime, 'image/') && !@getimagesize($f->getTempName())) {
                throw new OperacionException('Imagen inválida', 422);
            }

            if ($mime === 'application/pdf' && file_get_contents($f->getTempName(), false, null, 0, 5) !== '%PDF-') {
                throw new OperacionException('PDF inválido', 422);
            }

            $nombre = bin2hex(random_bytes(24)) . '.' . $ext;
            $dir    = WRITEPATH . 'uploads/evidencias';
            if (!is_dir($dir)) {
                mkdir($dir, 0700, true);
            }

            $original = mb_substr(basename($f->getClientName()), 0, 255);
            $size     = $f->getSize();
            $f->move($dir, $nombre);

            try {
                $m   = new EvidenciaModel();
                $eid = $m->insert([
                    'id_incidencia'       => $id,
                    'nombre_original'     => $original,
                    'archivo'             => $nombre,
                    'mime'                => $mime,
                    'tamano'              => $size,
                    'descripcion'         => mb_substr((string) $this->request->getPost('descripcion'), 0, 200),
                    'fecha_registro'      => date('Y-m-d H:i:s'),
                    'id_usuario_registro' => $this->usuario()['id_usuario'],
                ]);

                return $m->find($eid);
            } catch (\Throwable $e) {
                @unlink($dir . DIRECTORY_SEPARATOR . $nombre);
                throw $e;
            }
        }, 201);
    }

    public function archivo($id)
    {
        $e = (new EvidenciaModel())->find($id);
        if (!$e) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Evidencia inexistente']);
        }

        $p = WRITEPATH . 'uploads/evidencias/' . basename($e['archivo']);
        if (!is_file($p)) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Archivo no encontrado']);
        }

        if ($this->request->getGet('inline') === '1') {
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', $e['mime'])
                ->setHeader('Content-Disposition', 'inline; filename="' . basename($e['nombre_original']) . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody((string) file_get_contents($p));
        }

        return $this->response->download($p, null)->setFileName($e['nombre_original']);
    }
}
