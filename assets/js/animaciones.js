function iniciarReveal() {
  const elementos = document.querySelectorAll('.reveal');

  const observador = new IntersectionObserver((entradas) => {
    entradas.forEach((entrada, indice) => {
      if (entrada.isIntersecting) {
        const retraso = entrada.target.dataset.retraso || (indice * 220);
        setTimeout(() => {
          entrada.target.classList.add('visible');
        }, retraso);
        observador.unobserve(entrada.target);
      }
    });
  }, { threshold: 0.15, rootMargin: '0px 0px -50px 0px' });

  elementos.forEach((el) => observador.observe(el));
}

function iniciarTextoAnimado() {
  const bloques = document.querySelectorAll('.texto-animado');

  bloques.forEach((bloque) => {
    // Recorre los nodos hijos en vez de usar textContent/innerHTML planos,
    // para no perder <span> de color (p.ej. la palabra resaltada del título)
    // al reconstruir el bloque palabra a palabra.
    let indice = 0;
    const fragmentos = Array.from(bloque.childNodes).map((nodo) => {
      if (nodo.nodeType === Node.TEXT_NODE) {
        return nodo.textContent
          .split(' ')
          .filter((palabra) => palabra.length > 0)
          .map((palabra) => `<span class="palabra" style="transition-delay:${(indice++) * 110}ms">${palabra}&nbsp;</span>`)
          .join('');
      }
      if (nodo.nodeType === Node.ELEMENT_NODE) {
        return `<span class="palabra" style="transition-delay:${(indice++) * 110}ms">${nodo.outerHTML}&nbsp;</span>`;
      }
      return '';
    });
    bloque.innerHTML = fragmentos.join('');
  });

  const observador = new IntersectionObserver((entradas) => {
    entradas.forEach((entrada) => {
      if (entrada.isIntersecting) {
        entrada.target.classList.add('visible');
        observador.unobserve(entrada.target);
      }
    });
  }, { threshold: 0.3 });

  bloques.forEach((el) => observador.observe(el));
}

function iniciarBotonesMagneticos() {
  const botones = document.querySelectorAll('.boton-magnetico');

  botones.forEach((boton) => {
    const contenido = boton.querySelector('span') || boton;

    boton.addEventListener('mousemove', (e) => {
      const rect = boton.getBoundingClientRect();
      const x = e.clientX - rect.left - rect.width / 2;
      const y = e.clientY - rect.top - rect.height / 2;

      boton.style.transform = `translate(${x * 0.25}px, ${y * 0.25}px)`;
      contenido.style.transform = `translate(${x * 0.4}px, ${y * 0.4}px)`;
    });

    boton.addEventListener('mouseleave', () => {
      boton.style.transform = 'translate(0, 0)';
      contenido.style.transform = 'translate(0, 0)';
    });
  });
}

function iniciarImagenesReveal() {
  const imagenes = document.querySelectorAll('.imagen-reveal');

  const observador = new IntersectionObserver((entradas) => {
    entradas.forEach((entrada) => {
      if (entrada.isIntersecting) {
        setTimeout(() => entrada.target.classList.add('animada'), 100);
        observador.unobserve(entrada.target);
      }
    });
  }, { threshold: 0.2 });

  imagenes.forEach((el) => observador.observe(el));
}

function iniciarContadores() {
  const contadores = document.querySelectorAll('.contador');

  const observador = new IntersectionObserver((entradas) => {
    entradas.forEach((entrada) => {
      if (entrada.isIntersecting) {
        const el = entrada.target;
        const textoFinal = el.textContent;
        const destino = parseFloat(el.dataset.destino || textoFinal);
        const duracion = 2500;
        const inicio = performance.now();

        function actualizar(ahora) {
          const progreso = Math.min((ahora - inicio) / duracion, 1);
          const facil = 1 - Math.pow(1 - progreso, 3);
          el.textContent = Math.floor(facil * destino);
          if (progreso < 1) requestAnimationFrame(actualizar);
          else el.textContent = textoFinal;
        }

        requestAnimationFrame(actualizar);
        observador.unobserve(el);
      }
    });
  }, { threshold: 0.5 });

  contadores.forEach((el) => observador.observe(el));
}

document.addEventListener('DOMContentLoaded', () => {
  iniciarReveal();
  iniciarTextoAnimado();
  iniciarBotonesMagneticos();
  iniciarImagenesReveal();
  iniciarContadores();
});
