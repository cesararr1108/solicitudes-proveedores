<?php
/**
 * Jefes directos por rol (T_MODULOS.ARCHIVO = 'jefes-directos/index').
 * Reutiliza el layout, estilos y nucleo JS de solicitudes-proveedores; solo cambia controlador y script.
 */
require_once dirname(__FILE__) . '/../solicitudes-proveedores/sp_layout.php';
sp_render_vista(
    'Jefes directos por rol',
    array(1),
    array('../jefes-directos/jd-roles.js'),
    false,
    'controllers/jefes-directos/JefesDirectosController.php'
);
