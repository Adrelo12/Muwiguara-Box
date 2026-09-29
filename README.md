# Mugiwara Box — sitio web + sistema de reservas

Rediseño del sitio de Mugiwara Box (CrossFit, funcional e Hyrox en Dos Hermanas, Sevilla), más un sistema propio de usuarios, roles y reservas de clases que sustituye a WodBuster. HTML + Tailwind CSS (CDN) + Alpine.js para la web pública; PHP nativo (PDO + sesiones) + MySQL/MariaDB para el backend.

## Estructura

```
index.html                     Página principal (todas las secciones)
assets/
  css/style.css                 Estilos que Tailwind CDN no cubre (botones, header, etc.)
  js/app.js                     Componentes Alpine: header, horario, tarifas, FAQ, contacto, cookies
  js/reviews.js                 Fetch de reseñas de Google + carrusel
  js/tailwind-config.js         Paleta de colores y tipografías del sistema de diseño
  img/                          Fotos e iconos (ver "Pendiente antes de publicar")
php/
  reviews-proxy.php             Llama a Google Places API (New), cachea 24h, nunca expone la key
  contact.php                   Procesa el formulario de contacto vía PHPMailer (SMTP)
  PHPMailer/                    Librería PHPMailer v7.1.1 (sin Composer)
  db.php                         Conexión PDO a MySQL/MariaDB (get_pdo())
  session.php                    Arranque de sesión PHP seguro (cookies httponly, samesite, secure)
  csrf.php                       Protección CSRF (csrf_token / csrf_field / csrf_verify)
  auth/
    register.php, login.php, logout.php   Páginas de autenticación
    forgot-password.php, reset-password.php  Recuperación de contraseña
    session-check.php            current_user() / require_login() / require_role()
  admin/                          Panel de admin (solo rol='admin') — Fase 2 Parte A, completo
    _layout.php                    Cabecera/pie compartidos + helpers (badges, mensajes flash)
    index.php                      Dashboard: reservas confirmadas hoy, clientes activos, próximas clases
    clases.php, clase-form.php, clase-eliminar.php   CRUD de clases
    generar-horario.php            Genera de golpe el horario semanal real (varias semanas)
    reservas.php, reserva-cancelar.php   Últimas reservas confirmadas (informativo) + cancelar una a mano
    usuarios.php, usuario-toggle.php, usuario-detalle.php   Gestión de clientes
  cliente/                        Dashboard de cliente (rol='cliente' o 'admin') — Fase 2 Parte B, completo
    _layout.php                    Cabecera/pie compartidos (mismo patrón que admin/_layout.php)
    index.php                      "Mis reservas": próximas + historial
    calendario.php                  Clases disponibles por día real, con aforo en vivo y botón Apuntarme
    reserva-crear.php, reserva-cancelar.php   Apuntarse (confirma al momento si hay plaza) / cancelar
    perfil.php                      Editar nombre/email; también "Eliminar mi cuenta" (derecho de supresión RGPD)
    solicitar-eliminacion.php       Marca solicitud_eliminacion, no borra nada automáticamente
  ui-helpers.php                  Compartido entre admin/ y cliente/: badges, avatares, render_aforo_squares()
  horario-publico.php             Endpoint público (sin login) para los cuadraditos de aforo en la web pública —
                                    solo cuenta plazas, nunca nombres ni iniciales de clientes reales
  setup/
    create-admin.php              Script de CLI para crear el primer admin — ver más abajo
sql/
  schema.sql                      Esquema completo de la base de datos, listo para importar
  migrations/
    001_motivo_cancelacion.sql     Añade reservas.motivo_cancelacion (Fase 2) a una BD ya existente
    002_reservas_confirmacion_automatica.sql   Quita el estado 'pendiente' (ver "Confirmación automática de reservas")
    003_solicitud_eliminacion.sql   Añade usuarios.solicitud_eliminacion (ver "Cumplimiento RGPD/LOPDGDD/LSSICE")
config/
  config.example.php            Plantilla de configuración (sí se sube a git)
  config.php                    Configuración real con credenciales (NUNCA se sube a git)
cache/
  reviews.json                  Caché de reseñas, se genera solo (no se sube a git)
legal/
  aviso-legal.html, politica-privacidad.html, politica-cookies.html
```

## Cómo probarlo en local

El sitio necesita PHP para el formulario de contacto y las reseñas (el resto es HTML estático). Con PHP instalado:

```
php -S localhost:8000
```

Y abre `http://localhost:8000/index.html`. Sin PHP instalado, puedes abrir `index.html` directamente haciendo doble clic — todo funciona salvo el formulario de contacto y las reseñas de Google (mostrarán su fallback).

## Configuración (`config/config.php`)

1. Copia `config/config.example.php` como `config/config.php`.
2. Rellena:
   - `google_places_api_key` y `google_place_id`: para las reseñas de Google en Testimonios.
   - `contact_to_email`, `smtp_host`, `smtp_port`, `smtp_user`, `smtp_pass`, `smtp_from_email`: para que funcione el formulario de contacto. En muchos hostings compartidos, estos datos son los de la cuenta de correo que te da el propio hosting (cPanel).
3. Mientras no rellenes estos datos, ambas cosas siguen funcionando en modo seguro: las reseñas muestran 3 de ejemplo marcadas como fallback, y el formulario muestra un aviso de error sin romperse.

