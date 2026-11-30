<?php
/**
 * Endpoint del modulo Jefes directos por rol.
 * Peticiones POST (AJAX) con "accion": listar | guardar.  Respuesta: { ok, datos } o { ok:false, mensaje, errores }.
 */
ob_start();
if (session_id() === '') {
    session_start();
}
$sesion = $_SESSION;
session_write_close();

require_once dirname(__FILE__) . '/../../models/funciones.php';
require_once dirname(__FILE__) . '/../../models/JefesDirectos/bootstrap.php';

use JefesDirectos\JefesDirectosServicio;
use JefesDirectos\RolesJefesRepositorio;
use SolicitudesProveedores\Dominio\Excepcion\DominioException;
use SolicitudesProveedores\Infraestructura\Persistencia\ConexionMssql;

function jd_responder($codigo, array $cuerpo)
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $json = json_encode($cuerpo, JSON_UNESCAPED_UNICODE);
    echo $json !== false ? $json : json_encode(array('ok' => false, 'mensaje' => 'No fue posible codificar la respuesta (revise db_charset)'));
}

$config = require JD_MODULO_DIR . '/config.php';

try {
    if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new DominioException('Metodo no permitido', 405);
    }
    // Mitigacion CSRF: solo AJAX del mismo sitio
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
        throw new DominioException('Peticion no valida', 400);
    }
    if (empty($sesion['ses_Id']) || empty($sesion['ses_RolesId'])) {
        throw new DominioException('Su sesion ha expirado. Ingrese nuevamente', 401);
    }
    if (!in_array((int) $sesion['ses_RolesId'], $config['roles_permitidos'], true)) {
        throw new DominioException('Su rol no tiene permiso para esta opcion', 403);
    }

    $servicio = new JefesDirectosServicio(new RolesJefesRepositorio(new ConexionMssql(conectar(), $config['db_charset'])));
    $accion   = isset($_POST['accion']) ? (string) $_POST['accion'] : '';

    if ($accion === 'listar') {
        $datos = $servicio->listar();
    } elseif ($accion === 'guardar') {
        $datos = $servicio->asignar(
            isset($_POST['rol_id']) ? $_POST['rol_id'] : 0,
            isset($_POST['jefes']) ? $_POST['jefes'] : ''
        );
    } else {
        throw new DominioException('Accion no soportada: ' . $accion, 404);
    }
    jd_responder(200, array('ok' => true, 'datos' => $datos));
} catch (DominioException $e) {
    jd_responder($e->getCode() ? $e->getCode() : 400, array('ok' => false, 'mensaje' => $e->getMessage(), 'errores' => $e->errores()));
} catch (Exception $e) {
    error_log('[JefesDirectos] ' . $e->getMessage() . "\n" . $e->getTraceAsString());
    jd_responder(500, array('ok' => false, 'mensaje' => 'Ocurrio un error inesperado. Intente de nuevo o contacte a soporte.', 'errores' => array()));
}
