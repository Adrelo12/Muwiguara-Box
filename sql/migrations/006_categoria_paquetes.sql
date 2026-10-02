-- ============================================================
-- Migración 006
-- Categoría de paquete (socio/competidor), para poder distinguir
-- visualmente a los competidores en los listados de apuntados a una
-- clase (ver render_avatar() en php/ui-helpers.php). DEFAULT 'socio'
-- porque es la categoría mayoritaria y así cualquier paquete nuevo que
-- se añada sin especificarla no se marca como competidor por error.
-- ============================================================

USE mugiwara_box;

ALTER TABLE paquetes
  ADD COLUMN categoria ENUM('socio', 'competidor') NOT NULL DEFAULT 'socio' AFTER nombre;

UPDATE paquetes SET categoria = 'competidor'
  WHERE nombre IN ('Competidores 2', 'Competidores 3', 'Competidores 4');