## Sistema de usuarios y reservas (Fase 1: base de datos y autenticación)

Esta fase cubre el esquema de base de datos y el login/registro. La gestión de clases por parte del admin y el calendario de reservas del cliente son la Fase 2 (todavía no construida — `php/admin/` y `php/cliente/` solo tienen una página de prueba cada uno).

### 1. Crear la base de datos

Con MySQL/MariaDB corriendo (en XAMPP: arranca el módulo MySQL desde el panel de control):

```
mysql -u root < sql/schema.sql
```

Esto crea la base de datos `mugiwara_box` con 5 tablas (`usuarios`, `coaches`, `clases`, `reservas`, `password_resets`) y siembra los dos coaches reales que ya aparecen en la web. El propio `sql/schema.sql` tiene comentarios explicando cada decisión de diseño (motor InnoDB, charset utf8mb4, las claves foráneas y sus `ON DELETE`, por qué `coaches` es una tabla aparte de `usuarios`, etc.) — útil para la memoria del TFG.

Añade tus credenciales de base de datos en `config/config.php` (`db_host`, `db_name`, `db_user`, `db_pass` — con XAMPP por defecto es `root` sin contraseña).

### 2. Crear el primer usuario admin — **no olvidar este paso**

El registro público (`php/auth/register.php`) siempre crea usuarios con rol `'cliente'` — es imposible registrarse como admin desde el formulario, a propósito. El primer admin se crea aparte, una sola vez, desde la terminal:

```
php php/setup/create-admin.php
```

Te pedirá nombre, email y contraseña por teclado (o pásalos como argumentos: `php php/setup/create-admin.php "Nombre" email@x.com contraseña`). El script se niega a ejecutarse si alguna vez se accede a él por navegador/HTTP (responde 403), como red de seguridad adicional.

**Antes de subir el proyecto a un hosting real, borra `php/setup/create-admin.php` o quítale permisos de ejecución** — ya ha cumplido su función y no debería quedar ahí indefinidamente, aunque esté protegido contra acceso web.

### 3. Probar registro y login

Con el servidor PHP corriendo (`php -S localhost:8000` desde la raíz del proyecto):

- Registro: `http://localhost:8000/php/auth/register.php` → crea una cuenta cliente y te deja logueado automáticamente en `php/cliente/index.php`.
- Login: `http://localhost:8000/php/auth/login.php` → entra con el admin que creaste en el paso 2, te lleva a `php/admin/index.php`.
- Si un cliente intenta entrar a `php/admin/index.php` a mano, recibe un 403.
- Si nadie ha iniciado sesión y se intenta entrar a `php/admin/` o `php/cliente/`, redirige a login.
- "¿Olvidaste tu contraseña?" en el login lleva a `php/auth/forgot-password.php`. Como el envío de email real todavía no está conectado a este flujo, el enlace de recuperación se muestra directamente en pantalla marcado como "modo desarrollo" — es suficiente para probar el ciclo completo ahora mismo.
- `php/auth/logout.php` cierra sesión y vuelve a la web pública.

### Buenas prácticas aplicadas (para la memoria)

- **Contraseñas**: nunca en texto plano — `password_hash()` (bcrypt) al guardar, `password_verify()` al comprobar.
- **SQL**: siempre con *prepared statements* de PDO (nunca concatenando variables en el SQL), y `PDO::ATTR_EMULATE_PREPARES => false` para que el propio motor de MySQL resuelva los parámetros, no PHP.
- **Sesiones**: cookie `httponly` (no accesible desde JavaScript, mitiga robo por XSS), `samesite=Lax` (mitiga CSRF), `secure` automático solo bajo HTTPS, y `session_regenerate_id(true)` en cada login (evita *session fixation*).
- **CSRF**: patrón *synchronizer token* — cada formulario que modifica datos lleva un token de sesión que se valida con `hash_equals()` (comparación en tiempo constante, evita *timing attacks*).
- **Anti-enumeración de usuarios**: los mensajes de error de login, registro y recuperación de contraseña son deliberadamente genéricos — nunca confirman si un email concreto existe o no en el sistema.
- **Recuperación de contraseña**: en la base de datos solo se guarda el *hash* SHA-256 del token, nunca el token en claro; el token real caduca al usarse o pasada 1 hora.
- **Rol de admin**: no es alcanzable desde ningún formulario público, solo desde un script de CLI sin URL asociada.

### Qué falta (Fase 2, todavía no empezada)

- Panel de admin: gestionar clases (crear/editar/borrar) y aprobar o rechazar reservas manualmente.
- Calendario/dashboard del cliente: ver clases disponibles y reservarse (queda en estado `pendiente` hasta que el admin la confirme).
- Conectar el envío de email real (ya tenemos PHPMailer configurado para el formulario de contacto — se puede reutilizar) al flujo de recuperación de contraseña, y para avisar al cliente cuando el admin confirme/rechace su reserva.

## Fase 2 · Parte A: panel de administración

Antes de nada, si tu base de datos ya existía desde la Fase 1, aplica la migración que añade el motivo opcional de rechazo de una reserva:

```
mysql -u root mugiwara_box < sql/migrations/001_motivo_cancelacion.sql
```

(En una instalación nueva no hace falta — `sql/schema.sql` ya incluye esa columna.)

### Cómo probarlo

Entra como admin en `http://localhost/MugiwaraBox/php/admin/index.php`. Desde ahí, la navegación superior lleva a las 4 secciones:

