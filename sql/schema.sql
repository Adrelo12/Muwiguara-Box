-- ============================================================
-- Mugiwara Box · Esquema de base de datos
-- Sistema propio de usuarios, roles y reservas (sustituye a WodBuster)
--
-- Motor: InnoDB en todas las tablas — es el único motor de MySQL/MariaDB
-- que soporta claves foráneas (FOREIGN KEY) con integridad referencial
-- real. MyISAM (el motor antiguo por defecto) las ignora silenciosamente.
--
-- Charset: utf8mb4 con collation utf8mb4_unicode_ci en todas las tablas
-- — utf8 "a secas" en MySQL/MariaDB es en realidad un charset de 3 bytes
-- que NO soporta emoji y da problemas con algunos caracteres; utf8mb4 es
-- el utf8 "de verdad" (4 bytes) y es la recomendación oficial desde hace
-- años. unicode_ci hace las comparaciones insensibles a mayúsculas/acentos
-- (para que "Jose" y "JOSÉ" se traten igual al comparar, por ejemplo).
-- ============================================================

CREATE DATABASE IF NOT EXISTS mugiwara_box
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE mugiwara_box;

-- ------------------------------------------------------------
-- paquetes
-- Tarifas reales del box. sesiones_por_semana NULL = ilimitado (y también
-- cómo se modelan los Bonos: son sesiones sueltas que no están sujetas al
-- control de cupo semanal de esta tabla, así que "sin tope" es
-- exactamente el comportamiento correcto para ellos, no hace falta un
-- campo aparte). precio es solo informativo, no se usa en ninguna lógica.
-- ------------------------------------------------------------
CREATE TABLE paquetes (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre              VARCHAR(50) NOT NULL,
  -- Distingue a los competidores de los socios normales en los listados
  -- de apuntados a una clase (ver render_avatar() en php/ui-helpers.php).
  -- DEFAULT 'socio': es la categoría mayoritaria, así un paquete nuevo
  -- sin categoría explícita no se marca como competidor por error.
  categoria           ENUM('socio', 'competidor') NOT NULL DEFAULT 'socio',
  sesiones_por_semana TINYINT UNSIGNED NULL,
  precio              DECIMAL(6,2) NULL,
  UNIQUE KEY uq_paquetes_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO paquetes (nombre, categoria, sesiones_por_semana) VALUES
  ('Tarifa 2', 'socio', 2),
  ('Tarifa 3', 'socio', 3),
  ('Tarifa 4', 'socio', 4),
  ('Ilimitada', 'socio', NULL),
  ('Competidores 2', 'competidor', 2),
  ('Competidores 3', 'competidor', 3),
  ('Competidores 4', 'competidor', 4),
  ('Bonos', 'socio', NULL);

-- ------------------------------------------------------------
-- usuarios
-- ------------------------------------------------------------
CREATE TABLE usuarios (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(100) NOT NULL,
  email          VARCHAR(150) NOT NULL,
  -- 255 y no 60 (lo justo para bcrypt) por si en el futuro se cambia a
  -- un algoritmo con hashes más largos (ej. Argon2, que PHP también soporta
  -- vía password_hash()) sin tener que migrar la columna.
  password_hash  VARCHAR(255) NOT NULL,
  rol            ENUM('admin','cliente') NOT NULL DEFAULT 'cliente',
  fecha_alta     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- TINYINT(1) es como MySQL/MariaDB representa un booleano; no existe
  -- un tipo BOOLEAN real, es un alias de TINYINT(1).
  activo         TINYINT(1) NOT NULL DEFAULT 1,
  -- Derecho de supresión (RGPD): NULL mientras no se ha pedido nada; se
  -- rellena con la fecha en que el cliente solicita eliminar su cuenta
  -- desde "Mi perfil". No dispara ningún borrado automático — el admin
  -- lo revisa y gestiona a mano desde Usuarios (ver README).
  solicitud_eliminacion DATETIME NULL,
  -- Paquete/tarifa asignado por el admin (NULL = sin paquete, sin control
  -- de cupo semanal). fecha_asignacion_paquete marca desde cuándo cuenta
  -- la acumulación de sobrante entre semanas — ver cupo_semanal_paquete()
  -- en php/ui-helpers.php. Se reescribe solo cuando el paquete CAMBIA
  -- (ver php/admin/usuario-paquete.php), no en cada guardado del admin.
  paquete_id     INT UNSIGNED NULL,
  fecha_asignacion_paquete DATETIME NULL,
  -- Ruta relativa (ej. uploads/perfiles/9_1696000000.jpg), NULL = sin foto
  -- propia, se muestra un avatar genérico (iniciales, ver avatar_initials()
  -- en php/ui-helpers.php). Nunca se guarda la imagen en la propia BD.
  foto_perfil    VARCHAR(255) NULL,
  UNIQUE KEY uq_usuarios_email (email),
  CONSTRAINT fk_usuarios_paquete
    FOREIGN KEY (paquete_id) REFERENCES paquetes(id)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- coaches
-- Tabla separada de `usuarios` a propósito: un coach es una ficha de
-- contenido del box (aparece en la web pública, en la sección Coaches),
-- no necesariamente una cuenta con acceso al sistema de reservas. Si en
-- el futuro un coach necesita iniciar sesión (ej. para ver quién viene a
-- su clase), se le puede enlazar una fila de `usuarios` más adelante sin
-- romper nada de lo ya construido.
-- ------------------------------------------------------------
CREATE TABLE coaches (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(100) NOT NULL,
  especialidad  VARCHAR(150) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Datos de partida: los mismos coaches reales que ya aparecen en la web.
INSERT INTO coaches (nombre, especialidad) VALUES
  ('Jose Fernando', 'Coach fundador · CrossFit L2 · Hyrox Coach'),
  ('Iván', 'Coach · CrossFit L1 · Halterofilia');

-- ------------------------------------------------------------
-- clases
-- ------------------------------------------------------------
CREATE TABLE clases (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo           ENUM('Wod','Funcional','Open Box','Hybrid') NOT NULL,
  fecha          DATE NOT NULL,
  hora_inicio    TIME NOT NULL,
  hora_fin       TIME NOT NULL,
  aforo_maximo   TINYINT UNSIGNED NOT NULL DEFAULT 15,
  coach_id       INT UNSIGNED NULL,
  KEY idx_clases_fecha (fecha),
  CONSTRAINT fk_clases_coach
    FOREIGN KEY (coach_id) REFERENCES coaches(id)
    -- Si se borra un coach, la clase no desaparece: se queda sin coach
    -- asignado en vez de perder el registro de la clase en sí.
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- reservas
--
-- Confirmación automática: al apuntarse, si hay plaza libre la reserva
-- nace directamente 'confirmada' (comprobado de forma atómica en una
-- transacción con SELECT ... FOR UPDATE sobre la fila de `clases`, para
-- que dos personas apuntándose a la vez a la última plaza no puedan
-- colarse las dos — ver php/cliente/reserva-crear.php). Si no hay plaza,
-- no se crea ninguna fila. Ya no existe el estado 'pendiente' ni la cola
-- de aprobación manual del admin (eso era el diseño original de la Fase
-- 2; se simplificó después). El admin conserva la posibilidad de
-- cancelar una reserva confirmada a mano.
--
-- UNIQUE (usuario_id, clase_id): un mismo usuario no puede tener dos
-- filas de reserva para la misma clase. Si alguien cancela y luego
-- quiere volver a apuntarse a la misma clase, hay que hacer UPDATE de
-- esa fila existente (poniendo estado='confirmada' otra vez), no INSERT
-- de una fila nueva — si no, esta restricción UNIQUE lo rechazará.
-- ------------------------------------------------------------
CREATE TABLE reservas (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id          INT UNSIGNED NOT NULL,
  clase_id            INT UNSIGNED NOT NULL,
  estado              ENUM('confirmada','cancelada') NOT NULL DEFAULT 'confirmada',
  -- Motivo opcional cuando el admin cancela una reserva a mano. Añadida
  -- en sql/migrations/001_motivo_cancelacion.sql para bases de datos que
  -- ya existían antes de esa fase.
  motivo_cancelacion  VARCHAR(255) NULL,
  fecha_reserva       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reservas_usuario_clase (usuario_id, clase_id),
  KEY idx_reservas_clase (clase_id),
  CONSTRAINT fk_reservas_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON DELETE CASCADE,
  CONSTRAINT fk_reservas_clase
    FOREIGN KEY (clase_id) REFERENCES clases(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- password_resets
--
-- Guardamos el HASH del token (SHA-256), nunca el token en claro: si la
-- base de datos se filtrase alguna vez, esas filas no servirían para
-- resetear ninguna contraseña, porque el hash no es reversible. El token
-- real solo existe en el enlace que recibe el usuario, nunca en la BD.
-- ------------------------------------------------------------
CREATE TABLE password_resets (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id  INT UNSIGNED NOT NULL,
  token_hash  VARCHAR(64) NOT NULL, -- sha256 en hexadecimal = 64 caracteres
  expira_en   DATETIME NOT NULL,
  usado       TINYINT(1) NOT NULL DEFAULT 0,
  creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_password_resets_token (token_hash),
  CONSTRAINT fk_password_resets_usuario
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
