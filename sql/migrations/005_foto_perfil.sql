-- ============================================================
-- Migración 005
-- Foto de perfil subida por el cliente. Guardamos solo la ruta relativa
-- del archivo (ej. uploads/perfiles/9_1696000000.jpg) — la imagen en sí
-- vive en el sistema de ficheros, no en la base de datos. NULL = sin foto
-- propia, se muestra un avatar genérico (ver avatar_initials() en
-- php/ui-helpers.php y php/cliente/foto-perfil.php).
-- ============================================================

USE mugiwara_box;

ALTER TABLE usuarios
  ADD COLUMN foto_perfil VARCHAR(255) NULL AFTER fecha_asignacion_paquete;