1. **Dashboard**: nº de reservas pendientes (con enlace directo a revisarlas), nº de clientes activos, y las próximas 10 clases con su ocupación.
2. **Clases**: *(listado organizado por día desde el rediseño posterior — ver "Clases del admin organizadas por día" más abajo; descrito aquí tal como se construyó en esta fase: tabla plana filtrable por fecha exacta y/o tipo)*. Desde aquí:
   - **+ Nueva clase**: formulario con opción "Repetir esta clase cada semana" (crea N filas independientes, una por semana).
   - **Generar horario semanal**: crea de golpe el horario real completo (Lunes-Sábado, todos los tipos, aforo 15) para el número de semanas que quieras. Es idempotente — si repites el mismo rango de fechas, detecta las clases que ya existen (misma fecha+hora+tipo) y no las duplica. **Ya generé 2 semanas reales a partir del próximo lunes** como punto de partida — no es un dato de prueba a borrar, bórralo solo si prefieres empezar de cero.
   - Editar y Eliminar (con confirmación que avisa cuántas reservas tiene esa clase y aclara que se eliminan también, por el `ON DELETE CASCADE` de la base de datos).
3. **Reservas**: *(descrito tal como se construyó en esta fase — simplificado después, ver "Confirmación automática de reservas" más abajo)* la cola de pendientes es lo primero que ves — Aprobar o Rechazar (con motivo opcional) cada una. Si la clase ya está a aforo completo, se ve un aviso en rojo junto al botón, pero **no bloquea aprobar igualmente** (la decisión es tuya, tal como pediste). Debajo, una tabla de solo lectura con el aforo de las próximas clases.
4. **Usuarios**: listado de clientes con su fecha de alta y estado. "Dar de baja" pone `activo=0` (nunca borra la fila ni su historial); un cliente dado de baja no puede iniciar sesión. "Ver historial" muestra todas sus reservas pasadas y su estado.

### Notas de diseño de esta fase

- El generador de horario (`generar-horario.php`) tiene **el mismo horario real** que ya vive en `assets/js/app.js` (sección Horarios de la web pública), copiado a mano a PHP — no hay una fuente única compartida entre frontend y backend. Si el horario real cambia algún día, hay que actualizarlo en los dos sitios.
- Ninguna acción que modifica datos (aprobar/rechazar reserva, dar de baja, eliminar clase) acepta GET — todas exigen POST + token CSRF, igual que en la Fase 1.
- `usuario-toggle.php` solo puede actuar sobre filas con `rol='cliente'`, así que no hay manera de desactivar a un admin por accidente (ni a propósito) desde ese formulario.

### Qué falta (Parte B, siguiente)

Dashboard del cliente: ver sus reservas, apuntarse a una clase disponible (queda `pendiente` hasta que el admin la apruebe), cancelar una reserva propia, y editar sus datos de perfil.

## Fase 2 · Parte B: dashboard del cliente + cuadraditos de aforo

### El patrón visual de aforo (estilo WodBuster)

Cada clase muestra una fila de cuadraditos — uno por plaza (`aforo_maximo`):

- **Ocupadas**: iniciales del cliente sobre un color (color determinista según su nombre, no aleatorio — el mismo cliente siempre sale del mismo color).
- **Libres**: gris vacío.

*(Originalmente había un tercer estado, "pendientes" — iniciales + borde discontinuo + relojito — que dejó de existir al quitar la aprobación manual; ver "Confirmación automática de reservas" más abajo.)*

Esto sale en **tres sitios**, pero con una diferencia de privacidad importante:

- **Panel de admin** (`reservas.php`) y **dashboard de cliente** (`calendario.php`): cuadraditos completos, con iniciales reales — helper `render_aforo_squares()` en `php/ui-helpers.php`.
- **Calendario público de la web** (visitantes sin sesión, en `#horarios`): cuadraditos **anónimos** — solo color liso si la plaza está ocupada, sin iniciales ni ningún dato de quién es. Fue una decisión explícita: mostrar iniciales de clientes reales a cualquier visitante anónimo de internet no tenía sentido de cara a la política de privacidad que ya escribimos. El público llama a `php/horario-publico.php`, que ni siquiera consulta los nombres — solo cuenta reservas confirmadas.

### Cómo se conecta el calendario público con datos reales

La sección Horarios de la web pública sigue con su patrón semanal de siempre (Lunes...Sábado, `assets/js/app.js`). Al seleccionar un día, ahora además pide a `php/horario-publico.php` el aforo real de la próxima fecha que caiga en ese día de la semana, y pinta los cuadraditos debajo de cada pill. Si el admin todavía no ha generado clases para esa fecha, simplemente no aparecen cuadraditos (el horario se ve igual que antes) — no hay ningún error visible para el visitante.

### Dashboard del cliente

- **Mis reservas** (`index.php`): próximas (con botón Cancelar) e historial.
- **Calendario** (`calendario.php`): tabs de los próximos 14 días **reales** (no días de la semana abstractos), filtro por tipo, y cada clase con su fila de cuadraditos. *(Descrito tal como se construyó en esta fase — "Apuntarme" confirmaba en `pendiente` y esperaba aprobación del admin. Esto se simplificó después: ver "Confirmación automática de reservas" más abajo para el comportamiento actual.)*
- Cancelar una reserva libera la plaza al instante — el aforo se recalcula siempre a partir de `estado='confirmada'` en vivo, nunca se guarda un contador aparte.
- **Mi perfil** (`perfil.php`): editar nombre y email.

