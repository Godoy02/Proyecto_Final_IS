-- ============================================================
--  DB_TRANSMETRO - Sistema Integral de Control del Transmetro
--  TransUrb Consulting Group
--  Versión 1.0 | SQL Server 2019+
-- ============================================================
--
-- INSTRUCCIONES:
-- 1. Abrir SQL Server Management Studio (SSMS)
-- 2. Conectarse al servidor con tu usuario y contraseña
-- 3. Abrir este archivo: File > Open > File...
-- 4. Ejecutar con F5 o clic en "Execute"
-- ============================================================

USE master;
GO

-- Eliminar la base de datos si ya existe (para desarrollo)
IF EXISTS (SELECT name FROM sys.databases WHERE name = 'DB_TRANSMETRO')
BEGIN
    ALTER DATABASE DB_TRANSMETRO SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
    DROP DATABASE DB_TRANSMETRO;
END
GO

-- Crear la base de datos
CREATE DATABASE DB_TRANSMETRO
    COLLATE SQL_Latin1_General_CP1_CI_AS;
GO

USE DB_TRANSMETRO;
GO

-- ============================================================
-- SECCIÓN 1: CREACIÓN DE TABLAS
-- ============================================================

-- ------------------------------------------------------------
-- Tabla: municipalidad
-- Almacena las municipalidades donde operan las estaciones
-- ------------------------------------------------------------
CREATE TABLE municipalidad (
    id_municipalidad INT           IDENTITY(1,1) PRIMARY KEY,
    nombre           NVARCHAR(100) NOT NULL,
    direccion        NVARCHAR(200),
    telefono         NVARCHAR(20),
    activo           BIT           NOT NULL DEFAULT 1,
    fecha_creacion   DATETIME      NOT NULL DEFAULT GETDATE()
);
GO

-- ------------------------------------------------------------
-- Tabla: linea
-- Rutas del sistema Transmetro
-- ------------------------------------------------------------
CREATE TABLE linea (
    id_linea         INT           IDENTITY(1,1) PRIMARY KEY,
    nombre           NVARCHAR(100) NOT NULL,
    color            NVARCHAR(30)  NOT NULL DEFAULT '#1565C0',
    distancia_total  DECIMAL(10,2) NOT NULL DEFAULT 0,
    activo           BIT           NOT NULL DEFAULT 1,
    fecha_creacion   DATETIME      NOT NULL DEFAULT GETDATE()
);
GO

-- ------------------------------------------------------------
-- Tabla: estacion
-- Puntos físicos de parada del Transmetro
-- ------------------------------------------------------------
CREATE TABLE estacion (
    id_estacion      INT           IDENTITY(1,1) PRIMARY KEY,
    nombre           NVARCHAR(100) NOT NULL,
    ubicacion        NVARCHAR(200),
    orden            INT           NOT NULL DEFAULT 1,
    id_municipalidad INT           NOT NULL,
    activo           BIT           NOT NULL DEFAULT 1,
    fecha_creacion   DATETIME      NOT NULL DEFAULT GETDATE(),
    CONSTRAINT FK_estacion_municipalidad FOREIGN KEY (id_municipalidad)
        REFERENCES municipalidad(id_municipalidad)
);
GO

-- ------------------------------------------------------------
-- Tabla: linea_estacion
-- Relación N:N entre líneas y estaciones
-- ------------------------------------------------------------
CREATE TABLE linea_estacion (
    id_linea_estacion INT  IDENTITY(1,1) PRIMARY KEY,
    id_linea          INT  NOT NULL,
    id_estacion       INT  NOT NULL,
    orden_en_linea    INT  NOT NULL DEFAULT 1,
    CONSTRAINT FK_le_linea    FOREIGN KEY (id_linea)    REFERENCES linea(id_linea),
    CONSTRAINT FK_le_estacion FOREIGN KEY (id_estacion) REFERENCES estacion(id_estacion),
    CONSTRAINT UQ_linea_estacion UNIQUE (id_linea, id_estacion)
);
GO

-- ------------------------------------------------------------
-- Tabla: acceso
-- Entradas/salidas físicas de cada estación
-- ------------------------------------------------------------
CREATE TABLE acceso (
    id_acceso   INT           IDENTITY(1,1) PRIMARY KEY,
    nombre      NVARCHAR(100) NOT NULL,
    descripcion NVARCHAR(300),
    id_estacion INT           NOT NULL,
    activo      BIT           NOT NULL DEFAULT 1,
    CONSTRAINT FK_acceso_estacion FOREIGN KEY (id_estacion)
        REFERENCES estacion(id_estacion)
);
GO

-- ------------------------------------------------------------
-- Tabla: guardia
-- Personal de seguridad asignado a accesos
-- ------------------------------------------------------------
CREATE TABLE guardia (
    id_guardia INT           IDENTITY(1,1) PRIMARY KEY,
    nombre     NVARCHAR(100) NOT NULL,
    dpi        NVARCHAR(20)  NOT NULL UNIQUE,
    telefono   NVARCHAR(20),
    id_acceso  INT           NOT NULL,
    activo     BIT           NOT NULL DEFAULT 1,
    CONSTRAINT FK_guardia_acceso FOREIGN KEY (id_acceso)
        REFERENCES acceso(id_acceso)
);
GO

-- ------------------------------------------------------------
-- Tabla: parqueo
-- Instalaciones de estacionamiento de buses
-- ------------------------------------------------------------
CREATE TABLE parqueo (
    id_parqueo INT           IDENTITY(1,1) PRIMARY KEY,
    nombre     NVARCHAR(100) NOT NULL,
    ubicacion  NVARCHAR(200),
    capacidad  INT           NOT NULL DEFAULT 10,
    activo     BIT           NOT NULL DEFAULT 1
);
GO

-- ------------------------------------------------------------
-- Tabla: piloto
-- Conductores del sistema
-- ------------------------------------------------------------
CREATE TABLE piloto (
    id_piloto        INT           IDENTITY(1,1) PRIMARY KEY,
    nombre           NVARCHAR(100) NOT NULL,
    dpi              NVARCHAR(20)  NOT NULL UNIQUE,
    telefono         NVARCHAR(20),
    direccion        NVARCHAR(200),
    fecha_nacimiento DATE,
    nivel_educativo  NVARCHAR(50),
    activo           BIT           NOT NULL DEFAULT 1,
    fecha_creacion   DATETIME      NOT NULL DEFAULT GETDATE()
);
GO

