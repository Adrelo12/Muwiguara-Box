/**
 * Componentes Alpine.js de Mugiwara Box.
 * Se registran en 'alpine:init' para estar listos antes de que Alpine
 * escanee el DOM. Cada sección nueva (FAQ, testimonios...)
 * añadirá aquí su propio Alpine.data().
 */

/**
 * Datos del horario semanal (real, tabla "Clases Semanales G19" de WodBuster,
 * proporcionado por el cliente). Vive fuera del componente Alpine porque es
 * contenido estático, no estado reactivo — solo activeDay/activeFilter/
 * weekView/hoveredDay necesitan serlo.
 */
const CLASS_TYPES = {
  wod: {
    label: 'Wod',
    desc: 'Fuerza, gimnasia y cardio combinados.',
    // text-ink en vez de text-white: blanco sobre brand-500 da ~3.1:1 de
    // contraste (falla AA, que exige 4.5:1 para texto normal). Negro/ink
    // sobre ese mismo naranja da ~6.4:1 — pasa con margen. Medido con la
    // fórmula de luminancia relativa WCAG, verificado luego con axe-core.
    pill: 'bg-brand-500 text-ink font-extrabold',
    chipActive: 'bg-brand-500 text-ink border-brand-500 font-extrabold',
    chipIdle: 'bg-transparent text-white/70 border-white/20 hover:border-brand-500/60',
    icon: '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="9" width="3" height="6" rx="1"/><rect x="19" y="9" width="3" height="6" rx="1"/><line x1="5" y1="12" x2="19" y2="12"/><rect x="6.5" y="7" width="2" height="10" rx="1"/><rect x="15.5" y="7" width="2" height="10" rx="1"/></svg>',
  },
  funcional: {
    label: 'Funcional',
    desc: 'Movimientos naturales, sin técnica avanzada.',
    // brand-800 en vez de brand-700: más margen de contraste sobre el
    // fondo claro brand-100 (pasaba raspando 4.78:1, ahora ~6.6:1).
    pill: 'bg-brand-100 text-brand-800',
    chipActive: 'bg-brand-100 text-brand-800 border-brand-100',
    chipIdle: 'bg-transparent text-white/70 border-white/20 hover:border-brand-300/60',
    icon: '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2-6 4 12 2-6h6"/></svg>',
  },
  openbox: {
    label: 'Open Box',
    desc: 'Entrena libre a tu ritmo con el material del box.',
    pill: 'bg-white/10 text-white border border-white/20',
    chipActive: 'bg-white/15 text-white border-white/40',
    chipIdle: 'bg-transparent text-white/70 border-white/20 hover:border-white/40',
    icon: '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V7a4 4 0 018 0"/></svg>',
  },
  hybrid: {
    label: 'Hybrid',
    desc: 'Carrera y estaciones funcionales, estilo Hyrox.',
    pill: 'bg-hyrox text-ink font-bold',
    chipActive: 'bg-hyrox text-ink border-hyrox',
    chipIdle: 'bg-transparent text-white/70 border-white/20 hover:border-hyrox/60',
    icon: '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 2L3 14h7l-1 8 10-12h-7l1-8z"/></svg>',
  },
};

const DAYS = [
  { id: 'lunes', label: 'Lunes' },
  { id: 'martes', label: 'Martes' },
  { id: 'miercoles', label: 'Miércoles' },
  { id: 'jueves', label: 'Jueves' },
  { id: 'viernes', label: 'Viernes' },
  { id: 'sabado', label: 'Sábado' },
  { id: 'domingo', label: 'Domingo', closed: true },
];

const WEEKDAY_BASE = [
  { time: '07:00', classes: ['wod', 'openbox', 'hybrid'] },
  { time: '08:00', classes: ['wod', 'openbox'] },
  { time: '09:00', classes: ['funcional', 'openbox', 'hybrid'] },
  { time: '10:00', classes: ['wod', 'openbox'] },
  { time: '11:00', classes: ['funcional', 'openbox', 'hybrid'] },
  { time: '12:00', classes: ['openbox'] },
  { time: '13:00', classes: ['wod', 'openbox', 'hybrid'] },
  { time: '14:30', classes: ['wod', 'openbox'] },
  { time: '16:00', classes: ['wod', 'openbox', 'hybrid'] },
  { time: '17:00', classes: ['wod', 'openbox'] },
  { time: '18:00', classes: ['wod', 'funcional', 'openbox', 'hybrid'] },
  { time: '19:00', classes: ['wod', 'funcional', 'openbox'] },
  { time: '20:00', classes: ['wod', 'openbox'] },
  { time: '21:00', classes: ['wod', 'funcional', 'openbox', 'hybrid'] },
];

