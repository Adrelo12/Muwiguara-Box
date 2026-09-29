# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Clientes/socios del box**: personas de Dos Hermanas y alrededores (Sevilla) interesadas en CrossFit, entrenamiento funcional o Hyrox. Visitan la web pública para informarse (horarios, tarifas, coaches) y decidir apuntarse; una vez registrados, usan el dashboard de cliente para reservar/cancelar clases, ver su historial y gestionar su cuenta.
- **El equipo del box (admin)**: gestiona clases y horarios, aforo, altas/bajas de clientes, y cancelación manual de reservas desde el panel de administración.

## Product Purpose

Sitio de marketing + sistema propio de usuarios y reservas para Mugiwara Box, que sustituye a WodBuster. Da a conocer el box y sus clases (Wod, Funcional, Open Box, Hybrid/Hyrox), y permite a los clientes registrarse y reservar plaza en clases reales con aforo limitado, mientras el admin gestiona el día a día (clases, aforo, clientes) sin depender de una plataforma de terceros. Éxito: un cliente real descubre el box, se apunta a una clase y su plaza queda confirmada sin fricción; el admin gestiona el box completo desde su propio panel.

Es, a la vez, un proyecto de negocio real (pendiente de alta fiscal antes de publicar en producción) y el TFG de Desarrollo de Aplicaciones Web (DAW) de su autor — ambos objetivos siguen vigentes a la vez, ninguno sustituye al otro.

## Positioning

Sistema de reservas propio y a medida, no una plantilla de WodBuster ni otra plataforma SaaS de terceros: confirmación automática de reservas con control de aforo a prueba de condiciones de carrera (transacción con bloqueo de fila, no una comprobación optimista en PHP), apertura de reservas semana a semana (el domingo anterior a cada semana lunes-sábado), y gestión de clientes/clases construida a medida de cómo funciona este box concreto — sin cuota mensual de terceros y con control total sobre cada regla de negocio.

## Operating Context

El box físico está en C/ Siroco 17, 41702 Dos Hermanas, Sevilla. Horario semanal real (lunes a sábado; domingo cerrado) con franjas de distintos tipos de clase y aforo propio por tipo. El admin genera el horario semana a semana y gestiona clases/aforo desde su panel; los clientes reservan desde el calendario de su dashboard, sujeto a la regla de apertura semanal. Desarrollo local con XAMPP (Apache + PHP + MySQL/MariaDB); no hay entorno de producción desplegado todavía (falta activar HTTPS y completar el alta fiscal antes de publicar).

## Capabilities and Constraints

- **Marketing público**: HTML + Tailwind CSS (Play CDN, sin build) + Alpine.js; PHP solo para el formulario de contacto (PHPMailer/SMTP) y un proxy de reseñas de Google Places.
- **Usuarios y roles** (`cliente`/`admin`) en PHP nativo (PDO + sesiones), sin frameworks — mismo stack que otro proyecto del autor ("Kaboom").
- **Reservas**: confirmación automática si hay aforo libre, de forma atómica (transacción + `SELECT ... FOR UPDATE` sobre la clase, para que dos personas pidiendo la última plaza a la vez no se la lleven las dos); ya no existe un estado "pendiente" ni aprobación manual del admin. Apertura de reservas por semana (lunes-sábado) el domingo inmediatamente anterior a partir de las 00:00 — regla que no aplica al admin.
- **Aforo real por tipo de clase**: Wod y Funcional 10 plazas; Open Box e Hybrid 5 plazas.
- **Panel de admin**: CRUD de clases (con generación masiva de horario semanal), gestión de usuarios (alta manual, baja con cancelación en cascada de reservas futuras, reactivación), listado de clases organizado por día/franja horaria, cancelación manual de una reserva ya confirmada.
- **Cumplimiento RGPD/LOPDGDD/LSSICE**: banner de cookies por categorías (conforme a la guía de la AEPD de 2023) que bloquea YouTube/Google Maps hasta que hay consentimiento, tres páginas legales completas, checkbox obligatorio de política de privacidad en el registro (validado en backend), derecho de supresión autogestionado (el cliente solicita, el admin gestiona el borrado real).
- **Accesibilidad**: auditoría real con axe-core en la sección Horarios (0 violaciones WCAG 2.0/2.1 A/AA), patrón ARIA tablist/radiogroup con roving tabindex, corrección de contraste de `.btn-primary` en toda la web.
- **Sin decidir / pendiente**: razón social y NIF reales (marcadores `[PENDIENTE]` en las páginas legales, a la espera del alta fiscal del negocio); email de contacto real por confirmar; HTTPS todavía no aplica (entorno de desarrollo local).

## Brand Commitments

- Nombre: **Mugiwara Box**. Paleta e identidad ya establecidas en `assets/js/tailwind-config.js`: naranja "brand" (`#FF5A1F`) como color principal, verde lima "hyrox" (`#CFFF04`) como acento, "ink" (`#0B0B0C`) como oscuro base. Logos ya existentes (`assets/img/icons/logo-*-transparent.png`).
- Tono: directo, motivador, sin cursilería — dirigido a gente que ya entrena o quiere empezar en CrossFit/funcional/Hyrox.
- Datos reales de contacto: C/ Siroco 17, 41702 Dos Hermanas, Sevilla · 600 265 451 · Instagram @mugiwarabox_doshermanas.

## Evidence on Hand

- Dirección, teléfono e Instagram reales, confirmados por el cliente.
- Coaches reales (Jose Fernando, Iván), pero la frase/bio exacta de cada uno en la web es todavía contenido de ejemplo.
- Fotos reales del box (hero, coaches, galería) **no entregadas todavía** — la web usa marcadores de posición; no inventar más contenido de relleno del que ya existe.
- Reseñas de Google: hasta configurar la API key real, se muestran 3 reseñas de ejemplo (fallback explícito en el código).
- El vídeo de "Cross Training" es un vídeo de stock de YouTube, no propio del box — pendiente de sustituir.

## Product Principles

1. **Sin dependencias de terceros para lo esencial**: ni frameworks de frontend/backend ni plataformas SaaS de reservas — lo que puede construirse a medida en un plazo razonable, se construye a medida.
2. **Las reglas de negocio del box mandan sobre la comodidad técnica**: aforo real por tipo de clase, apertura semanal el domingo, confirmación automática — el sistema se adapta a cómo funciona Mugiwara Box, no al revés.
3. **Buenas prácticas documentadas de verdad, no solo aplicadas**: cada decisión no evidente se explica en el código y en el README, porque este proyecto es también la base de la memoria del TFG.
4. **Privacidad y accesibilidad no son un añadido posterior**: cumplimiento RGPD/LOPDGDD/LSSICE y accesibilidad WCAG AA verificados con herramientas reales (axe-core), no solo revisados a ojo.
5. **Nunca confiar solo en el frontend**: toda regla de negocio con consecuencias (reservas, aforo, apertura semanal, checkbox de privacidad) se valida también en el backend, pensando en alguien que fuerce la petición.

## Accessibility & Inclusion

Cumplimiento WCAG 2.1 AA verificado con axe-core en la sección Horarios (0 violaciones) y corrección de contraste en `.btn-primary` en toda la web. No hay un requisito de accesibilidad más exigente documentado explícitamente por el cliente, pero el patrón establecido — auditoría real con herramientas, no solo revisión manual — debe mantenerse en trabajo de diseño futuro.