### Probado de extremo a extremo (en esta fase)

Registro → apuntarse a una clase real → verificar "pendiente" en el calendario → aprobar desde el panel de admin → comprobar que el cuadradito se rellena con las iniciales correctas en admin y cliente, y que el calendario público (anónimo) también refleja la plaza ocupada → cancelar desde el cliente → comprobar que todo vuelve a libre en los tres sitios a la vez.

## Ajustes posteriores a la Fase 2

- **Aforo real por tipo de clase**: Wod y Funcional 10 plazas, Open Box e Hybrid 5. Antes todas usaban 15 por defecto (dato provisional). Corregido en `generar-horario.php` (constante `AFORO_POR_TIPO`), en `clase-form.php` (autorrelleno según el tipo elegido al crear una clase suelta) y con un `UPDATE` sobre las 374 clases ya existentes en ese momento (114 Wod, 44 Funcional, 146 Open Box, 70 Hybrid — el 100% de las filas, ya que todas partían del 15 antiguo).
- **Cuadraditos mini en el panel de admin**: `render_aforo_squares()` (en `php/ui-helpers.php`) acepta ahora un tercer parámetro `$mini` — versión compacta (cuadrados más pequeños, sin el relojito superpuesto en pendientes, borde punteado en su lugar) usada en el Dashboard ("Próximas clases") y en el listado de Clases. La versión grande sigue en `reservas.php` y en el calendario del cliente.
- **"Zona Socios" ahora es dinámico**: como el sistema propio de login ya sustituye a WodBuster, el header (`assets/js/app.js`, componente `siteHeader`) consulta `php/session-status.php` (endpoint público que solo dice si hay sesión y con qué rol, nada más) y decide el enlace:
  - Sin sesión: "Zona Socios" -> `php/auth/login.php`
  - Con sesión: "Mi cuenta" -> `php/admin/` o `php/cliente/` según el rol
  
  El icono de "Zona Socios" del footer también se actualizó (antes enlazaba a la URL externa de WodBuster).

## Confirmación automática de reservas

Cambio de flujo respecto a como se diseñó en la Fase 2: **ya no hay aprobación manual del admin**. Al pulsar "Apuntarme":

- Si hay plaza libre, la reserva nace `confirmada` en el momento — el cliente ve el resultado al instante, sin esperar a que nadie la revise.
- Si la clase ya está completa (confirmadas = `aforo_maximo`), se rechaza en el momento con el mensaje "Clase completa, no quedan plazas disponibles." y no se crea ninguna fila en `reservas`.

El estado `pendiente` desaparece del todo: `sql/migrations/002_reservas_confirmacion_automatica.sql` confirma automáticamente cualquier reserva que estuviera pendiente y reduce el `ENUM` a solo `'confirmada'`/`'cancelada'`. Aplícala si tu base de datos venía de antes de este cambio:

```
mysql -u root mugiwara_box < sql/migrations/002_reservas_confirmacion_automatica.sql
```

### Condición de carrera: por qué no basta con contar y luego insertar

Si dos clientes piden la última plaza casi a la vez, un `SELECT COUNT(*)` en PHP seguido de un `INSERT` es una carrera clásica: los dos pueden leer "queda 1" antes de que ninguno haya insertado, y los dos insertan. `php/cliente/reserva-crear.php` lo evita dejando que InnoDB haga de árbitro:

1. Abre una transacción y hace `SELECT aforo_maximo FROM clases WHERE id = ? FOR UPDATE`. Ese `FOR UPDATE` bloquea la fila de esa clase concreta hasta el `COMMIT`/`ROLLBACK` — cualquier otra petición que intente apuntarse a la misma clase se queda esperando ahí, en vez de leer un conteo que otro está a punto de invalidar.
2. Con la fila bloqueada, cuenta las reservas `confirmada` de esa clase y compara con el aforo. Solo una petición a la vez puede estar en este punto para una clase dada.
3. Si hay hueco, inserta (o reactiva, si el cliente ya la había cancelado antes — recuerda que `UNIQUE(usuario_id, clase_id)` obliga a reutilizar la fila) y hace `COMMIT`. Si no hay hueco, `ROLLBACK` y mensaje de "clase completa".

Probado de verdad, no solo razonado: dos clientes de prueba con sesiones distintas disparando la petición a la vez (con `curl`, en paralelo) contra una clase con `aforo_maximo = 1` — la fila final en `reservas` tiene exactamente una `confirmada`, la otra petición recibió el mensaje de clase completa. Repetible, no fue cuestión de suerte una vez.

### Aforo en vivo para el cliente

El calendario del cliente (`calendario.php`) ahora muestra, junto a los cuadraditos, el texto exacto en formato "X/Y plazas — Z libres" (o "— completa" en rojo si no quedan). Cuando la clase está completa y el cliente no tiene ya una reserva, el botón "Apuntarme" se sustituye por una etiqueta "Completa" — no se ofrece la acción si sabemos de antemano que el servidor la va a rechazar.

### Panel de admin: de cola de aprobación a listado informativo + cancelación manual