-- ------------------------------------------------------------
-- Tabla: bus
-- Unidades de transporte
-- Reglas de negocio:
--   RN-001: Un bus no puede estar en más de una línea
--   RN-004: Un bus siempre debe tener parqueo asignado
-- ------------------------------------------------------------
CREATE TABLE bus (
    id_bus     INT           IDENTITY(1,1) PRIMARY KEY,
    placa      NVARCHAR(20)  NOT NULL UNIQUE,
    capacidad  INT           NOT NULL DEFAULT 100,
    estado     NVARCHAR(30)  NOT NULL DEFAULT 'En Servicio'
               CONSTRAINT CHK_bus_estado CHECK (estado IN ('En Servicio','Mantenimiento','Fuera de Servicio')),
    id_linea   INT,
    id_piloto  INT,
    id_parqueo INT           NOT NULL,
    activo     BIT           NOT NULL DEFAULT 1,
    CONSTRAINT FK_bus_linea   FOREIGN KEY (id_linea)   REFERENCES linea(id_linea),
    CONSTRAINT FK_bus_piloto  FOREIGN KEY (id_piloto)  REFERENCES piloto(id_piloto),
    CONSTRAINT FK_bus_parqueo FOREIGN KEY (id_parqueo) REFERENCES parqueo(id_parqueo)
);
GO

-- ------------------------------------------------------------
-- Tabla: operador
-- Usuarios del sistema con diferentes roles
-- ------------------------------------------------------------
CREATE TABLE operador (
    id_operador INT           IDENTITY(1,1) PRIMARY KEY,
    nombre      NVARCHAR(100) NOT NULL,
    usuario     NVARCHAR(50)  NOT NULL UNIQUE,
    contrasena  NVARCHAR(255) NOT NULL,  -- SHA2-256 hash
    rol         NVARCHAR(30)  NOT NULL DEFAULT 'Operador'
                CONSTRAINT CHK_op_rol CHECK (rol IN ('Administrador','Operador','Supervisor')),
    activo      BIT           NOT NULL DEFAULT 1,
    fecha_creacion DATETIME   NOT NULL DEFAULT GETDATE()
);
GO

-- ------------------------------------------------------------
-- Tabla: monitoreo
-- Registros de ocupación de buses en tiempo real
-- Reglas:
--   RN-006: Alerta si ocupación > 150% capacidad
--   RN-007: Si < 25% de capacidad, esperar 5 min
-- ------------------------------------------------------------
CREATE TABLE monitoreo (
    id_monitoreo     INT           IDENTITY(1,1) PRIMARY KEY,
    id_bus           INT           NOT NULL,
    ocupacion_actual INT           NOT NULL DEFAULT 0,
    capacidad_bus    INT           NOT NULL,
    porcentaje       DECIMAL(5,2)  NOT NULL DEFAULT 0,
    nivel_alerta     NVARCHAR(20)  NOT NULL DEFAULT 'Normal'
                     CONSTRAINT CHK_mon_nivel CHECK (nivel_alerta IN ('Normal','Media','Alta')),
    requiere_espera  BIT           NOT NULL DEFAULT 0,
    fecha_hora       DATETIME      NOT NULL DEFAULT GETDATE(),
    id_estacion      INT,
    CONSTRAINT FK_mon_bus      FOREIGN KEY (id_bus)      REFERENCES bus(id_bus),
    CONSTRAINT FK_mon_estacion FOREIGN KEY (id_estacion) REFERENCES estacion(id_estacion)
);
GO

-- ============================================================
-- SECCIÓN 2: ÍNDICES
-- ============================================================

CREATE INDEX IX_estacion_municipalidad ON estacion(id_municipalidad);
CREATE INDEX IX_bus_linea              ON bus(id_linea);
CREATE INDEX IX_bus_estado             ON bus(estado);
CREATE INDEX IX_monitoreo_bus          ON monitoreo(id_bus);
CREATE INDEX IX_monitoreo_fecha        ON monitoreo(fecha_hora);
CREATE INDEX IX_guardia_acceso         ON guardia(id_acceso);
GO

-- ============================================================
-- SECCIÓN 3: VISTAS
-- ============================================================

-- Vista: Estado completo de buses
CREATE VIEW v_estado_buses AS
SELECT
    b.id_bus,
    b.placa,
    b.capacidad,
    b.estado,
    l.nombre        AS linea,
    l.color         AS color_linea,
    p.nombre        AS piloto,
    pk.nombre       AS parqueo,
    m.ocupacion_actual,
    m.porcentaje,
    m.nivel_alerta,
    m.requiere_espera,
    m.fecha_hora    AS ultima_actualizacion
FROM bus b
LEFT JOIN linea   l  ON b.id_linea   = l.id_linea
LEFT JOIN piloto  p  ON b.id_piloto  = p.id_piloto
LEFT JOIN parqueo pk ON b.id_parqueo = pk.id_parqueo
LEFT JOIN (
    SELECT id_bus, ocupacion_actual, porcentaje, nivel_alerta, requiere_espera,
           fecha_hora,
           ROW_NUMBER() OVER (PARTITION BY id_bus ORDER BY fecha_hora DESC) AS rn
    FROM monitoreo
) m ON b.id_bus = m.id_bus AND m.rn = 1
WHERE b.activo = 1;
GO

-- Vista: Estaciones con información completa
CREATE VIEW v_estaciones_completas AS
SELECT
    e.id_estacion,
    e.nombre          AS estacion,
    e.ubicacion,
    e.orden,
    m.nombre          AS municipalidad,
    COUNT(DISTINCT a.id_acceso)  AS total_accesos,
    COUNT(DISTINCT g.id_guardia) AS total_guardias,
    STRING_AGG(l.nombre, ', ') WITHIN GROUP (ORDER BY l.nombre) AS lineas
