/*
    Permisos de ejecución para la aplicación Yii2 SeguimientoTitulados.

    Requisitos:
    - Ejecutar con una cuenta DBA en una instancia que contiene ambas bases.
      Si SeguimientoTitulados y Academica están en servidores distintos,
      ejecutar cada sección en la instancia correspondiente.
    - La cuenta de la aplicación ya debe existir como login de SQL Server.
    - Configurar los nombres de login antes de ejecutar.
    - Usar cuentas dedicadas de aplicación; nunca usar una cuenta sysadmin.
      @LoginAcademica debe coincidir con la identidad de la conexión dbAcademica.
    - Los objetos se esperan en el esquema dbo; ajustar el script si usan otro.

    Alcance:
    - SeguimientoTitulados: SELECT, INSERT, UPDATE y DELETE solo sobre tablas
      usadas por los modelos Yii2; EXECUTE sobre el procedimiento local opcional.
    - Academica: SELECT solo sobre tablas referenciadas por el código.
    - No concede db_owner, permisos de servidor, ni permisos para crear, alterar
      o eliminar objetos. Las migraciones deben ejecutarse por separado con una
      cuenta DBA o una cuenta temporal de despliegue.
    - La base Estadisticas del archivo de referencia no está configurada ni
      consultada por el código actual de este proyecto.

    El script es idempotente. No crea logins ni cambia contraseñas.
*/

USE [master];

DECLARE @LoginAplicacion sysname = NULL;
DECLARE @LoginAcademica sysname = NULL;
DECLARE @sql nvarchar(max);

IF NULLIF(LTRIM(RTRIM(@LoginAplicacion)), N'') IS NULL
   OR NULLIF(LTRIM(RTRIM(@LoginAcademica)), N'') IS NULL
BEGIN
    RAISERROR(
        N'Configura @LoginAplicacion y @LoginAcademica con logins existentes.',
        16,
        1
    );
    RETURN;
END;

IF DB_ID(N'SeguimientoTitulados') IS NULL
BEGIN
    RAISERROR(N'No existe la base SeguimientoTitulados en esta instancia.', 16, 1);
    RETURN;
END;

IF DB_ID(N'Academica') IS NULL
BEGIN
    RAISERROR(N'No existe la base Academica en esta instancia.', 16, 1);
    RETURN;
END;

IF SUSER_ID(@LoginAplicacion) IS NULL
BEGIN
    RAISERROR(N'El login de la aplicación no existe en esta instancia.', 16, 1);
    RETURN;
END;

IF SUSER_ID(@LoginAcademica) IS NULL
BEGIN
    RAISERROR(N'El login de Academica no existe en esta instancia.', 16, 1);
    RETURN;
END;

IF IS_SRVROLEMEMBER(N'sysadmin', @LoginAplicacion) = 1
   OR IS_SRVROLEMEMBER(N'sysadmin', @LoginAcademica) = 1
BEGIN
    RAISERROR(
        N'No uses cuentas sysadmin para Yii2. Crea logins dedicados con privilegios mínimos.',
        16,
        1
    );
    RETURN;
END;

/* Permisos de la base principal de la aplicación. */
USE [SeguimientoTitulados];

DECLARE @TablasAplicacion TABLE (nombre sysname NOT NULL);
INSERT INTO @TablasAplicacion (nombre) VALUES
    (N'users'),
    (N'titulado'),
    (N'experiencia'),
    (N'area'),
    (N'estudios'),
    (N'country'),
    (N'carrera'),
    (N'carrera_user'),
    (N'conocimientos'),
    (N'encuesta'),
    (N'pregunta'),
    (N'opciones'),
    (N'respuesta'),
    (N'resptitulado');

IF EXISTS (
    SELECT 1
    FROM @TablasAplicacion
    WHERE OBJECT_ID(QUOTENAME(N'dbo') + N'.' + QUOTENAME(nombre), N'U') IS NULL
)
BEGIN
    SELECT nombre AS TablaNoEncontrada
    FROM @TablasAplicacion
    WHERE OBJECT_ID(QUOTENAME(N'dbo') + N'.' + QUOTENAME(nombre), N'U') IS NULL;
    RAISERROR(
        N'Faltan tablas Yii2 en SeguimientoTitulados; no se aplicaron los permisos de esta base.',
        16,
        1
    );
    RETURN;
END;

IF EXISTS (
    SELECT 1
    FROM sys.database_principals
    WHERE name = @LoginAplicacion
      AND (sid IS NULL OR sid <> SUSER_SID(@LoginAplicacion))
)
BEGIN
    RAISERROR(
        N'El usuario de la base SeguimientoTitulados no corresponde al login indicado.',
        16,
        1
    );
    RETURN;
END;

IF DATABASE_PRINCIPAL_ID(N'rol_yii2_seguimiento_rw') IS NULL
    CREATE ROLE [rol_yii2_seguimiento_rw] AUTHORIZATION [dbo];

IF DATABASE_PRINCIPAL_ID(@LoginAplicacion) IS NULL
BEGIN
    SET @sql =
        N'CREATE USER ' + QUOTENAME(@LoginAplicacion) +
        N' FOR LOGIN ' + QUOTENAME(@LoginAplicacion) +
        N' WITH DEFAULT_SCHEMA = [dbo];';
    EXEC sys.sp_executesql @sql;
