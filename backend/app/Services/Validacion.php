<?php
namespace App\Services;
class Validacion
{
    public static function campos(array $datos, array $reglas): array
    {
        $validacion = service('validation');
        $validacion->reset();
        $validacion->setRules($reglas);
        if (!$validacion->run($datos)) { throw new OperacionException('Verifica los datos ingresados', 422, $validacion->getErrors()); }
        return array_intersect_key($datos, $reglas);
    }
    public static function fechas(string $inicio, string $fin): void
    {
        $a = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($inicio,0,10));
        $b = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($fin,0,10));
        if (!$a || !$b || $a->format('Y-m-d') !== substr($inicio,0,10) || $b->format('Y-m-d') !== substr($fin,0,10) || $b < $a) {
            throw new OperacionException('Rango de fechas inválido',422,['fecha_devolucion_estimada'=>'La devolución no puede ser anterior al inicio.']);
        }
    }
    public static function clave(string $clave): void
    {
        if (strlen($clave)<8 || !preg_match('/[A-Z]/',$clave) || !preg_match('/[a-z]/',$clave) || !preg_match('/[0-9]/',$clave) || !preg_match('/[^a-zA-Z0-9]/',$clave)) {
            throw new OperacionException('Contraseña insegura',422,['contrasena'=>'Mínimo 8 caracteres, mayúscula, minúscula, número y símbolo.']);
        }
    }
}