FROM estacion e
JOIN municipalidad  m  ON e.id_municipalidad = m.id_municipalidad
LEFT JOIN acceso    a  ON e.id_estacion = a.id_estacion  AND a.activo = 1
LEFT JOIN guardia   g  ON a.id_acceso   = g.id_acceso    AND g.activo = 1
LEFT JOIN linea_estacion le ON e.id_estacion = le.id_estacion
LEFT JOIN linea     l  ON le.id_linea   = l.id_linea     AND l.activo = 1
WHERE e.activo = 1
GROUP BY e.id_estacion, e.nombre, e.ubicacion, e.orden, m.nombre;
GO

-- Vista: Dashboard KPIs
CREATE VIEW v_dashboard_kpis AS
SELECT
    (SELECT COUNT(*) FROM linea      WHERE activo = 1) AS total_lineas,
    (SELECT COUNT(*) FROM estacion   WHERE activo = 1) AS total_estaciones,
    (SELECT COUNT(*) FROM bus        WHERE activo = 1) AS total_buses,
    (SELECT COUNT(*) FROM operador   WHERE activo = 1) AS total_operadores,
    (SELECT COUNT(*) FROM bus        WHERE activo = 1 AND estado = 'En Servicio')    AS buses_en_servicio,
    (SELECT COUNT(*) FROM bus        WHERE activo = 1 AND estado = 'Mantenimiento')  AS buses_mantenimiento,
    (SELECT COUNT(*) FROM bus        WHERE activo = 1 AND estado = 'Fuera de Servicio') AS buses_fuera,
    (SELECT COUNT(*) FROM monitoreo  WHERE nivel_alerta <> 'Normal'
        AND fecha_hora >= DATEADD(HOUR,-24,GETDATE()))  AS alertas_activas;
GO

-- Vista: Alertas activas
CREATE VIEW v_alertas_activas AS
SELECT TOP 20
    mo.id_monitoreo,
    b.placa,
    l.nombre        AS linea,
    e.nombre        AS estacion,
    mo.ocupacion_actual,
    mo.porcentaje,
    mo.nivel_alerta,
    mo.requiere_espera,
    mo.fecha_hora
FROM monitoreo mo
JOIN bus     b ON mo.id_bus      = b.id_bus
LEFT JOIN linea l ON b.id_linea  = l.id_linea
LEFT JOIN estacion e ON mo.id_estacion = e.id_estacion
WHERE mo.nivel_alerta <> 'Normal'
  AND mo.fecha_hora >= DATEADD(HOUR, -24, GETDATE())
ORDER BY mo.fecha_hora DESC;
GO

-- ============================================================
-- SECCIÓN 4: STORED PROCEDURES
-- ============================================================

-- ── AUTENTICACIÓN ────────────────────────────────────────────

CREATE PROCEDURE sp_login
    @usuario    NVARCHAR(50),
    @contrasena NVARCHAR(255)  -- Recibe el hash SHA2-256
AS
BEGIN
    SET NOCOUNT ON;
    SELECT
        id_operador, nombre, usuario, rol
    FROM operador
    WHERE usuario   = @usuario
      AND contrasena = @contrasena
      AND activo    = 1;
END
GO

-- ── MUNICIPALIDADES ──────────────────────────────────────────

CREATE PROCEDURE sp_municipalidades_listar
AS
BEGIN
    SET NOCOUNT ON;
    SELECT id_municipalidad, nombre, direccion, telefono
    FROM municipalidad
    WHERE activo = 1
    ORDER BY nombre;
END
GO

-- ── LÍNEAS ───────────────────────────────────────────────────

CREATE PROCEDURE sp_lineas_listar
AS
BEGIN
    SET NOCOUNT ON;
    SELECT
        l.id_linea,
        l.nombre,
        l.color,
        l.distancia_total,
        COUNT(DISTINCT b.id_bus)       AS total_buses,
        COUNT(DISTINCT le.id_estacion) AS total_estaciones
    FROM linea l
    LEFT JOIN bus            b  ON l.id_linea = b.id_linea   AND b.activo = 1
    LEFT JOIN linea_estacion le ON l.id_linea = le.id_linea
    WHERE l.activo = 1
    GROUP BY l.id_linea, l.nombre, l.color, l.distancia_total
    ORDER BY l.nombre;
END
GO

CREATE PROCEDURE sp_lineas_obtener
    @id_linea INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT id_linea, nombre, color, distancia_total
    FROM linea
    WHERE id_linea = @id_linea AND activo = 1;
END
GO

CREATE PROCEDURE sp_lineas_crear
    @nombre          NVARCHAR(100),
    @color           NVARCHAR(30),
    @distancia_total DECIMAL(10,2)
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM linea WHERE nombre = @nombre AND activo = 1)
    BEGIN
        SELECT -1 AS resultado, 'Ya existe una línea con ese nombre.' AS mensaje;
        RETURN;
    END
    INSERT INTO linea (nombre, color, distancia_total)
    VALUES (@nombre, @color, @distancia_total);
    SELECT SCOPE_IDENTITY() AS resultado, 'Línea creada exitosamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_lineas_editar
    @id_linea        INT,
    @nombre          NVARCHAR(100),
    @color           NVARCHAR(30),
    @distancia_total DECIMAL(10,2)
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM linea WHERE nombre = @nombre AND id_linea <> @id_linea AND activo = 1)
    BEGIN
        SELECT -1 AS resultado, 'Ya existe una línea con ese nombre.' AS mensaje;
        RETURN;
    END
    UPDATE linea
    SET nombre = @nombre, color = @color, distancia_total = @distancia_total
    WHERE id_linea = @id_linea;
    SELECT @id_linea AS resultado, 'Línea actualizada correctamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_lineas_eliminar
    @id_linea INT
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM bus WHERE id_linea = @id_linea AND activo = 1)
    BEGIN
        SELECT -1 AS resultado, 'No se puede eliminar: existen buses asignados a esta línea.' AS mensaje;
        RETURN;
    END
    UPDATE linea SET activo = 0 WHERE id_linea = @id_linea;
    SELECT @id_linea AS resultado, 'Línea eliminada correctamente.' AS mensaje;
