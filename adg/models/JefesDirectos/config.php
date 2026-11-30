<?php
/** Configuracion del modulo Jefes directos por rol. */

// Charset de la BD: se toma del modulo SolicitudesProveedores para tener un solo lugar de configuracion
$spConfig = require dirname(__FILE__) . '/../SolicitudesProveedores/config.php';

return array(
    // Roles de T_ROLES que pueden administrar las jerarquias (1 = administrador)
    'roles_permitidos' => array(1),

    'db_charset' => isset($spConfig['db_charset']) ? $spConfig['db_charset'] : 'ISO-8859-1',
);
