<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
// Ruta raíz para ver la tabla
$routes->get('/', 'UsuarioController::index');

// Rutas de acciones directas
$routes->post('importar', 'UsuarioController::importar');
$routes->post('actualizar', 'UsuarioController::actualizar');
$routes->get('eliminar/(:num)', 'UsuarioController::eliminar/$1');