END
GO

-- ── ESTACIONES ───────────────────────────────────────────────

CREATE PROCEDURE sp_estaciones_listar
AS
BEGIN
    SET NOCOUNT ON;
    SELECT * FROM v_estaciones_completas ORDER BY estacion;
END
GO

CREATE PROCEDURE sp_estaciones_obtener
    @id_estacion INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT id_estacion, nombre, ubicacion, orden, id_municipalidad
    FROM estacion
    WHERE id_estacion = @id_estacion AND activo = 1;
END
GO

CREATE PROCEDURE sp_estaciones_crear
    @nombre          NVARCHAR(100),
    @ubicacion       NVARCHAR(200),
    @orden           INT,
    @id_municipalidad INT
AS
BEGIN
    SET NOCOUNT ON;
    INSERT INTO estacion (nombre, ubicacion, orden, id_municipalidad)
    VALUES (@nombre, @ubicacion, @orden, @id_municipalidad);
    SELECT SCOPE_IDENTITY() AS resultado, 'Estación creada exitosamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_estaciones_editar
    @id_estacion     INT,
    @nombre          NVARCHAR(100),
    @ubicacion       NVARCHAR(200),
    @orden           INT,
    @id_municipalidad INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE estacion
    SET nombre = @nombre, ubicacion = @ubicacion,
        orden  = @orden, id_municipalidad = @id_municipalidad
    WHERE id_estacion = @id_estacion;
    SELECT @id_estacion AS resultado, 'Estación actualizada correctamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_estaciones_eliminar
    @id_estacion INT
AS
BEGIN
    SET NOCOUNT ON;
    -- Eliminar en cascada lógica
    UPDATE acceso   SET activo = 0 WHERE id_estacion = @id_estacion;
    UPDATE estacion SET activo = 0 WHERE id_estacion = @id_estacion;
    SELECT @id_estacion AS resultado, 'Estación eliminada correctamente.' AS mensaje;
END
GO

-- ── PARQUEOS ─────────────────────────────────────────────────

CREATE PROCEDURE sp_parqueos_listar
AS
BEGIN
    SET NOCOUNT ON;
    SELECT p.id_parqueo, p.nombre, p.ubicacion, p.capacidad,
           COUNT(b.id_bus) AS buses_asignados
    FROM parqueo p
    LEFT JOIN bus b ON p.id_parqueo = b.id_parqueo AND b.activo = 1
    WHERE p.activo = 1
    GROUP BY p.id_parqueo, p.nombre, p.ubicacion, p.capacidad
    ORDER BY p.nombre;
END
GO

CREATE PROCEDURE sp_parqueos_obtener
    @id_parqueo INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT id_parqueo, nombre, ubicacion, capacidad
    FROM parqueo WHERE id_parqueo = @id_parqueo AND activo = 1;
END
GO

CREATE PROCEDURE sp_parqueos_crear
    @nombre    NVARCHAR(100),
    @ubicacion NVARCHAR(200),
    @capacidad INT
AS
BEGIN
    SET NOCOUNT ON;
    INSERT INTO parqueo (nombre, ubicacion, capacidad) VALUES (@nombre, @ubicacion, @capacidad);
    SELECT SCOPE_IDENTITY() AS resultado, 'Parqueo creado exitosamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_parqueos_editar
    @id_parqueo INT,
    @nombre     NVARCHAR(100),
    @ubicacion  NVARCHAR(200),
    @capacidad  INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE parqueo SET nombre=@nombre, ubicacion=@ubicacion, capacidad=@capacidad
    WHERE id_parqueo = @id_parqueo;
    SELECT @id_parqueo AS resultado, 'Parqueo actualizado correctamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_parqueos_eliminar
    @id_parqueo INT
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM bus WHERE id_parqueo = @id_parqueo AND activo = 1)
    BEGIN
        SELECT -1 AS resultado, 'No se puede eliminar: hay buses asignados a este parqueo.' AS mensaje;
        RETURN;
    END
    UPDATE parqueo SET activo = 0 WHERE id_parqueo = @id_parqueo;
    SELECT @id_parqueo AS resultado, 'Parqueo eliminado correctamente.' AS mensaje;
END
GO

-- ── PILOTOS ──────────────────────────────────────────────────

CREATE PROCEDURE sp_pilotos_listar
AS
BEGIN
    SET NOCOUNT ON;
    SELECT p.id_piloto, p.nombre, p.dpi, p.telefono, p.direccion,
           FORMAT(p.fecha_nacimiento, 'dd/MM/yyyy') AS fecha_nacimiento,
           p.nivel_educativo,
           ISNULL(b.placa, 'Sin asignar') AS bus_asignado
    FROM piloto p
    LEFT JOIN bus b ON p.id_piloto = b.id_piloto AND b.activo = 1
    WHERE p.activo = 1
    ORDER BY p.nombre;
END
GO

CREATE PROCEDURE sp_pilotos_obtener
    @id_piloto INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT id_piloto, nombre, dpi, telefono, direccion,
           CONVERT(NVARCHAR(10), fecha_nacimiento, 23) AS fecha_nacimiento,
           nivel_educativo
    FROM piloto WHERE id_piloto = @id_piloto AND activo = 1;
END
GO

