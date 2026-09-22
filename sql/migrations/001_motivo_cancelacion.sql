-- ============================================================
-- Migración 001 · Fase 2
-- Añade `motivo_cancelacion` a `reservas`: cuando el admin rechaza una
-- reserva pendiente puede dejar un motivo opcional (ej. "clase llena",
-- "duplicada"). Nullable porque no siempre habrá motivo (el cliente
-- puede cancelar su propia reserva sin dar explicación).
--
-- sql/schema.sql ya incluye esta columna para instalaciones nuevas;
-- este archivo es solo para aplicar el cambio a una base de datos que
-- ya existía antes de la Fase 2 (como la tuya, con el admin ya creado).
-- ============================================================

USE mugiwara_box;

ALTER TABLE reservas
  ADD COLUMN motivo_cancelacion VARCHAR(255) NULL AFTER estado;
