<?php
/**
 * Arranque del modulo Jefes directos por rol (autoload PSR-0 simple, PHP 5.4).
 * Reutiliza la conexion y utilidades del modulo SolicitudesProveedores (ConexionMssql, DominioException).
 */
require_once dirname(__FILE__) . '/../SolicitudesProveedores/bootstrap.php';

if (!defined('JD_MODULO_DIR')) {
    define('JD_MODULO_DIR', dirname(__FILE__));

    spl_autoload_register(function ($clase) {
        $prefijo = 'JefesDirectos\\';
        if (strpos($clase, $prefijo) !== 0) {
            return;
        }
        $archivo = JD_MODULO_DIR . '/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';
        if (is_file($archivo)) {
            require $archivo;
        }
    });
}