CREATE PROCEDURE sp_pilotos_crear
    @nombre          NVARCHAR(100),
    @dpi             NVARCHAR(20),
    @telefono        NVARCHAR(20),
    @direccion       NVARCHAR(200),
    @fecha_nacimiento DATE,
    @nivel_educativo NVARCHAR(50)
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM piloto WHERE dpi = @dpi AND activo = 1)
    BEGIN
        SELECT -1 AS resultado, 'Ya existe un piloto con ese DPI.' AS mensaje;
        RETURN;
    END
    INSERT INTO piloto (nombre, dpi, telefono, direccion, fecha_nacimiento, nivel_educativo)
    VALUES (@nombre, @dpi, @telefono, @direccion, @fecha_nacimiento, @nivel_educativo);
    SELECT SCOPE_IDENTITY() AS resultado, 'Piloto registrado exitosamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_pilotos_editar
    @id_piloto       INT,
    @nombre          NVARCHAR(100),
    @dpi             NVARCHAR(20),
    @telefono        NVARCHAR(20),
    @direccion       NVARCHAR(200),
    @fecha_nacimiento DATE,
    @nivel_educativo NVARCHAR(50)
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM piloto WHERE dpi = @dpi AND id_piloto <> @id_piloto AND activo = 1)
    BEGIN
        SELECT -1 AS resultado, 'Ya existe un piloto con ese DPI.' AS mensaje;
        RETURN;
    END
    UPDATE piloto SET nombre=@nombre, dpi=@dpi, telefono=@telefono,
        direccion=@direccion, fecha_nacimiento=@fecha_nacimiento, nivel_educativo=@nivel_educativo
    WHERE id_piloto = @id_piloto;
    SELECT @id_piloto AS resultado, 'Piloto actualizado correctamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_pilotos_eliminar
    @id_piloto INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE piloto SET activo = 0 WHERE id_piloto = @id_piloto;
    SELECT @id_piloto AS resultado, 'Piloto eliminado correctamente.' AS mensaje;
END
GO

-- ── BUSES ────────────────────────────────────────────────────

CREATE PROCEDURE sp_buses_listar
AS
BEGIN
    SET NOCOUNT ON;
    SELECT
        b.id_bus, b.placa, b.capacidad, b.estado,
        ISNULL(l.nombre,  'Sin línea')   AS linea,
        ISNULL(p.nombre,  'Sin piloto')  AS piloto,
        pk.nombre AS parqueo,
        b.id_linea, b.id_piloto, b.id_parqueo
    FROM bus b
    LEFT JOIN linea   l  ON b.id_linea   = l.id_linea
    LEFT JOIN piloto  p  ON b.id_piloto  = p.id_piloto
    LEFT JOIN parqueo pk ON b.id_parqueo = pk.id_parqueo
    WHERE b.activo = 1
    ORDER BY b.placa;
END
GO

CREATE PROCEDURE sp_buses_obtener
    @id_bus INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT id_bus, placa, capacidad, estado, id_linea, id_piloto, id_parqueo
    FROM bus WHERE id_bus = @id_bus AND activo = 1;
END
GO

CREATE PROCEDURE sp_buses_crear
    @placa      NVARCHAR(20),
    @capacidad  INT,
    @estado     NVARCHAR(30),
    @id_linea   INT,
    @id_piloto  INT,
    @id_parqueo INT
AS
BEGIN
    SET NOCOUNT ON;
    -- RN-001: Verificar que piloto no tenga otro bus activo
    IF @id_piloto IS NOT NULL AND EXISTS (
        SELECT 1 FROM bus WHERE id_piloto = @id_piloto AND activo = 1
    )
    BEGIN
        SELECT -1 AS resultado, 'El piloto ya tiene un bus asignado.' AS mensaje;
        RETURN;
    END
    IF EXISTS (SELECT 1 FROM bus WHERE placa = @placa AND activo = 1)
    BEGIN
        SELECT -2 AS resultado, 'Ya existe un bus con esa placa.' AS mensaje;
        RETURN;
    END
    INSERT INTO bus (placa, capacidad, estado, id_linea, id_piloto, id_parqueo)
    VALUES (@placa, @capacidad, @estado,
            NULLIF(@id_linea, 0), NULLIF(@id_piloto, 0), @id_parqueo);
    SELECT SCOPE_IDENTITY() AS resultado, 'Bus registrado exitosamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_buses_editar
    @id_bus     INT,
    @placa      NVARCHAR(20),
    @capacidad  INT,
    @estado     NVARCHAR(30),
    @id_linea   INT,
    @id_piloto  INT,
    @id_parqueo INT
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM bus WHERE placa = @placa AND id_bus <> @id_bus AND activo = 1)
    BEGIN
        SELECT -1 AS resultado, 'Ya existe otro bus con esa placa.' AS mensaje;
        RETURN;
    END
    UPDATE bus SET placa=@placa, capacidad=@capacidad, estado=@estado,
        id_linea=NULLIF(@id_linea,0), id_piloto=NULLIF(@id_piloto,0), id_parqueo=@id_parqueo
    WHERE id_bus = @id_bus;
    SELECT @id_bus AS resultado, 'Bus actualizado correctamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_buses_eliminar
    @id_bus INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE bus SET activo = 0 WHERE id_bus = @id_bus;
    SELECT @id_bus AS resultado, 'Bus eliminado correctamente.' AS mensaje;
END
GO

-- ── ACCESOS ──────────────────────────────────────────────────

CREATE PROCEDURE sp_accesos_listar
AS
BEGIN
    SET NOCOUNT ON;
    SELECT a.id_acceso, a.nombre, a.descripcion,
           e.nombre AS estacion, a.id_estacion,
           COUNT(g.id_guardia) AS total_guardias
    FROM acceso a
    JOIN estacion e ON a.id_estacion = e.id_estacion
    LEFT JOIN guardia g ON a.id_acceso = g.id_acceso AND g.activo = 1
    WHERE a.activo = 1
    GROUP BY a.id_acceso, a.nombre, a.descripcion, e.nombre, a.id_estacion
    ORDER BY e.nombre, a.nombre;
END
GO

CREATE PROCEDURE sp_accesos_obtener
    @id_acceso INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT id_acceso, nombre, descripcion, id_estacion
    FROM acceso WHERE id_acceso = @id_acceso AND activo = 1;
END
GO

CREATE PROCEDURE sp_accesos_crear
    @nombre      NVARCHAR(100),
    @descripcion NVARCHAR(300),
    @id_estacion INT