// Lunes/miércoles/jueves siguen el horario base íntegro; martes y viernes
// tienen excepciones puntuales (sin Funcional a última hora) según los datos
// reales del cliente — se aplican aquí para no repetir el bloque 5 veces.
function weekdayWithException(overrides) {
  return WEEKDAY_BASE.map((slot) =>
    overrides[slot.time]
      ? { time: slot.time, classes: overrides[slot.time] }
      : { time: slot.time, classes: [...slot.classes] }
  );
}

const SCHEDULE = {
  lunes: weekdayWithException({}),
  martes: weekdayWithException({ '21:00': ['wod', 'openbox', 'hybrid'] }),
  miercoles: weekdayWithException({}),
  jueves: weekdayWithException({}),
  viernes: weekdayWithException({
    '19:00': ['wod', 'openbox'],
    '21:00': ['wod', 'openbox', 'hybrid'],
  }),
  sabado: [
    { time: '09:00', classes: ['wod', 'openbox'] },
    { time: '10:00', classes: ['openbox'] },
    { time: '10:30', classes: ['wod'] },
    { time: '11:00', classes: ['openbox'] },
  ],
  domingo: [],
};

const ALL_TIMES = [
  '07:00', '08:00', '09:00', '10:00', '10:30', '11:00', '12:00',
  '13:00', '14:30', '16:00', '17:00', '18:00', '19:00', '20:00', '21:00',
];

/**
 * FAQ: contenido de ejemplo razonable, a validar con el box antes de publicar.
 * Especialmente los puntos marcados abajo (horas de cancelación, aparcamiento,
 * caducidad de bonos) son suposiciones plausibles, no datos confirmados.
 */
const FAQ_ITEMS = [
  {
    q: '¿Necesito experiencia previa en CrossFit para apuntarme?',
    a: 'No, la mayoría de nuestros socios empezaron desde cero. Los coaches adaptan pesos, repeticiones y movimientos a tu nivel en cada clase, así que puedes entrenar codo con codo con gente más avanzada sin problema.',
  },
  {
    q: '¿Qué debo llevar el primer día?',
    a: 'Ropa cómoda que te permita moverte, calzado deportivo (idealmente de suela plana) y una botella de agua. El resto del material lo ponemos nosotros.',
  },
  {
    q: '¿El material de entrenamiento está incluido en la cuota?',
    a: 'Sí. Barras, discos, cajones, cuerdas, remo, bicis y el resto del material del box están incluidos en cualquiera de nuestras tarifas.',
  },
  {
    q: '¿Puedo cancelar o cambiar una clase ya reservada?',
    // TODO: confirmar con el box el plazo real de cancelación en WodBuster antes de publicar.
    a: 'Sí, puedes cancelar tu reserva desde la Zona de Socios con unas horas de antelación para liberar la plaza a otro compañero. Consulta el plazo exacto en tu panel de WodBuster.',
  },
  {
    q: '¿Hay permanencia mínima?',
    a: 'Las tarifas mensuales no tienen permanencia. Si prefieres ahorrar, puedes pagar por adelantado 3, 6 o 12 meses con descuento — el compromiso es solo el que tú elijas.',
  },
  {
    q: '¿Cuál es la diferencia entre Wod, Funcional, Open Box e Hybrid?',
    a: 'El Wod es la clase diaria de CrossFit; Funcional trabaja fuerza y resistencia sin técnica avanzada; Open Box es horario libre para entrenar por tu cuenta; e Hybrid combina carrera y estaciones al estilo Hyrox. Tienes el detalle completo en la sección de Horarios.',
  },
  {
    q: '¿Ofrecéis alguna clase de prueba?',
    a: 'Sí, una clase de prueba gratuita para que conozcas las instalaciones, a los coaches y cómo trabajamos antes de decidirte. Resérvala desde el formulario de contacto.',
  },
  {
    q: '¿Hay aparcamiento cerca del box?',
    // TODO: confirmar con el box los detalles reales de aparcamiento en la zona.
    a: 'Sí, encontrarás aparcamiento gratuito en las inmediaciones de C/ Siroco 17.',
  },
];

