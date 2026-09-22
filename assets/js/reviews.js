/**
 * Testimonios: pide las reseñas de Google a php/reviews-proxy.php (que a su
 * vez cachea/llama a Places API con la key guardada en el servidor) y pinta
 * el carrusel. Si el proxy falla (sin caché ni credenciales todavía, o caída
 * puntual), usamos las reseñas de ejemplo de abajo para no dejar la sección
 * vacía — MARCADAS como fallback, sustitúyelas o quítalas si prefieres no
 * tener nunca contenido de ejemplo en producción.
 */

// FALLBACK: reseñas de ejemplo, solo se usan si php/reviews-proxy.php no
// puede devolver datos reales (sin config todavía, o Google + caché caídos).
const FALLBACK_RATING = 4.9;
const FALLBACK_RATING_COUNT = 60;
const FALLBACK_REVIEWS = [
  {
    authorName: 'Marta G.',
    authorPhoto: null,
    rating: 5,
    text: 'Empecé sin haber hecho CrossFit en mi vida y los coaches se adaptaron a mi nivel desde el primer día. Ahora no me lo perdería por nada.',
    relativeTime: 'hace 3 semanas',
  },
  {
    authorName: 'Alejandro R.',
    authorPhoto: null,
    rating: 5,
    text: 'El ambiente es lo que más engancha: aquí no eres un número, te conocen y te exigen justo lo que necesitas cada día.',
    relativeTime: 'hace 1 mes',
  },
  {
    authorName: 'Lucía M.',
    authorPhoto: null,
    rating: 4,
    text: 'Llevo un año entrenando Hyrox aquí y la mejora en resistencia se nota muchísimo. Instalaciones cuidadas y buen material.',
    relativeTime: 'hace 2 meses',
  },
];

// Añade aggregateRating al JSON-LD del negocio solo con datos reales de
// Google — nunca con las reseñas de ejemplo, para no publicar en datos
// estructurados una valoración que nadie ha dado de verdad.
function updateBusinessSchema(rating, reviewCount) {
  const script = document.getElementById('ld-business');
  if (!script) return;
  try {
    const data = JSON.parse(script.textContent);
    data.aggregateRating = {
      '@type': 'AggregateRating',
      ratingValue: rating,
      reviewCount: reviewCount,
    };
    script.textContent = JSON.stringify(data);
  } catch (e) {
    // Si el JSON-LD no es válido por algún motivo, no tocamos nada.
  }
}

function initials(name) {
  return (name || '')
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0].toUpperCase())
    .join('');
}

document.addEventListener('alpine:init', () => {
  Alpine.data('reviews', () => ({
    loading: true,
    isFallback: false,
    isStale: false,
    rating: null,
    userRatingCount: null,
    items: [],
    activeIndex: 0,
    autoplayId: null,

    init() {
      fetch('php/reviews-proxy.php')
        .then((res) => {
          if (!res.ok) throw new Error('proxy_error');
          return res.json();
        })
        .then((data) => {
          if (data.error || !Array.isArray(data.reviews) || data.reviews.length === 0) {
            throw new Error(data.error || 'empty_reviews');
          }
          this.rating = data.rating;
          this.userRatingCount = data.userRatingCount;
          this.items = data.reviews;
          this.isStale = !!data.stale;
          this.isFallback = false;
          if (data.rating && data.userRatingCount) {
            updateBusinessSchema(data.rating, data.userRatingCount);
          }
        })
        .catch(() => {
          this.rating = FALLBACK_RATING;
          this.userRatingCount = FALLBACK_RATING_COUNT;
          this.items = FALLBACK_REVIEWS;
          this.isFallback = true;
        })
        .finally(() => {
          this.loading = false;
          this.startAutoplay();
        });
    },

    initials(name) {
      return initials(name);
    },

    stars(rating) {
      const rounded = Math.round(rating || 0);
      return Array.from({ length: 5 }, (_, i) => i < rounded);
    },

    formattedRating() {
      return this.rating ? this.rating.toFixed(1).replace('.', ',') : '—';
    },

    next() {
      if (this.items.length === 0) return;
      this.activeIndex = (this.activeIndex + 1) % this.items.length;
    },
    prev() {
      if (this.items.length === 0) return;
      this.activeIndex = (this.activeIndex - 1 + this.items.length) % this.items.length;
    },
    goTo(index) {
      this.activeIndex = index;
    },
    startAutoplay() {
      this.stopAutoplay();
      if (this.items.length <= 1) return;
      this.autoplayId = setInterval(() => this.next(), 6000);
    },
    stopAutoplay() {
      if (this.autoplayId) {
        clearInterval(this.autoplayId);
        this.autoplayId = null;
      }
    },
  }));
});