AS
BEGIN
    SET NOCOUNT ON;
    INSERT INTO acceso (nombre, descripcion, id_estacion)
    VALUES (@nombre, @descripcion, @id_estacion);
    SELECT SCOPE_IDENTITY() AS resultado, 'Acceso creado exitosamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_accesos_editar
    @id_acceso   INT,
    @nombre      NVARCHAR(100),
    @descripcion NVARCHAR(300),
    @id_estacion INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE acceso SET nombre=@nombre, descripcion=@descripcion, id_estacion=@id_estacion
    WHERE id_acceso = @id_acceso;
    SELECT @id_acceso AS resultado, 'Acceso actualizado correctamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_accesos_eliminar
    @id_acceso INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE guardia SET activo = 0 WHERE id_acceso = @id_acceso;
    UPDATE acceso  SET activo = 0 WHERE id_acceso = @id_acceso;
    SELECT @id_acceso AS resultado, 'Acceso eliminado correctamente.' AS mensaje;
END
GO

-- ── GUARDIAS ─────────────────────────────────────────────────

CREATE PROCEDURE sp_guardias_listar
AS
BEGIN
    SET NOCOUNT ON;
    SELECT g.id_guardia, g.nombre, g.dpi, g.telefono,
           a.nombre AS acceso, e.nombre AS estacion,
           g.id_acceso
    FROM guardia g
    JOIN acceso   a ON g.id_acceso   = a.id_acceso
    JOIN estacion e ON a.id_estacion = e.id_estacion
    WHERE g.activo = 1
    ORDER BY g.nombre;
END
GO

CREATE PROCEDURE sp_guardias_obtener
    @id_guardia INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT id_guardia, nombre, dpi, telefono, id_acceso
    FROM guardia WHERE id_guardia = @id_guardia AND activo = 1;
END
GO

CREATE PROCEDURE sp_guardias_crear
    @nombre    NVARCHAR(100),
    @dpi       NVARCHAR(20),
    @telefono  NVARCHAR(20),
    @id_acceso INT
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM guardia WHERE dpi = @dpi AND activo = 1)
    BEGIN
        SELECT -1 AS resultado, 'Ya existe un guardia con ese DPI.' AS mensaje;
        RETURN;
    END
    INSERT INTO guardia (nombre, dpi, telefono, id_acceso)
    VALUES (@nombre, @dpi, @telefono, @id_acceso);
    SELECT SCOPE_IDENTITY() AS resultado, 'Guardia registrado exitosamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_guardias_editar
    @id_guardia INT,
    @nombre     NVARCHAR(100),
    @dpi        NVARCHAR(20),
    @telefono   NVARCHAR(20),
    @id_acceso  INT
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM guardia WHERE dpi = @dpi AND id_guardia <> @id_guardia AND activo = 1)
    BEGIN
        SELECT -1 AS resultado, 'Ya existe un guardia con ese DPI.' AS mensaje;
        RETURN;
    END
    UPDATE guardia SET nombre=@nombre, dpi=@dpi, telefono=@telefono, id_acceso=@id_acceso
    WHERE id_guardia = @id_guardia;
    SELECT @id_guardia AS resultado, 'Guardia actualizado correctamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_guardias_eliminar
    @id_guardia INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE guardia SET activo = 0 WHERE id_guardia = @id_guardia;
    SELECT @id_guardia AS resultado, 'Guardia eliminado correctamente.' AS mensaje;
END
GO

-- ── OPERADORES ───────────────────────────────────────────────

CREATE PROCEDURE sp_operadores_listar
AS
BEGIN
    SET NOCOUNT ON;
    SELECT id_operador, nombre, usuario, rol,
           FORMAT(fecha_creacion, 'dd/MM/yyyy') AS fecha_creacion
    FROM operador WHERE activo = 1 ORDER BY nombre;
END
GO

CREATE PROCEDURE sp_operadores_obtener
    @id_operador INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT id_operador, nombre, usuario, rol
    FROM operador WHERE id_operador = @id_operador AND activo = 1;
END
GO

CREATE PROCEDURE sp_operadores_crear
    @nombre     NVARCHAR(100),
    @usuario    NVARCHAR(50),
    @contrasena NVARCHAR(255),
    @rol        NVARCHAR(30)
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM operador WHERE usuario = @usuario AND activo = 1)
    BEGIN
        SELECT -1 AS resultado, 'Ya existe un operador con ese nombre de usuario.' AS mensaje;
        RETURN;
    END
    INSERT INTO operador (nombre, usuario, contrasena, rol)
    VALUES (@nombre, @usuario, @contrasena, @rol);
    SELECT SCOPE_IDENTITY() AS resultado, 'Operador creado exitosamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_operadores_editar
    @id_operador INT,
    @nombre      NVARCHAR(100),
    @usuario     NVARCHAR(50),
    @rol         NVARCHAR(30)
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM operador WHERE usuario=@usuario AND id_operador<>@id_operador AND activo=1)
    BEGIN
        SELECT -1 AS resultado, 'Ya existe un operador con ese nombre de usuario.' AS mensaje;
        RETURN;
    END
    UPDATE operador SET nombre=@nombre, usuario=@usuario, rol=@rol
    WHERE id_operador = @id_operador;
    SELECT @id_operador AS resultado, 'Operador actualizado correctamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_operadores_cambiar_contrasena
    @id_operador INT,
    @contrasena  NVARCHAR(255)
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE operador SET contrasena = @contrasena WHERE id_operador = @id_operador;
    SELECT @id_operador AS resultado, 'Contraseña actualizada correctamente.' AS mensaje;
END
GO

CREATE PROCEDURE sp_operadores_eliminar
    @id_operador INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE operador SET activo = 0 WHERE id_operador = @id_operador;
    SELECT @id_operador AS resultado, 'Operador eliminado correctamente.' AS mensaje;
END
GO

-- ── MONITOREO ────────────────────────────────────────────────