END;

IF NOT EXISTS (
    SELECT 1
    FROM sys.database_role_members AS drm
    INNER JOIN sys.database_principals AS rol
        ON rol.principal_id = drm.role_principal_id
    INNER JOIN sys.database_principals AS usuario
        ON usuario.principal_id = drm.member_principal_id
    WHERE rol.name = N'rol_yii2_seguimiento_rw'
      AND usuario.name = @LoginAplicacion
)
BEGIN
    SET @sql =
        N'ALTER ROLE [rol_yii2_seguimiento_rw] ADD MEMBER ' +
        QUOTENAME(@LoginAplicacion) + N';';
    EXEC sys.sp_executesql @sql;
END;

GRANT CONNECT TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[users] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[titulado] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[experiencia] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[area] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[estudios] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[country] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[carrera] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[carrera_user] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[conocimientos] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[encuesta] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[pregunta] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[opciones] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[respuesta] TO [rol_yii2_seguimiento_rw];
GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::[dbo].[resptitulado] TO [rol_yii2_seguimiento_rw];

IF OBJECT_ID(N'dbo.ActualizarEstadoEncuestas', N'P') IS NOT NULL
    GRANT EXECUTE ON OBJECT::[dbo].[ActualizarEstadoEncuestas] TO [rol_yii2_seguimiento_rw];
ELSE
    PRINT N'No se encontró dbo.ActualizarEstadoEncuestas; se omitió ese permiso opcional.';

/* Permisos de lectura para las consultas que usan dbAcademica. */
USE [Academica];

DECLARE @TablasAcademica TABLE (nombre sysname NOT NULL);
INSERT INTO @TablasAcademica (nombre) VALUES
    (N'Personas'),
    (N'PersonasTitulos'),
    (N'PersonasPW'),
    (N'Universitarios'),
    (N'Universidades'),
    (N'LugarEmisionCI');

IF EXISTS (
    SELECT 1
    FROM @TablasAcademica
    WHERE OBJECT_ID(QUOTENAME(N'dbo') + N'.' + QUOTENAME(nombre), N'U') IS NULL
)
BEGIN
    SELECT nombre AS TablaNoEncontrada
    FROM @TablasAcademica
    WHERE OBJECT_ID(QUOTENAME(N'dbo') + N'.' + QUOTENAME(nombre), N'U') IS NULL;
    RAISERROR(
        N'Faltan tablas requeridas en Academica; no se aplicaron los permisos de esta base.',
        16,
        1
    );
    RETURN;
END;

IF EXISTS (
    SELECT 1
    FROM sys.database_principals
    WHERE name = @LoginAcademica
      AND (sid IS NULL OR sid <> SUSER_SID(@LoginAcademica))
)
BEGIN
    RAISERROR(
        N'El usuario de Academica no corresponde al login indicado.',
        16,
        1
    );
    RETURN;
END;

IF DATABASE_PRINCIPAL_ID(N'rol_yii2_academica_ro') IS NULL
    CREATE ROLE [rol_yii2_academica_ro] AUTHORIZATION [dbo];

IF DATABASE_PRINCIPAL_ID(@LoginAcademica) IS NULL
BEGIN
    SET @sql =
        N'CREATE USER ' + QUOTENAME(@LoginAcademica) +
        N' FOR LOGIN ' + QUOTENAME(@LoginAcademica) +
        N' WITH DEFAULT_SCHEMA = [dbo];';
    EXEC sys.sp_executesql @sql;
END;

IF NOT EXISTS (
    SELECT 1
    FROM sys.database_role_members AS drm
    INNER JOIN sys.database_principals AS rol
        ON rol.principal_id = drm.role_principal_id
    INNER JOIN sys.database_principals AS usuario
        ON usuario.principal_id = drm.member_principal_id
    WHERE rol.name = N'rol_yii2_academica_ro'
      AND usuario.name = @LoginAcademica
)
BEGIN
    SET @sql =
        N'ALTER ROLE [rol_yii2_academica_ro] ADD MEMBER ' +
        QUOTENAME(@LoginAcademica) + N';';
    EXEC sys.sp_executesql @sql;
END;

GRANT CONNECT TO [rol_yii2_academica_ro];
GRANT SELECT ON OBJECT::[dbo].[Personas] ([IdPersona], [IdLugarEmisionCI], [fechanacimiento]) TO [rol_yii2_academica_ro];
GRANT SELECT ON OBJECT::[dbo].[PersonasTitulos] ([IdPersona]) TO [rol_yii2_academica_ro];
GRANT SELECT ON OBJECT::[dbo].[PersonasPW] ([IdPersona], [EmailValidado], [EstadoEmail]) TO [rol_yii2_academica_ro];
GRANT SELECT ON OBJECT::[dbo].[Universitarios] ([IdPersona], [CodigoCarrera]) TO [rol_yii2_academica_ro];
GRANT SELECT ON OBJECT::[dbo].[Universidades] ([NombreUniversidad]) TO [rol_yii2_academica_ro];
GRANT SELECT ON OBJECT::[dbo].[LugarEmisionCI] ([IdLugarEmisionCI], [AbreviacionLugarEmisionCI]) TO [rol_yii2_academica_ro];

PRINT N'Permisos Yii2 aplicados. Verifica los mensajes de objetos faltantes y la conexión de cada componente.';
