-- ============================================================
-- Migración 003
-- Derecho de supresión (RGPD/LOPDGDD): el cliente puede solicitar la
-- eliminación de su cuenta desde "Mi perfil". No se borra nada
-- automáticamente — se marca la fecha de la solicitud para que el admin
-- la revise y gestione el borrado real desde el panel de Usuarios, sin
-- arriesgarse a borrar por error datos necesarios para obligaciones
-- legales pendientes (ej. una reserva reciente).
-- ============================================================

USE mugiwara_box;

ALTER TABLE usuarios
  ADD COLUMN solicitud_eliminacion DATETIME NULL AFTER activo;
