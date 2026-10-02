-- ============================================================
-- Migración 004
-- Paquetes/tarifas asignados por cliente, con cupo semanal flexible
-- (sobrante acumulable entre semanas, tope 2x la cuota). Ver
-- cupo_semanal_paquete() en php/ui-helpers.php para la lógica.
--
-- sesiones_por_semana NULL = ilimitado, y también cómo se modelan los
-- Bonos (sesiones sueltas sin control de cupo semanal) — no hace falta
-- un campo aparte, "sin tope" ya es el comportamiento correcto para ellos.
-- ============================================================

USE mugiwara_box;

CREATE TABLE paquetes (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre              VARCHAR(50) NOT NULL,
  sesiones_por_semana TINYINT UNSIGNED NULL,
  precio              DECIMAL(6,2) NULL,
  UNIQUE KEY uq_paquetes_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO paquetes (nombre, sesiones_por_semana) VALUES
  ('Tarifa 2', 2),
  ('Tarifa 3', 3),
  ('Tarifa 4', 4),
  ('Ilimitada', NULL),
  ('Competidores 2', 2),
  ('Competidores 3', 3),
  ('Competidores 4', 4),
  ('Bonos', NULL);

ALTER TABLE usuarios
  ADD COLUMN paquete_id INT UNSIGNED NULL AFTER solicitud_eliminacion,
  ADD COLUMN fecha_asignacion_paquete DATETIME NULL AFTER paquete_id,
  ADD CONSTRAINT fk_usuarios_paquete
    FOREIGN KEY (paquete_id) REFERENCES paquetes(id)
    ON DELETE SET NULL;