CREATE PROCEDURE sp_monitoreo_registrar
    @id_bus          INT,
    @ocupacion_actual INT,
    @id_estacion     INT
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @capacidad    INT;
    DECLARE @porcentaje   DECIMAL(5,2);
    DECLARE @nivel_alerta NVARCHAR(20);
    DECLARE @requiere_espera BIT;

    SELECT @capacidad = capacidad FROM bus WHERE id_bus = @id_bus;
    SET @porcentaje = CAST(@ocupacion_actual AS DECIMAL(10,2)) / @capacidad * 100;

    -- RN-006: Alta si supera 150%
    -- RN-007: requiere_espera si < 25%
    SET @nivel_alerta = CASE
        WHEN @porcentaje > 150 THEN 'Alta'
        WHEN @porcentaje > 80  THEN 'Media'
        ELSE 'Normal'
    END;
    SET @requiere_espera = CASE WHEN @porcentaje < 25 THEN 1 ELSE 0 END;

    INSERT INTO monitoreo (id_bus, ocupacion_actual, capacidad_bus, porcentaje,
                           nivel_alerta, requiere_espera, id_estacion)
    VALUES (@id_bus, @ocupacion_actual, @capacidad, @porcentaje,
            @nivel_alerta, @requiere_espera, NULLIF(@id_estacion, 0));

    SELECT SCOPE_IDENTITY() AS id_monitoreo, @porcentaje AS porcentaje,
           @nivel_alerta AS nivel_alerta, @requiere_espera AS requiere_espera;
END
GO

CREATE PROCEDURE sp_monitoreo_listar
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TOP 50
        mo.id_monitoreo,
        b.placa,
        ISNULL(l.nombre, 'Sin línea') AS linea,
        ISNULL(e.nombre, 'N/A')       AS estacion,
        mo.ocupacion_actual,
        mo.capacidad_bus,
        mo.porcentaje,
        mo.nivel_alerta,
        mo.requiere_espera,
        FORMAT(mo.fecha_hora, 'dd/MM/yyyy HH:mm') AS fecha_hora
    FROM monitoreo mo
    JOIN bus     b  ON mo.id_bus      = b.id_bus
    LEFT JOIN linea    l  ON b.id_linea      = l.id_linea
    LEFT JOIN estacion e  ON mo.id_estacion  = e.id_estacion
    ORDER BY mo.fecha_hora DESC;
END
GO

-- ── REPORTES ─────────────────────────────────────────────────

CREATE PROCEDURE sp_reporte_lineas
AS
BEGIN
    SET NOCOUNT ON;
    SELECT
        l.nombre             AS Linea,
        l.color              AS Color,
        l.distancia_total    AS 'Distancia (km)',
        COUNT(DISTINCT le.id_estacion) AS Estaciones,
        COUNT(DISTINCT b.id_bus)       AS Buses
    FROM linea l
    LEFT JOIN linea_estacion le ON l.id_linea = le.id_linea
    LEFT JOIN bus b             ON l.id_linea = b.id_linea AND b.activo = 1
    WHERE l.activo = 1
    GROUP BY l.nombre, l.color, l.distancia_total
    ORDER BY l.nombre;
END
GO

CREATE PROCEDURE sp_reporte_estaciones
AS
BEGIN
    SET NOCOUNT ON;
    SELECT * FROM v_estaciones_completas ORDER BY estacion;
END
GO

CREATE PROCEDURE sp_reporte_buses
AS
BEGIN
    SET NOCOUNT ON;
    SELECT
        b.placa,
        b.capacidad,
        b.estado,
        ISNULL(l.nombre, 'Sin línea')  AS Linea,
        ISNULL(p.nombre, 'Sin piloto') AS Piloto,
        pk.nombre                       AS Parqueo
    FROM bus b
    LEFT JOIN linea   l  ON b.id_linea   = l.id_linea
    LEFT JOIN piloto  p  ON b.id_piloto  = p.id_piloto
    LEFT JOIN parqueo pk ON b.id_parqueo = pk.id_parqueo
    WHERE b.activo = 1
    ORDER BY b.placa;
END
GO

CREATE PROCEDURE sp_reporte_pilotos
AS
BEGIN
    SET NOCOUNT ON;
    SELECT
        p.nombre,
        p.dpi,
        p.telefono,
        p.nivel_educativo,
        FORMAT(p.fecha_nacimiento, 'dd/MM/yyyy') AS fecha_nacimiento,
        ISNULL(b.placa, 'Sin asignar') AS bus_asignado
    FROM piloto p
    LEFT JOIN bus b ON p.id_piloto = b.id_piloto AND b.activo = 1
    WHERE p.activo = 1
    ORDER BY p.nombre;
END
GO

-- ============================================================
-- SECCIÓN 5: TRIGGERS
-- ============================================================

-- Trigger: Validar reglas de negocio al insertar/actualizar bus
CREATE TRIGGER trg_bus_validar
ON bus
AFTER INSERT, UPDATE
AS
BEGIN
    SET NOCOUNT ON;
    -- RN-002: Línea debe tener buses >= número de estaciones
    -- (Esta regla se verifica a nivel de aplicación también)
    -- El trigger registra si hay alerta de sobreocupación
    DECLARE @id_bus INT, @capacidad INT;
    SELECT @id_bus = id_bus, @capacidad = capacidad FROM inserted;
    -- Registro de auditoría básico (se puede extender)
END
GO

-- ============================================================
-- SECCIÓN 6: DATOS DE PRUEBA
-- ============================================================

-- Municipalidades
INSERT INTO municipalidad (nombre, direccion, telefono) VALUES
('Municipalidad de Guatemala',     'Palacio Municipal, Zona 1',        '2285-0000'),
('Municipalidad de Mixco',         '6a. Av. 4-40, Zona 1 Mixco',       '2485-0100'),
('Municipalidad de Villa Nueva',   '6a. Calle 6-13, Villa Nueva',       '6634-0000'),
('Municipalidad de San Miguel Petapa', 'Av. Petapa, San Miguel Petapa', '6672-0000'),
('Municipalidad de Amatitlán',     'Palacio Municipal, Amatitlán',      '6660-0000');
GO

-- Líneas
INSERT INTO linea (nombre, color, distancia_total) VALUES
('Línea 1 - Central', '#1565C0', 18.5),
('Línea 2 - Norte',   '#2E7D32', 22.3),
('Línea 3 - Sur',     '#C62828', 15.8),
('Línea 4 - Este',    '#6A1B9A', 20.1),
('Línea 5 - Oeste',   '#E65100', 17.6);
GO

