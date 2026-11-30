<?php
namespace JefesDirectos;

use SolicitudesProveedores\Dominio\Excepcion\DominioException;
use SolicitudesProveedores\Dominio\Excepcion\ValidacionException;

/** Casos de uso: listar la jerarquia de roles y asignar los jefes directos de un rol. */
class JefesDirectosServicio
{
    private $repo;

    public function __construct(RolesJefesRepositorio $repo)
    {
        $this->repo = $repo;
    }

    /**
     * Cada rol con sus jefes directos y la cantidad de roles que lo tienen como jefe.
     * @return array { roles: [{ID, TITULO, JEFES:[{ID,TITULO}], SUBORDINADOS:n}] }
     */
    public function listar()
    {
        $roles    = $this->repo->roles();
        $titulos  = array();
        foreach ($roles as $r) {
            $titulos[(int) $r['ID']] = $r['TITULO'];
        }
        $jefes = array();
        $subs  = array();
        foreach ($this->repo->relaciones() as $rel) {
            $rol  = (int) $rel['ID_ROL'];
            $jefe = (int) $rel['ID_ROL_JEFE'];
            if (!isset($titulos[$rol]) || !isset($titulos[$jefe])) {
                continue; // referencia a un rol que ya no existe
            }
            $jefes[$rol][] = array('ID' => $jefe, 'TITULO' => $titulos[$jefe]);
            $subs[$jefe]   = isset($subs[$jefe]) ? $subs[$jefe] + 1 : 1;
        }
        $salida = array();
        foreach ($roles as $r) {
            $id = (int) $r['ID'];
            $salida[] = array(
                'ID'           => $id,
                'TITULO'       => $r['TITULO'],
                'JEFES'        => isset($jefes[$id]) ? $jefes[$id] : array(),
                'SUBORDINADOS' => isset($subs[$id]) ? $subs[$id] : 0,
            );
        }
        return array('roles' => $salida);
    }

    /**
     * Define los jefes directos de un rol (reemplaza los actuales).
     * @param int        $rolId
     * @param array|string $jefes ids o texto "3,5,9"
     */
    public function asignar($rolId, $jefes)
    {
        $rolId = (int) $rolId;
        $ids   = self::normalizarIds($jefes);
        $err   = array();

        if ($rolId <= 0 || !$this->repo->existeRol($rolId)) {
            throw new DominioException('El rol no existe', 404);
        }
        if (in_array($rolId, $ids, true)) {
            $err['jefes'] = 'Un rol no puede ser su propio jefe';
        } elseif ($this->repo->contarRoles($ids) !== count($ids)) {
            $err['jefes'] = 'Alguno de los roles seleccionados no existe';
        } elseif (($ciclo = $this->primerCiclo($rolId, $ids)) !== null) {
            $err['jefes'] = 'Genera un ciclo: "' . $ciclo . '" ya depende de este rol';
        }
        if (!empty($err)) {
            throw new ValidacionException('No fue posible guardar los jefes directos', $err);
        }

        $this->repo->reemplazarJefes($rolId, $ids);
        return $this->listar();
    }

    /** Evita jerarquias circulares: ningun jefe nuevo puede ser (directa o indirectamente) subordinado del rol. */
    private function primerCiclo($rolId, array $nuevosJefes)
    {
        $porRol = array(); // rol => jefes (sin las filas actuales del rol editado, que se reemplazan)
        foreach ($this->repo->relaciones() as $rel) {
            if ((int) $rel['ID_ROL'] !== $rolId) {
                $porRol[(int) $rel['ID_ROL']][] = (int) $rel['ID_ROL_JEFE'];
            }
        }
        foreach ($nuevosJefes as $jefe) {
            // Sube desde el nuevo jefe por sus propios jefes: si llega al rol editado, habria un ciclo
            $visitados = array();
            $pila      = array($jefe);
            while (!empty($pila)) {
                $actual = array_pop($pila);
                if ($actual === $rolId) {
                    return $this->tituloDe($jefe);
                }
                if (isset($visitados[$actual])) {
                    continue;
                }
                $visitados[$actual] = true;
                if (isset($porRol[$actual])) {
                    foreach ($porRol[$actual] as $s) {
                        $pila[] = $s;
                    }
                }
            }
        }
        return null;
    }

    private function tituloDe($id)
    {
        foreach ($this->repo->roles() as $r) {
            if ((int) $r['ID'] === (int) $id) {
                return $r['TITULO'];
            }
        }
        return (string) $id;
    }

    private static function normalizarIds($jefes)
    {
        if (!is_array($jefes)) {
            $jefes = ($jefes === null || trim((string) $jefes) === '') ? array() : explode(',', (string) $jefes);
        }
        $ids = array();
        foreach ($jefes as $j) {
            $j = (int) $j;
            if ($j > 0 && !in_array($j, $ids, true)) {
                $ids[] = $j;
            }
        }
        return $ids;
    }
}
