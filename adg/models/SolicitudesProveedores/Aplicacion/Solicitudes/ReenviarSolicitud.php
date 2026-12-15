<?php
namespace SolicitudesProveedores\Aplicacion\Solicitudes;

use SolicitudesProveedores\Aplicacion\Entrada;
use SolicitudesProveedores\Dominio\Actor;
use SolicitudesProveedores\Dominio\EstadoSolicitud;
use SolicitudesProveedores\Dominio\Excepcion\NoEncontradoException;
use SolicitudesProveedores\Dominio\Excepcion\ValidacionException;
use SolicitudesProveedores\Dominio\PoliticaAcceso;
use SolicitudesProveedores\Dominio\Puerto\Notificador;
use SolicitudesProveedores\Dominio\Puerto\SeguimientoRepositorio;
use SolicitudesProveedores\Dominio\Puerto\SolicitudRepositorio;
use SolicitudesProveedores\Dominio\Puerto\Transaccion;
use SolicitudesProveedores\Dominio\ReglasAdjunto;
use SolicitudesProveedores\Dominio\Validacion\Reglas;
use SolicitudesProveedores\Dominio\Validacion\Validador;

/**
 * El proveedor responde a una devolucion de mercadeo y reenvia la solicitud.
 * DEVUELTO -> PENDIENTE: el responsable se conserva y el tiempo de ejecucion vuelve a correr
 * (el tiempo devuelto no cuenta, ver MssqlSolicitudRepositorio::actualizarEstado).
 */
class ReenviarSolicitud
{
    private $solicitudes;
    private $seguimiento;
    private $reglasAdjunto;
    private $politica;
    private $transaccion;
    private $notificador;
    private $config;

    public function __construct(SolicitudRepositorio $solicitudes, SeguimientoRepositorio $seguimiento,
                                ReglasAdjunto $reglasAdjunto, PoliticaAcceso $politica,
                                Transaccion $transaccion, Notificador $notificador, array $config)
    {
        $this->solicitudes   = $solicitudes;
        $this->seguimiento   = $seguimiento;
        $this->reglasAdjunto = $reglasAdjunto;
        $this->politica      = $politica;
        $this->transaccion   = $transaccion;
        $this->notificador   = $notificador;
        $this->config        = $config;
    }

    public function ejecutar(Actor $actor, array $entrada)
    {
        $s = $this->solicitudes->obtener(Entrada::entero($entrada, 'id'));
        if ($s === null || !$this->politica->puedeVer($actor, $s)) {
            throw new NoEncontradoException('La solicitud no existe o no tiene acceso a ella');
        }
        $this->politica->asegurar($this->politica->puedeReenviar($actor, $s), 'Solo se puede reenviar una solicitud devuelta por mercadeo');

        $texto    = Entrada::texto($entrada, 'comentario');
        $adjuntos = $this->reglasAdjunto->normalizar(Entrada::lista($entrada, 'adjuntos'), $this->config['adjuntos']['ext_gestion']);
        $v = new Validador();
        $v->campo('comentario', 'El mensaje', array(
            new Reglas\Requerido(), new Reglas\LongitudMinima(5), new Reglas\LongitudMaxima($this->config['limites']['solicitud']),
        ))->validar(array('comentario' => $texto));

        $estadoAnterior = $s->cambiarEstado(EstadoSolicitud::PENDIENTE);
        $repo        = $this->solicitudes;
        $seguimiento = $this->seguimiento;
        $this->transaccion->ejecutar(function () use ($repo, $seguimiento, $s, $actor, $texto, $adjuntos, $estadoAnterior) {
            $repo->actualizarEstado($s);
            $id = $seguimiento->agregarComentario($s->id(), $actor->id(), $texto, false, 'CHAT');
            foreach ($adjuntos as $a) {
                $seguimiento->agregarAdjunto($s->id(), $id, $a, $actor->id(), false);
            }
            $seguimiento->registrarEvento($s->id(), $actor->id(), 'REENVIADA', array(
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo'    => $s->estado(),
                'detalle'         => count($adjuntos) > 0 ? count($adjuntos) . ' adjunto(s)' : null,
            ));
        });

        $this->notificador->notificar('SOLICITUD_REENVIADA', array('id' => $s->id(), 'actor' => $actor->id()));
        return array('id' => $s->id(), 'estado' => $s->estado());
    }
}
