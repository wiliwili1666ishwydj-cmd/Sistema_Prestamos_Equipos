<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class Home extends BaseController
{
    public function index(): string
    {
        $manifestPath = FCPATH . 'dist/.vite/manifest.json';
        $manifest     = is_file($manifestPath) ? json_decode((string) file_get_contents($manifestPath), true) : null;
        $entry        = is_array($manifest) ? ($manifest['index.html'] ?? $manifest['src/main.js'] ?? null) : null;

        return view('app', [
            'scriptFile' => $entry['file'] ?? null,
            'cssFiles'   => $entry['css'] ?? [],
        ]);
    }

    public function apiNotFound(): ResponseInterface
    {
        return $this->response
            ->setStatusCode(404)
            ->setJSON([
                'success' => false,
                'message' => 'Recurso API no encontrado',
                'errors'  => [],
            ]);
    }
}
