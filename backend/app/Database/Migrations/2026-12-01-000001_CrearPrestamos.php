<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class CrearPrestamos extends Migration
{
    public function up()
    {
        $version = $this->db->query('SELECT VERSION() AS version')->getRow()->version;
        if (stripos($version, 'MariaDB') !== false || version_compare($version, '8.0.16', '<')) {
            throw new RuntimeException('Se requiere MySQL Server 8.0.16 o posterior; no MariaDB.');
        }
        $sql = file_get_contents(ROOTPATH . '../database/prestamos_equipos.sql');
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (explode(';', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement === '' || preg_match('/^(CREATE DATABASE|USE )/i', $statement)) {
                continue;
            }
            $this->db->query($statement);
        }
    }

    public function down()
    {
        throw new RuntimeException('Rollback destructivo deshabilitado para preservar historiales. Use una base de pruebas separada.');
    }
}