document.addEventListener('alpine:init', () => {
  Alpine.data('siteHeader', () => ({
    mobileOpen: false,
    scrolled: false,
    // Antes de saber si hay sesión, no mostramos ni "Zona Socios" ni "Mi
    // cuenta" con un enlace que podría ser el equivocado un instante.
    cuenta: { autenticado: false, rol: null },
    init() {
      this.scrolled = window.scrollY > 12;
      window.addEventListener(
        'scroll',
        () => {
          this.scrolled = window.scrollY > 12;
        },
        { passive: true }
      );

      fetch('php/session-status.php')
        .then((res) => (res.ok ? res.json() : null))
        .then((data) => {
          if (data) this.cuenta = data;
        })
        .catch(() => {
          // Sin PHP disponible (ej. abriendo el HTML suelto): se queda
          // como "Zona Socios" -> login, un destino razonable por defecto.
        });
    },
    closeMobile() {
      this.mobileOpen = false;
    },
    get cuentaHref() {
      if (!this.cuenta.autenticado) return 'php/auth/login.php';
      return this.cuenta.rol === 'admin' ? 'php/admin/' : 'php/cliente/';
    },
    get cuentaLabel() {
      return this.cuenta.autenticado ? 'Mi cuenta' : 'Zona Socios';
    },
  }));

  Alpine.data('schedule', () => ({
    DAYS,
    CLASS_TYPES,
    ALL_TIMES,
    activeDay: 'lunes',
    activeFilter: 'all',
    weekView: false,
    hoveredDay: null,
    // Aforo real (solo números, sin datos de clientes) para el día activo,
    // clave "hora-Tipo" -> {aforo_maximo, confirmadas}. Viene de
    // php/horario-publico.php. Si un día todavía no tiene clases reales
    // generadas por el admin, se queda vacío y simplemente no se pintan
    // cuadraditos para ese día (el horario de siempre se ve igual).
    aforoReal: {},
    // Día de la semana real de hoy — para el indicador visual "hoy" en los
    // tabs, independiente de cuál esté seleccionado.
    hoyId: 'lunes',
    init() {
      const map = ['domingo', 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado'];
      const today = map[new Date().getDay()];
      this.hoyId = today;
      if (SCHEDULE[today]) this.activeDay = today;
      this.cargarAforoReal();
    },
    get currentDay() {
      return this.DAYS.find((d) => d.id === this.activeDay);
    },
    get currentSlots() {
      return SCHEDULE[this.activeDay] || [];
    },
    slotsFor(dayId, time) {
      const slot = (SCHEDULE[dayId] || []).find((s) => s.time === time);
      return slot ? slot.classes : [];
    },
    setDay(id) {
      this.activeDay = id;
      this.cargarAforoReal();
    },
    setFilter(id) {
      this.activeFilter = this.activeFilter === id ? 'all' : id;
    },
    isDimmed(type) {
      return this.activeFilter !== 'all' && this.activeFilter !== type;
    },
    /**
     * Navegación por teclado con flechas para un grupo de botones tipo
     * tablist/radiogroup (patrón WAI-ARIA de "roving tabindex"): solo el
     * botón activo tiene tabindex="0", el resto -1, así Tab entra/sale del
     * grupo de una vez y las flechas mueven la selección dentro de él.
     *
     * @param event   El evento keydown, con .currentTarget = contenedor del grupo
     * @param seleccionar   Callback a la que se le pasa el data-value del botón al que se navega
     */
    navegarConFlechas(event, seleccionar) {
      const teclas = ['ArrowRight', 'ArrowLeft', 'ArrowUp', 'ArrowDown', 'Home', 'End'];
      if (!teclas.includes(event.key)) return;

      const botones = Array.from(event.currentTarget.querySelectorAll('[role="tab"], [role="radio"]'));
      const actual = botones.indexOf(document.activeElement);
      if (actual === -1) return;

      let siguiente = actual;
      if (event.key === 'ArrowRight' || event.key === 'ArrowDown') siguiente = (actual + 1) % botones.length;
      else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') siguiente = (actual - 1 + botones.length) % botones.length;
      else if (event.key === 'Home') siguiente = 0;
      else if (event.key === 'End') siguiente = botones.length - 1;

      event.preventDefault();
      botones[siguiente].focus();
      seleccionar(botones[siguiente].dataset.value);
    },
    // Próxima fecha real (YYYY-MM-DD) que cae en el día de la semana
    // seleccionado — el horario público es un patrón semanal abstracto,
    // pero las clases reales en base de datos tienen fecha concreta.
    proximaFechaParaDia(dayId) {
      const indices = { domingo: 0, lunes: 1, martes: 2, miercoles: 3, jueves: 4, viernes: 5, sabado: 6 };
      const hoy = new Date();
      let diff = indices[dayId] - hoy.getDay();
      if (diff < 0) diff += 7;
      const fecha = new Date(hoy);
      fecha.setDate(hoy.getDate() + diff);
      return fecha.toISOString().slice(0, 10);
    },
    cargarAforoReal() {
      const fecha = this.proximaFechaParaDia(this.activeDay);
      this.aforoReal = {};
      fetch('php/horario-publico.php?fecha=' + fecha)
        .then((res) => (res.ok ? res.json() : null))
        .then((data) => {
          if (!data || !Array.isArray(data.clases)) return;
          const mapa = {};
          data.clases.forEach((c) => {
            mapa[c.hora_inicio + '-' + c.tipo] = c;
          });
          this.aforoReal = mapa;
        })
        .catch(() => {
          // Sin conexión o BD no disponible: el horario sigue mostrándose
          // igual, solo que sin los cuadraditos de aforo.
        });
    },
    // cls es la clave interna (wod/funcional/openbox/hybrid); el backend
    // guarda la etiqueta (Wod/Funcional/Open Box/Hybrid) — se traduce aquí.
    squaresFor(time, cls) {
      const info = this.aforoReal[time + '-' + this.CLASS_TYPES[cls].label];
      if (!info) return null;
      return Array.from({ length: info.aforo_maximo }, (_, i) => i < info.confirmadas);
    },
  }));

  Alpine.data('faq', () => ({
    items: FAQ_ITEMS,
    openIndex: 0,
    toggle(i) {
      this.openIndex = this.openIndex === i ? null : i;
    },
  }));

  Alpine.data('contactForm', () => ({
    fields: { nombre: '', email: '', telefono: '', mensaje: '' },
    privacidad: false,
    status: 'idle', // idle | submitting | success | error
    serverErrors: {},
    generalError: '',

    // Espeja las reglas de php/contact.php: evita un viaje al servidor para
    // errores obvios, pero el servidor sigue siendo la validación real
    // (nunca hay que confiar solo en JS, que el usuario puede saltarse).
    validate() {
      const errors = {};
      const nombre = this.fields.nombre.trim();
      const email = this.fields.email.trim();
      const telefono = this.fields.telefono.trim();
      const mensaje = this.fields.mensaje.trim();

      if (!nombre || nombre.length > 100) {
        errors.nombre = 'Introduce tu nombre.';
      }
      if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errors.email = 'Introduce un email válido.';
      }
      if (telefono && !/^[0-9+()\s.-]{6,20}$/.test(telefono)) {
        errors.telefono = 'Introduce un teléfono válido (o déjalo en blanco).';
      }
      if (!mensaje || mensaje.length > 3000) {
        errors.mensaje = 'Escribe tu mensaje (máximo 3000 caracteres).';
      }
      if (!this.privacidad) {
        errors.privacidad = 'Debes aceptar la política de privacidad.';
      }
      return errors;
    },

    submit() {
      this.serverErrors = {};
      this.generalError = '';

      const clientErrors = this.validate();
      if (Object.keys(clientErrors).length > 0) {
        this.serverErrors = clientErrors;
        this.status = 'error';
        return;
      }

      this.status = 'submitting';

      const formData = new FormData();
      formData.append('nombre', this.fields.nombre);
      formData.append('email', this.fields.email);
      formData.append('telefono', this.fields.telefono);
      formData.append('mensaje', this.fields.mensaje);
      formData.append('privacidad', this.privacidad ? 'on' : '');
      // Honeypot: un humano nunca rellena este campo, un bot suele hacerlo.
      formData.append('website', this.$refs.honeypot ? this.$refs.honeypot.value : '');

      fetch('php/contact.php', { method: 'POST', body: formData })
        .then((res) => res.json().then((data) => ({ httpStatus: res.status, data })))
        .then(({ data }) => {
          if (data.ok) {
            this.status = 'success';
            this.fields = { nombre: '', email: '', telefono: '', mensaje: '' };
            this.privacidad = false;
            return;
          }
          if (data.errors) {
            this.serverErrors = data.errors;
            this.status = 'error';
            return;
          }
          this.generalError = 'No se pudo enviar el mensaje. Inténtalo de nuevo o llámanos al 600 265 451.';
          this.status = 'error';
        })
        .catch(() => {
          this.generalError = 'No se pudo enviar el mensaje. Comprueba tu conexión e inténtalo de nuevo.';
          this.status = 'error';
        });
    },
  }));

  // Guardamos la preferencia como {necesarias, terceros, fecha} (no un
  // simple "sí/no") porque la Guía de Cookies de la AEPD exige poder
  // rechazar sin perder la posibilidad de aceptar solo una categoría
  // ("terceros": el vídeo de YouTube y el mapa de Google Maps embebidos).
  // Se expone en un store de Alpine, no solo en el propio componente del
  // banner, para que los embeds de vídeo/mapa puedan leerlo y reaccionar
  // al momento si el usuario cambia su elección — sin recargar la página.
  const COOKIE_CONSENT_KEY = 'mugiwara_cookie_consent';

  function leerConsentimientoGuardado() {
    try {
      const guardado = localStorage.getItem(COOKIE_CONSENT_KEY);
      return guardado ? JSON.parse(guardado) : null;
    } catch (e) {
      // Modo privado, localStorage bloqueado, o JSON corrupto de una
      // versión anterior del banner: tratamos como "todavía sin decidir".
      return null;
    }
  }

  Alpine.store('cookies', {
    terceros: (leerConsentimientoGuardado() || {}).terceros === true,
    guardar(terceros) {
      this.terceros = terceros;
      try {
        localStorage.setItem(
          COOKIE_CONSENT_KEY,
          JSON.stringify({ necesarias: true, terceros, fecha: new Date().toISOString() })
        );
      } catch (e) {
        // Si no se puede persistir, la preferencia solo dura esta visita
        // — el banner volverá a salir la próxima vez, no rompe nada.
      }
    },
  });

  Alpine.data('cookieConsent', () => ({
    visible: false,
    mostrarConfig: false,
    // Estado del interruptor de "terceros" mientras se está configurando,
    // separado del store real: no se aplica hasta pulsar "Guardar
    // preferencias" (igual que "Aceptar todas"/"Rechazar todas" tampoco
    // tocan nada hasta que el usuario pulsa ese botón concreto).
    tercerosTmp: false,
    init() {
      this.visible = leerConsentimientoGuardado() === null;
      this.tercerosTmp = Alpine.store('cookies').terceros;
    },
    acceptAll() {
      this.finalizar(true);
    },
    rejectAll() {
      this.finalizar(false);
    },
    abrirConfig() {
      this.tercerosTmp = Alpine.store('cookies').terceros;
      this.mostrarConfig = true;
    },
    guardarConfig() {
      this.finalizar(this.tercerosTmp);
    },
    finalizar(terceros) {
      Alpine.store('cookies').guardar(terceros);
      this.mostrarConfig = false;
      this.visible = false;
    },
  }));
});

/**
 * Corrige el scroll a un ancla (#horarios, #tarifas...) cuando se entra
 * directamente con esa URL. El navegador calcula esa posición muy pronto,
 * antes de que Alpine termine de expandir las secciones que arrancan
 * ocultas con x-cloak — así que el destino real se mueve justo después de
 * que el navegador ya haya hecho el scroll. Alpine dispara 'alpine:initialized'
 * cuando termina su primer montaje completo; ahí reajustamos, dando dos
 * frames de margen para que el layout ya esté asentado.
 */
document.addEventListener('alpine:initialized', () => {
  if (!location.hash) return;
  const target = document.querySelector(location.hash);
  if (!target) return;
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      target.scrollIntoView({ block: 'start' });
    });
  });
});
