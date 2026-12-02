<?php
namespace App\Services;
class OperacionException extends \RuntimeException
{
    public function __construct(string $message, int $code = 422, public array $errores = []) { parent::__construct($message, $code); }
}
