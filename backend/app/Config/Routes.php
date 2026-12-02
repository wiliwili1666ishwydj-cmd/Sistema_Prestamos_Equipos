<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Rutas públicas de API
$routes->group('api', static function (RouteCollection $routes) {
    $routes->get('csrf', 'AuthController::csrf');
    $routes->post('login', 'AuthController::login');

    // Rutas autenticadas para los 4 roles (1: Admin, 2: Encargado, 3: Alumno, 4: Docente)
    $routes->group('', ['filter' => 'auth:1,2,3,4'], static function (RouteCollection $routes) {
        $routes->get('me', 'AuthController::me');
        $routes->post('logout', 'AuthController::logout');
        $routes->get('dashboard', 'DashboardController::index');
        $routes->get('catalogos', 'CatalogoController::todos');
        $routes->get('disponibilidad', 'DisponibilidadController::index');
        $routes->get('solicitudes', 'SolicitudController::index');
        $routes->get('solicitudes/(:num)', 'SolicitudController::show/$1');
        $routes->get('prestamos', 'PrestamoController::index');
        $routes->get('sanciones', 'SancionController::index');
    });

    // Creación de solicitudes: Administrador, Alumno y Docente (no Encargado)
    $routes->group('', ['filter' => 'auth:1,3,4'], static function (RouteCollection $routes) {
        $routes->post('solicitudes', 'SolicitudController::create');
    });

    // Operación y consulta institucional: Administrador y Encargado
    $routes->group('', ['filter' => 'auth:1,2'], static function (RouteCollection $routes) {
        $routes->get('usuarios', 'UsuarioController::index');
        $routes->get('usuarios/(:num)', 'UsuarioController::show/$1');
        $routes->get('equipos', 'EquipoController::index');
        $routes->get('equipos/(:num)', 'EquipoController::show/$1');

        $routes->post('solicitudes/estado', 'SolicitudController::estado');
        $routes->post('prestamos', 'PrestamoController::create');

        $routes->get('devoluciones', 'DevolucionController::index');
        $routes->post('devoluciones', 'DevolucionController::create');

        $routes->get('incidencias', 'IncidenciaController::index');
        $routes->post('incidencias', 'IncidenciaController::create');
        $routes->put('incidencias/(:num)', 'IncidenciaController::update/$1');

        $routes->get('evidencias', 'EvidenciaController::index');
        $routes->post('evidencias', 'EvidenciaController::create');
        $routes->get('evidencias/(:num)/archivo', 'EvidenciaController::archivo/$1');

        $routes->get('mantenimientos', 'MantenimientoController::index');
        $routes->post('mantenimientos', 'MantenimientoController::create');
        $routes->put('mantenimientos/(:num)', 'MantenimientoController::update/$1');

        $routes->post('sanciones', 'SancionController::create');

        $routes->get('reportes', 'ReporteController::index');
        $routes->get('reportes/pdf', 'ReporteController::pdf');
        $routes->get('reportes/excel', 'ReporteController::excel');
    });

    // Administración exclusiva: Administrador
    $routes->group('', ['filter' => 'auth:1'], static function (RouteCollection $routes) {
        $routes->post('usuarios', 'UsuarioController::create');
        $routes->put('usuarios/(:num)', 'UsuarioController::update/$1');
        $routes->patch('usuarios/(:num)/estado', 'UsuarioController::estado/$1');

        $routes->get('alumnos', 'PersonaController::index/alumnos');
        $routes->post('alumnos', 'PersonaController::create/alumnos');
        $routes->put('alumnos/(:num)', 'PersonaController::update/alumnos/$1');

        $routes->get('docentes', 'PersonaController::index/docentes');
        $routes->post('docentes', 'PersonaController::create/docentes');
        $routes->put('docentes/(:num)', 'PersonaController::update/docentes/$1');
        $routes->post('personas', 'PersonaController::createGenerico');

        $routes->get('carreras', 'CarreraController::index/carreras');
        $routes->post('carreras', 'CarreraController::create/carreras');
        $routes->put('carreras/(:num)', 'CarreraController::update/carreras/$1');
        $routes->delete('carreras/(:num)', 'CarreraController::delete/carreras/$1');

        $routes->get('categorias', 'CatalogoController::index/categorias');
        $routes->post('categorias', 'CatalogoController::create/categorias');
        $routes->put('categorias/(:num)', 'CatalogoController::update/categorias/$1');
        $routes->delete('categorias/(:num)', 'CatalogoController::delete/categorias/$1');

        $routes->get('marcas', 'CatalogoController::index/marcas');
        $routes->post('marcas', 'CatalogoController::create/marcas');
        $routes->put('marcas/(:num)', 'CatalogoController::update/marcas/$1');
        $routes->delete('marcas/(:num)', 'CatalogoController::delete/marcas/$1');
        $routes->post('catalogos', 'CatalogoController::createGenerico');

        $routes->post('equipos', 'EquipoController::create');
        $routes->put('equipos/(:num)', 'EquipoController::update/$1');
        $routes->patch('equipos/(:num)/estado', 'EquipoController::estado/$1');
    });

    // Ruta API inexistente: siempre responder JSON 404
    $routes->match(['get', 'post', 'put', 'patch', 'delete'], '(:any)', 'Home::apiNotFound');
});

// Vista principal de CodeIgniter que sirve la aplicación Vue compilada (SPA)
$routes->get('/', 'Home::index');
$routes->get('(:any)', 'Home::index');