- **Dashboard** (`admin/index.php`): la tarjeta "Reservas pendientes" pasó a ser "Reservas confirmadas hoy" (cuenta reservas `confirmada` de clases con `fecha = CURDATE()`).
- **Reservas** (`admin/reservas.php`): ya no hay cola que aprobar/rechazar. Es un listado de solo lectura de las últimas 30 reservas confirmadas, más la tabla de aforo de próximas clases (igual que antes, sin la columna de pendientes). El admin conserva la capacidad de **cancelar una reserva confirmada a mano** (ej. el cliente avisa por teléfono) desde un botón "Cancelar" en cada fila — lo procesa `admin/reserva-cancelar.php` (sustituye al antiguo `reserva-accion.php` de aprobar/rechazar), y libera la plaza al instante igual que si el propio cliente la cancelara.

### Qué se limpió de paso

`badge_estado_reserva()` y `render_aforo_squares()` (`php/ui-helpers.php`) tenían lógica específica para `pendiente` (borde discontinuo, relojito superpuesto, color ámbar) que ya no podía darse nunca — se quitó en vez de dejarla como código muerto. Las comprobaciones `estado IN ('pendiente','confirmada')` en `usuario-baja.php` y `clase-eliminar.php` se simplificaron a `estado = 'confirmada'` por el mismo motivo.

## Apertura de reservas semana a semana

Regla de negocio: un cliente no puede reservar una clase de una semana (lunes a sábado, el box cierra los domingos) hasta el domingo inmediatamente anterior a esa semana, a partir de las 00:00. Ejemplo real probado: la semana del 21 al 26/09 se abre el domingo 20/09; la semana siguiente (28/09–03/10) no se puede reservar hasta el domingo 27/09.

- **Cálculo, no dato guardado**: `fecha_apertura_semana()` (`php/ui-helpers.php`) calcula el domingo de apertura a partir de la fecha de la clase cada vez (día de la semana ISO de esa fecha → lunes de esa semana → un día antes). No hay ninguna columna nueva en `clases` ni en `reservas` — la regla sigue funcionando sola, semana tras semana, sin mantenimiento ni tener que rellenar nada al crear clases.
- **Validado en el backend, no solo en la vista**: `php/cliente/reserva-crear.php` comprueba `reserva_semana_abierta()` antes de nada (incluso antes de entrar en la transacción de aforo) y rechaza con el mensaje exacto pedido — ej. "Las reservas para la semana del 28 al 03/10 se abren el domingo 27/09." — si alguien fuerza el POST con el `clase_id` de una clase de una semana todavía cerrada. Probado de verdad: con una sesión de cliente autenticada, reutilizando un token CSRF válido de otra página (así sabemos que no es la ausencia de formulario lo que bloquea, es la regla en sí), forzar la reserva de una clase de la semana siguiente no crea ninguna fila en `reservas` y devuelve ese mensaje exacto.
- **Calendario del cliente**: para una clase de una semana aún no abierta, el botón "Apuntarme" se sustituye por una etiqueta informativa "Se abre el domingo 27/09" (con el mensaje completo en el `title` al pasar el cursor) — el cliente ve igualmente qué horarios habrá esa semana, solo que no puede apuntarse todavía. Las clases de la semana actual y de semanas ya abiertas siguen con el flujo de confirmación inmediata de siempre.
- **El admin no tiene esta restricción**: ni en `admin/clases.php` (gestión de clases, sin cambios) ni si usa el propio `cliente/reserva-crear.php` (por ejemplo para probar una reserva) — un admin puede reservar cualquier semana futura sin esperar al domingo de apertura. Probado: con una cuenta de admin de prueba, ni aparece la etiqueta "Se abre el domingo..." en el calendario de la semana siguiente, ni el backend la rechaza.

## Clases del admin organizadas por día

La tabla plana de `admin/clases.php` (una fila por clase, fecha repetida en cada una, todos los días mezclados) no dejaba ver "qué hay hoy" de un vistazo. Rediseñada para organizarse por día, reutilizando patrones ya existentes en el sitio en vez de inventar uno nuevo:

- **Selector de día**: los mismos tabs de "próximos 14 días reales" que `cliente/calendario.php` (etiqueta tipo "Mar 22", no un día de la semana abstracto), con el punto de "hoy" independiente del resaltado de "seleccionado" — el mismo criterio visual que ya se corrigió en la sección Horarios de la web pública (oscuro sobre el naranja si "hoy" coincide con el seleccionado, lima si no). Sustituye al campo de fecha suelto que había antes.
- **Filtro por tipo**: se mantiene como desplegable (tal como se pidió), combinado con el día seleccionado vía un campo oculto `fecha` en el mismo formulario — cambiar el tipo no pierde el día que estabas mirando.
- **Agrupado por franja horaria**: dentro del día, las clases se agrupan por `hora_inicio` (no por una rejilla de horas fija — si un día tiene una clase a las 14:30, sale su propia franja) y las clases de una misma franja se muestran en fila horizontal con `flex-wrap`, igual criterio que se aplicó en Horarios público para no apilarlas verticalmente.
- **Tarjeta por clase**: chip de tipo, coach, cuadraditos de aforo (versión `mini`) y Editar/Eliminar directamente en la tarjeta — ya no hay que llegar al final de una fila larga de tabla para encontrarlos.
- **Responsive sin scroll horizontal**: las franjas se colocan en una rejilla (`grid-cols-1` en móvil, hasta `xl:grid-cols-3` en escritorio) que las reparte en columnas cuando cabe, mostrando varias franjas en paralelo en pantallas grandes; en móvil caen en una sola columna con scroll vertical normal, nunca una tabla con scroll lateral.