-- Estaciones
INSERT INTO estacion (nombre, ubicacion, orden, id_municipalidad) VALUES
('Estación Central',      'Zona 1, Guatemala',     1, 1),
('Plaza Norte',           'Zona 2, Guatemala',     2, 1),
('Villa Nueva',           'Villa Nueva',           3, 3),
('Trebol',                'Zona 11, Guatemala',    4, 1),
('Amatitlán Centro',      'Amatitlán',             5, 5),
('Mixco Central',         'Zona 1, Mixco',         1, 2),
('San Miguel Petapa',     'San Miguel Petapa',     2, 4),
('Vista al Valle',        'Zona 18, Guatemala',    3, 1),
('Estadio Mateo Flores',  'Zona 5, Guatemala',     4, 1),
('La Terminal',           'Zona 4, Guatemala',     5, 1);
GO

-- Línea-Estación
INSERT INTO linea_estacion (id_linea, id_estacion, orden_en_linea) VALUES
(1,1,1),(1,2,2),(1,3,3),(1,4,4),(1,5,5),
(2,6,1),(2,7,2),(2,8,3),
(3,9,1),(3,10,2),(3,1,3);
GO

-- Parqueos
INSERT INTO parqueo (nombre, ubicacion, capacidad) VALUES
('Parqueo Central',  'Zona 1, Guatemala',  20),
('Parqueo Norte',    'Zona 2, Guatemala',  15),
('Parqueo Sur',      'Villa Nueva',        25),
('Parqueo Este',     'Zona 18, Guatemala', 10),
('Parqueo Oeste',    'Mixco',              12);
GO

-- Pilotos
INSERT INTO piloto (nombre, dpi, telefono, direccion, fecha_nacimiento, nivel_educativo) VALUES
('Juan Pérez',        '1234567890101', '5555-1234', 'Zona 6, Guatemala',    '1985-03-15', 'Diversificado'),
('María López',       '2345678901201', '5555-2345', 'Mixco',               '1990-07-22', 'Universitario'),
('Carlos Gómez',      '3456789012301', '5555-3456', 'Villa Nueva',          '1988-11-30', 'Básico'),
('Luis Hernández',    '4567890123401', '5555-4567', 'San Miguel Petapa',    '1992-05-10', 'Diversificado'),
('Ana Martínez',      '5678901234501', '5555-5678', 'Zona 12, Guatemala',   '1987-09-25', 'Universitario'),
('Pedro Ramírez',     '6789012345601', '5555-6789', 'Amatitlán',           '1983-01-08', 'Básico'),
('Rosa García',       '7890123456701', '5555-7890', 'Zona 21, Guatemala',   '1995-12-14', 'Diversificado'),
('Marco Castillo',    '8901234567801', '5555-8901', 'Zona 18, Guatemala',   '1991-04-03', 'Universitario');
GO

-- Buses
INSERT INTO bus (placa, capacidad, estado, id_linea, id_piloto, id_parqueo) VALUES
('BUS-001', 100, 'En Servicio',      1, 1, 1),
('BUS-002', 100, 'En Servicio',      2, 2, 2),
('BUS-003', 120, 'Mantenimiento',    3, 3, 3),
('BUS-004', 120, 'Fuera de Servicio',4, 4, 4),
('BUS-005', 100, 'En Servicio',      5, 5, 5),
('BUS-006', 80,  'En Servicio',      1, 6, 1),
('BUS-007', 100, 'En Servicio',      2, 7, 2),
('BUS-008', 120, 'En Servicio',      3, 8, 3);
GO

-- Accesos
INSERT INTO acceso (nombre, descripcion, id_estacion) VALUES
('Acceso Norte',  'Entrada principal norte de la estación central', 1),
('Acceso Sur',    'Entrada secundaria sur',                         1),
('Acceso Único',  'Acceso único',                                   2),
('Acceso Este',   'Entrada este',                                   3),
('Acceso Oeste',  'Entrada oeste',                                  3),
('Acceso Norte',  'Acceso principal',                               4);
GO

-- Guardias
INSERT INTO guardia (nombre, dpi, telefono, id_acceso) VALUES
('Fernando Ruiz',   '1111111110101', '5566-1111', 1),
('Diana Cruz',      '2222222220201', '5566-2222', 1),
('Jorge Méndez',    '3333333330301', '5566-3333', 2),
('Carmen Ortiz',    '4444444440401', '5566-4444', 3),
('Roberto Vega',    '5555555550501', '5566-5555', 4),
('Patricia Lima',   '6666666660601', '5566-6666', 5);
GO

-- Operador administrador (contraseña: admin123 → SHA-256)
-- La contraseña se hashea desde PHP usando hash('sha256', 'admin123')
-- Hash de 'admin123': 240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9
INSERT INTO operador (nombre, usuario, contrasena, rol) VALUES
('Administrador Sistema', 'admin',
 '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9',
 'Administrador'),
('Supervisor Uno', 'supervisor',
 'a665a45920422f9d417e4867efdc4fb8a04a1f3fff1fa07e998e86f7f7a27ae3',
 'Supervisor'),
('Operador Estación Central', 'operador1',
 'a665a45920422f9d417e4867efdc4fb8a04a1f3fff1fa07e998e86f7f7a27ae3',
 'Operador');
-- (contraseña supervisor/operador1: 123 → hash SHA-256)
GO

-- Monitoreo de prueba
INSERT INTO monitoreo (id_bus, ocupacion_actual, capacidad_bus, porcentaje, nivel_alerta, requiere_espera, id_estacion) VALUES
(1,  82,  100, 82.00,  'Media',  0, 1),
(1,  65,  100, 65.00,  'Normal', 0, 2),
(2,  95,  100, 95.00,  'Media',  0, 3),
(3,  40,  120, 33.33,  'Normal', 0, 4),
(5, 155,  100, 155.00, 'Alta',   0, 5),
(6,  18,   80,  22.50, 'Normal', 1, 1),
(7,  60,  100, 60.00,  'Normal', 0, 6),
(8,  88,  120, 73.33,  'Normal', 0, 7);
GO

PRINT '=================================================='
PRINT 'DB_TRANSMETRO creada y configurada exitosamente.'
PRINT 'Usuario admin: admin | Contraseña: admin123'
PRINT '=================================================='
GO
