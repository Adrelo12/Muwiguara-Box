-- ============================================================
-- Migración 002
-- Elimina la aprobación manual del admin: las reservas se confirman en
-- el momento si hay plaza (o se rechazan en el momento si no la hay),
-- así que el estado 'pendiente' deja de tener sentido.
--
-- Las reservas que estuvieran 'pendiente' en el momento de aplicar esta
-- migración se confirman automáticamente (dejarlas pendientes para
-- siempre ya no tiene sentido, al no existir pantalla de aprobación).
-- Si alguna clase queda así por encima de su aforo_maximo, revísalo a
-- mano — es un caso raro (arrastrado de antes de este cambio) que la
-- migración no puede resolver por ti sin decidir a quién rechazar.
-- ============================================================

USE mugiwara_box;

UPDATE reservas SET estado = 'confirmada' WHERE estado = 'pendiente';

ALTER TABLE reservas
  MODIFY COLUMN estado ENUM('confirmada','cancelada') NOT NULL DEFAULT 'confirmada';
