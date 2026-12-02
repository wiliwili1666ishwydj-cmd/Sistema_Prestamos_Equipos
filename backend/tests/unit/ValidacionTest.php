<?php

namespace Tests\Unit;

use App\Services\OperacionException;
use App\Services\Validacion;
use CodeIgniter\Test\CIUnitTestCase;

final class ValidacionTest extends CIUnitTestCase
{
    public function testFechasValidasNoLanzanExcepcion(): void
    {
        Validacion::fechas('2026-12-01', '2026-12-01');
        Validacion::fechas('2026-12-01', '2026-12-10');
        $this->assertTrue(true);
    }

    public function testFechasInvertidasLanzanExcepcion(): void
    {
        $this->expectException(OperacionException::class);
        $this->expectExceptionCode(422);
        Validacion::fechas('2026-12-10', '2026-12-05');
    }

    public function testClaveSeguraEsAceptada(): void
    {
        Validacion::clave('Segura#2026!');
        $this->assertTrue(true);
    }

    public function testClaveDebilEsRechazada(): void
    {
        $this->expectException(OperacionException::class);
        $this->expectExceptionCode(422);
        Validacion::clave('simple123');
    }

    public function testCamposRequeridosFaltantesLanzan422(): void
    {
        try {
            Validacion::campos(['nombre' => ''], ['nombre' => 'required']);
            $this->fail('Debió lanzar OperacionException');
        } catch (OperacionException $e) {
            $this->assertSame(422, $e->getCode());
            $this->assertArrayHasKey('nombre', $e->errores);
        }
    }
}
