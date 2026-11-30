/* =====================================================================
   JEFES DIRECTOS POR ROL
   Las tablas T_ROLES y T_ROLES_JEFES_DIRECTOS (ID_ROL -> ID_ROL_JEFE) ya existen.
   Este script solo endurece T_ROLES_JEFES_DIRECTOS: evita pares repetidos.
   ===================================================================== */

-- 1. Limpieza previa: elimina filas incompletas y pares duplicados
DELETE FROM [dbo].[T_ROLES_JEFES_DIRECTOS] WHERE ID_ROL IS NULL OR ID_ROL_JEFE IS NULL;
GO

;WITH D AS (
    SELECT ROW_NUMBER() OVER (PARTITION BY ID_ROL, ID_ROL_JEFE ORDER BY (SELECT 0)) AS N
      FROM [dbo].[T_ROLES_JEFES_DIRECTOS]
)
DELETE FROM D WHERE N > 1;
GO

-- 2. Un rol no puede repetir el mismo jefe ni ser su propio jefe
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'UX_T_ROLES_JEFES_DIRECTOS' AND object_id = OBJECT_ID('dbo.T_ROLES_JEFES_DIRECTOS'))
    CREATE UNIQUE INDEX UX_T_ROLES_JEFES_DIRECTOS ON [dbo].[T_ROLES_JEFES_DIRECTOS] (ID_ROL, ID_ROL_JEFE);
GO

IF NOT EXISTS (SELECT 1 FROM sys.check_constraints WHERE name = 'CK_T_ROLES_JEFES_DIRECTOS_DISTINTO')
    ALTER TABLE [dbo].[T_ROLES_JEFES_DIRECTOS] ADD CONSTRAINT CK_T_ROLES_JEFES_DIRECTOS_DISTINTO CHECK (ID_ROL <> ID_ROL_JEFE);
GO

-- 3. Registro en el menu (T_MODULOS). Ajuste NUMERO/GRUPO a su menu y de acceso al rol 1.
INSERT INTO [dbo].[T_MODULOS] (TITULO, DESCRIPCION, NUMERO, ARCHIVO, GRUPO, NOMBRE_GRUPO, ICON)
VALUES ('Jefes directos por rol',
        'Asignar a cada rol su jefe directo (ej. Auxiliar de compras -> Gerente de compras)',
        '1005',
        'jefes-directos/index',
        NULL, NULL, NULL)
GO