Probado con datos reales (36 clases de un mismo día, 14 franjas horarias distintas): la agrupación por hora ordena correctamente incluso con una franja "suelta" como las 14:30 entre las 13:00 y las 16:00, el filtro por tipo combinado con un día distinto al de hoy funciona, y no aparece ningún warning de PHP en la respuesta.

## Accesibilidad de la sección Horarios (auditado con axe-core)

Auditoría real con [axe-core](https://github.com/dequelabs/axe-core) 4.10 (la misma librería que usan las DevTools de Chrome y Lighthouse por debajo), inyectada y ejecutada en vivo sobre la página, contando también la vista "semana completa" que empieza oculta. Resultado final: **0 violaciones** en `#horarios` sobre las reglas WCAG 2.0/2.1 A y AA.

Encontró y se corrigieron 2 fallos reales de contraste antes de llegar a 0 (no eran hipotéticos, axe dio las cifras exactas):

- El texto "Sábado horario reducido · Domingo cerrado" (`text-white/40`) daba 3.8:1 — corregido a `/60` (~7:1).
- El día "Domingo" en su estado deshabilitado, misma clase, mismo fallo — mismo arreglo.
- (Y de paso, calculando a mano antes de auditar) el texto blanco sobre el naranja de marca en los chips seleccionados daba **3.1:1** — muy por debajo del 4.5:1 exigido. Cambiado a texto oscuro (`text-ink`) sobre ese mismo naranja, que da ~6.4:1. Esto afecta también al pill "Wod" que aparece en toda la sección.

  **Nota**: ese mismo par de colores (blanco sobre `brand-500`) también se usaba en los botones `.btn-primary` de toda la web. Corregido en toda la web — ver la siguiente sección.

Otras mejoras de esta pasada, todas verificadas (no solo aplicadas):

- **Distinguir "hoy" de "seleccionado"**: punto de color fijo bajo el día de hoy (lima si no está seleccionado, oscuro si coincide con el seleccionado), independiente del resaltado de selección — comprobado que ambos indicadores conviven sin anularse.
- **Sin depender solo del color**: cada pill de clase ya llevaba icono + texto (Wod, Funcional, Open Box, Hybrid), no solo el color — no hizo falta añadir nada ahí.
- **Teclado**: selector de día (`role="tablist"`/`role="tab"`) y filtro de tipo (`role="radiogroup"`/`role="radio"`) navegables con flechas (roving tabindex, patrón WAI-ARIA), `Home`/`End` incluidos de propina. Probado de verdad: flecha derecha desde "Lunes" mueve el foco Y la selección a "Martes" a la vez.
- **ARIA**: `aria-selected`/`aria-checked` según corresponda, `aria-label` con "(hoy)" añadido cuando aplica, cuadraditos de aforo marcados `aria-hidden` con un resumen de texto oculto (`sr-only`) al lado tipo "3 de 10 plazas ocupadas" para quien use lector de pantalla.
- **Zoom/tamaño de fuente**: no había unidades en `px` fijas dentro de Horarios que impidieran el zoom (todo el texto ya usaba las clases `text-xs`/`text-sm`/etc. de Tailwind, que son `rem`).
- **Objetivo táctil**: medido con `getBoundingClientRect()` en el navegador real — los tabs de día miden 50px de alto, los filtros exactamente 44px, todos por encima del mínimo de 44×44px.

## Contraste de `.btn-primary` en toda la web

La auditoría de Horarios detectó que el par de colores blanco-sobre-`brand-500` no era exclusivo de esa sección: es la clase `.btn-primary` (`assets/css/style.css`), usada en los CTAs de Hero, Tarifas, Contacto y en general cualquier botón naranja de toda la web (marketing, login/registro, panel admin y área de cliente, al ser una sola hoja de estilos compartida). Una auditoría rápida de toda la portada (fuera de Horarios) había encontrado 33 nodos con el mismo fallo (3.1:1, exige 4.5:1).

Corregido cambiando `color: #fff` por `color: var(--ink)` en `.btn-primary` (~6.3:1, verificado con axe-core), lo que arregla automáticamente todos los usos de esa clase en cualquier página. Además se encontraron y corrigieron instancias sueltas que no pasan por la clase (utilidades de Tailwind directas con `bg-brand-500 text-white`):

- El badge "Acceso total" de la tarifa Ilimitada mensual (`index.html`).
- El pill "Wod" y uno de los colores del avatar de iniciales, ambos en `php/ui-helpers.php` (compartido por admin y cliente).
- El día activo en el selector de fecha del calendario de cliente (`php/cliente/calendario.php`).

Verificado con axe-core sobre la portada: los nodos de `color-contrast` bajaron de 33 a 25 (solo quedan violaciones preexistentes no relacionadas — etiquetas `text-brand-600` y texto `text-ink/40`, fuera del alcance de este cambio) y ninguno de los 25 restantes es ya del tipo `bg-brand-500/600` + texto blanco.

## Layout de Horarios: clases en fila, no en columna

Revertido: dentro de una misma franja horaria, las clases (Wod/Funcional/Open Box/Hybrid) vuelven a ir en fila horizontal con `flex-wrap` (como estaba antes de añadir los cuadraditos de aforo), en vez de apiladas en columna. Cada pill conserva su fila de cuadraditos justo debajo, pero el conjunto de pills se coloca en horizontal y salta a una segunda línea si no caben todas — en móvil también, sin scroll horizontal forzado.

## Gestión de usuarios en el admin (alta y baja)

- **Dar de baja** (`usuario-baja.php`): pantalla de confirmación que avisa si el cliente tiene reservas futuras `pendiente`/`confirmada` — si las tiene, al confirmar se cancelan automáticamente (`UPDATE` con `JOIN` a `clases` filtrando por `fecha >= CURDATE()`, dentro de una transacción) y el mensaje final dice cuántas se cancelaron. `activo` pasa a 0; el historial no se toca.
- **Login bloqueado**: ya comprobaba `activo=1` desde la Fase 1 con el mensaje "Esta cuenta está desactivada. Contacta con el box." — no hizo falta tocarlo, ya cumplía lo pedido.
- **Reactivar** (`usuario-reactivar.php`): sin pantalla de confirmación a propósito — es una acción reversible y de bajo riesgo, a diferencia de la baja.
- **Alta manual** (`usuario-form.php`): el admin crea directamente una cuenta `rol='cliente'`, `activo=1`, con contraseña propia o generada con un botón (aleatoria, 9 caracteres, sin caracteres ambiguos tipo `0/O` o `1/l`). La contraseña se muestra una única vez en pantalla para dictársela al cliente — no se guarda en ningún sitio en texto plano.
- **Listado**: badge Activo/Inactivo, y filtro Todos/Activos/Inactivos por URL (`usuarios.php?estado=...`).

Probado de extremo a extremo: cliente con 2 reservas futuras (1 confirmada + 1 pendiente) → baja con aviso correcto → ambas pasan a `cancelada` → login bloqueado con el mensaje esperado → reactivado → login vuelve a funcionar. También verificado el filtro de estado y el rechazo de email duplicado en el alta manual.

## Cumplimiento RGPD/LOPDGDD/LSSICE

Al pasar a gestionar datos reales de usuarios (registro, email, historial de reservas), el sitio necesitaba cumplir el RGPD, la LOPDGDD y la LSSICE. Se hizo en cuatro frentes:

### Banner de cookies conforme a la Guía de Cookies de la AEPD (2023)

El banner anterior solo tenía "Aceptar todo" / "Solo necesarias" — no cumplía porque rechazar no era tan fácil como aceptar (el AEPD exige que ambas opciones tengan el mismo peso visual), y no distinguía categorías. Ahora:

- Tres botones al mismo nivel (mismo tamaño, ningún destacado por color agresivo sobre los otros): **"Rechazar todas"**, **"Configurar"** y **"Aceptar todas"**.
- "Configurar" despliega un panel con dos categorías: **Necesarias** (siempre activas, no se puede desactivar — cookie de sesión y la del propio banner) y **De terceros** (interruptor, afecta a YouTube y Google Maps).
- El vídeo de YouTube (sección "Cross Training") y el mapa de Google Maps (sección "Ubicación") **no se cargan hasta que aceptas esa categoría**: mientras tanto se muestra una tarjeta con un botón "Cargar vídeo"/"Cargar mapa" que los carga bajo demanda, sin tocar tu preferencia guardada. Implementado con `<template x-if="cargado || $store.cookies.terceros">` en cada embed — un `Alpine.store('cookies')` global (en `assets/js/app.js`) expone la preferencia a cualquier componente de la página, así que aceptar desde el banner carga los embeds al instante en toda la página, sin recargar.
- La preferencia se guarda en `localStorage` como `{necesarias, terceros, fecha}` (antes era un simple string `"all"`/`"essential"`), bajo la misma clave `mugiwara_cookie_consent`.

**Bug real encontrado y corregido al probarlo en el navegador** (no solo revisado a ojo): el panel de "Configurar" tenía su propio `x-transition` anidado dentro del `x-transition` del banner. Al guardar preferencias, las dos animaciones de salida se disparaban a la vez y Alpine se quedaba con el banner atascado en pantalla (`display: block` aunque el estado interno `visible` ya era `false`) — un problema conocido de Alpine con transiciones anidadas que se cierran en el mismo tick. Solución: quitar el `x-transition` del panel interior (efecto cosmético, no crítico) y dejar solo el de fuera. Verificado con clics reales simulados en el navegador: aceptar, rechazar y configurar+guardar ahora ocultan el banner y persisten la preferencia correctamente, en las cuatro páginas que lo incluyen (`index.html` + las tres de `legal/`).

### Tres páginas legales completas

`legal/aviso-legal.html`, `legal/politica-privacidad.html` y `legal/politica-cookies.html` ya existían como borradores mínimos de una fase anterior (y la de privacidad todavía mencionaba WodBuster como encargado del tratamiento de las reservas — desactualizado desde que WodBuster dejó de usarse). Reescritas con:

- Identificación del titular con marcadores `[PENDIENTE]` explícitos donde falta un dato real (razón social/NIF, email de contacto) — el domicilio y teléfono ya son los reales del box.
- Política de privacidad con las dos finalidades reales del sitio por separado (formulario de contacto vs. cuenta de usuario/reservas), su base legal correspondiente (consentimiento vs. ejecución contractual), qué datos concretos se guardan (nombre, email, contraseña con hash bcrypt, historial de reservas), los encargados de tratamiento reales (Google Places API para reseñas públicas — sin ceder datos propios — y el proveedor SMTP), plazo de conservación, derechos ARCO-POL con el trámite de la AEPD, y las medidas de seguridad reales (bcrypt, CSRF, nota pendiente de activar HTTPS en el hosting final).
- Política de cookies con una tabla real de las cookies que se usan (`mugiwara_cookie_consent`, `PHPSESSID`, YouTube, Google Maps), no solo una descripción genérica.

### Casilla obligatoria en el registro

`php/auth/register.php` exige una casilla "He leído y acepto la Política de Privacidad", sin marcar por defecto, con enlace a la página real. Validado **en el backend** (`$_POST['acepta_privacidad']`), no solo con el atributo `required` del HTML — probado forzando el envío del formulario por `curl` sin ese campo: se rechaza con "Debes aceptar la política de privacidad para crear una cuenta." y no se crea la cuenta. No se ha añadido ninguna casilla de marketing/newsletter (no se pidió); si se añade en el futuro, debe ir separada y desmarcada por defecto.

### Derecho de supresión autogestionado

Desde "Mi perfil" (`php/cliente/perfil.php`), sección "Zona de peligro", el cliente puede pedir la eliminación de su cuenta. No se borra nada al momento: `php/cliente/solicitar-eliminacion.php` solo rellena `usuarios.solicitud_eliminacion` con la fecha (columna añadida en `sql/migrations/003_solicitud_eliminacion.sql`), y el admin la ve en `admin/usuarios.php` como un badge "⚠ Baja RGPD solicitada" (las filas con solicitud pendiente suben al principio del listado). El borrado real de los datos lo hace el admin a mano desde ahí, para poder respetar antes cualquier obligación legal pendiente (por ejemplo, una reserva muy reciente) en vez de un borrado automático que podría destruir algo que todavía hace falta conservar.

Probado de extremo a extremo por HTTP con cuentas de prueba (ya borradas): registro rechazado sin la casilla → registro aceptado con la casilla → solicitud de eliminación desde el perfil → el botón cambia a "Ya has solicitado..." → el admin ve el badge con la fecha exacta de la solicitud.

## Despliegue en hosting compartido

- Sube todo el contenido de esta carpeta tal cual, **incluyendo** `config/config.php` ya relleno (es el único archivo con credenciales — no lo compartas ni lo subas a un repositorio público).
- Necesita PHP 8.1 o superior (por PHPMailer v7).
- No hace falta Composer ni Node — todo es HTML/CSS/JS estático más los dos scripts PHP.

## Pendiente antes de publicar

Contenido de ejemplo o suposiciones que hay que confirmar/sustituir:

- [ ] **Fotos reales**: hero (`assets/img/hero/hero-box.jpg`), coaches (`assets/img/coaches/`), galería (`assets/img/gallery/foto-1.jpg` a `foto-8.jpg`), imagen para compartir en redes (`assets/img/og-image.jpg`, 1200×630px).
- [ ] **Coaches**: especialidad/certificación y frase de Jose Fernando e Iván son contenido de ejemplo (la web actual no publicaba esos datos).
- [ ] **FAQ**: plazo exacto de cancelación de clases y detalle de aparcamiento (marcados con `TODO` en `assets/js/app.js`).
- [ ] **Testimonios**: hasta que configures la API de Google, se muestran 3 reseñas de ejemplo (marcadas `// FALLBACK` en `assets/js/reviews.js`).
- [ ] **Vídeo de Cross Training**: usa el mismo vídeo de YouTube que la web anterior; sustitúyelo si tienes uno propio. Ya se aplicó el `referrerpolicy` que soluciona el error 153 de reproductor — pendiente de tu confirmación final de que carga bien.
- [ ] **`php/setup/create-admin.php`**: bórralo (o quítale permisos) antes de publicar en un hosting real — ver sección "Sistema de usuarios y reservas".
- [ ] **Instagram embebido**: de momento hay galería propia + botón "Seguir en Instagram". Si quieres un feed en vivo, hace falta un widget de terceros (SnapWidget, Elfsight...) o la API de Instagram Graph — dímelo cuando quieras montarlo.
- [ ] **Páginas legales**: contenido conforme a RGPD/LOPDGDD/LSSICE (ver "Cumplimiento RGPD/LOPDGDD/LSSICE"), pero con marcadores `[PENDIENTE]` en la razón social, el NIF y el email de contacto. Complétalos y que un asesor legal revise el conjunto antes de publicar — estas páginas tienen efectos legales reales.
- [ ] **Rendimiento**: Tailwind se carga vía CDN (Play CDN) para poder trabajar sin build. Si quieres apurar Lighthouse al máximo, se puede sustituir por un build estático de Tailwind CLI sin tocar el HTML — el propio `assets/js/tailwind-config.js` ya está preparado para reutilizarse ahí.

## Notas técnicas a recordar

- El orden de los `<script>` en el `<head>` importa: `app.js` y `reviews.js` van **antes** que el core de Alpine.js (si no, Alpine se autoinicia antes de que existan los componentes y toda la interactividad se rompe — nos pasó una vez).
- El honeypot anti-spam del formulario de contacto es el campo oculto `website`; si algún día lo tocas, que siga invisible para humanos pero presente en el DOM.
- El banner de cookies guarda su elección en `localStorage` (clave `mugiwara_cookie_consent`, valor `{necesarias, terceros, fecha}`), compartida entre todas las páginas del mismo dominio, y expuesta a toda la página vía `Alpine.store('cookies')`.
