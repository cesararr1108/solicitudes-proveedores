<?php
namespace JefesDirectos;

use SolicitudesProveedores\Infraestructura\Persistencia\ConexionMssql;

/** Acceso a T_ROLES y T_ROLES_JEFES_DIRECTOS (ID_ROL -> ID_ROL_JEFE). */
class RolesJefesRepositorio
{
    private $db;

    public function __construct(ConexionMssql $db)
    {
        $this->db = $db;
    }

    /** @return array roles con ID, TITULO */
    public function roles()
    {
        return $this->db->consultar('SELECT ID, TITULO FROM T_ROLES ORDER BY TITULO');
    }

    /** @return array filas ID_ROL, ID_ROL_JEFE */
    public function relaciones()
    {
        return $this->db->consultar('SELECT DISTINCT ID_ROL, ID_ROL_JEFE FROM T_ROLES_JEFES_DIRECTOS WHERE ID_ROL IS NOT NULL AND ID_ROL_JEFE IS NOT NULL');
    }

    public function existeRol($id)
    {
        return $this->db->valor('SELECT COUNT(*) FROM T_ROLES WHERE ID = :id', array('id' => (int) $id)) > 0;
    }

    /** @return int cantidad de roles existentes entre los ids dados */
    public function contarRoles(array $ids)
    {
        if (empty($ids)) {
            return 0;
        }
        return (int) $this->db->valor('SELECT COUNT(*) FROM T_ROLES WHERE ID IN (:ids)', array('ids' => $ids));
    }

    /** Reemplaza todos los jefes directos del rol por la lista dada (transaccional). */
    public function reemplazarJefes($rolId, array $jefesIds)
    {
        $this->db->iniciar();
        try {
            $this->db->ejecutar('DELETE FROM T_ROLES_JEFES_DIRECTOS WHERE ID_ROL = :rol', array('rol' => (int) $rolId));
            foreach ($jefesIds as $jefe) {
                $this->db->ejecutar(
                    'INSERT INTO T_ROLES_JEFES_DIRECTOS (ID_ROL, ID_ROL_JEFE) VALUES (:rol, :jefe)',
                    array('rol' => (int) $rolId, 'jefe' => (int) $jefe)
                );
            }
            $this->db->confirmar();
        } catch (\Exception $e) {
            $this->db->revertir();
            throw $e;
        }
    }
}
