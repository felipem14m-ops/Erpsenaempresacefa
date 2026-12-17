/**
 * SGC · Capa de movimiento
 * - Scroll suave con Lenis (si está cargado) que se pausa con modales.
 * - Revelado de bloques y títulos al entrar en pantalla.
 * - Contadores animados ([data-count] o .sgc-countup).
 * - Barra de progreso, botón "volver arriba" y efecto onda en botones.
 * Se reinicia sola cuando fluid.js reemplaza el contenido de la página.
 */
(function () {
    'use strict';

    const reducido = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const root = document.documentElement;
    root.classList.add('js-motion');

    /* ---------- Scroll suave ---------- */
    let lenis = null;
    if (!reducido && typeof window.Lenis === 'function') {
        lenis = new window.Lenis({
            duration: 1.1,
            easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); },
            smoothWheel: true,
            wheelMultiplier: 1,
            touchMultiplier: 1.5,
            prevent: function (nodo) {
                // Zonas con scroll propio: no se intercepta la rueda.
                return !!nodo.closest('.modal, .main-sidebar, .dropdown-menu, .table-responsive, .hero-docs-scroll, .swal2-container, [data-lenis-prevent]');
            }
        });
        window.sgcLenis = lenis;
        (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(performance.now());

        document.addEventListener('show.bs.modal', function () { lenis.stop(); });
        document.addEventListener('hidden.bs.modal', function () {
            if (!document.querySelector('.modal.show')) lenis.start();
        });
    }

    function irA(destino, offset) {
        if (lenis) lenis.scrollTo(destino, { offset: offset || 0 });
        else if (typeof destino === 'number') window.scrollTo({ top: destino, behavior: reducido ? 'auto' : 'smooth' });
        else destino.scrollIntoView({ behavior: reducido ? 'auto' : 'smooth', block: 'start' });
    }

    // Anclas internas (#seccion) con desplazamiento suave y compensación del navbar.
    document.addEventListener('click', function (e) {
        const a = e.target.closest('a[href^="#"]');
        if (!a || a.hasAttribute('data-bs-toggle') || a.getAttribute('href').length < 2) return;
        let destino;
        try { destino = document.querySelector(a.getAttribute('href')); } catch (err) { return; }
        if (!destino) return;
        e.preventDefault();
        const nav = document.querySelector('.main-header, .navbar.fixed-top, header.sticky-top');
        irA(destino, -((nav ? nav.offsetHeight : 0) + 12));
        history.replaceState(null, '', a.getAttribute('href'));
    });

    /* ---------- Barra de progreso y volver arriba ---------- */
    const barra = document.createElement('div');
    barra.className = 'sgc-scroll-progress';
    barra.setAttribute('aria-hidden', 'true');
    document.body.appendChild(barra);

    const arriba = document.createElement('button');
    arriba.type = 'button';
    arriba.className = 'sgc-to-top';
    arriba.setAttribute('aria-label', 'Volver arriba');
    arriba.innerHTML = '<i class="fas fa-arrow-up" aria-hidden="true"></i>';
    arriba.addEventListener('click', function () { irA(0); });
    document.body.appendChild(arriba);

    let pendiente = false;
    function alDesplazar() {
        if (pendiente) return;
        pendiente = true;
        requestAnimationFrame(function () {
            const max = root.scrollHeight - window.innerHeight;
            const y = window.scrollY;
            barra.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, y / max) : 0) + ')';
            arriba.classList.toggle('is-visible', y > 480);
            pendiente = false;
        });
    }
    window.addEventListener('scroll', alDesplazar, { passive: true });
    alDesplazar();

    /* ---------- Onda en botones ---------- */
    document.addEventListener('pointerdown', function (e) {
        const btn = e.target.closest('.btn:not(.btn-close):not(:disabled), .btn-sena-cta-primary, .btn-sena-cta-outline');
        if (!btn || reducido) return;
        const r = btn.getBoundingClientRect();
        const d = Math.max(r.width, r.height);
        const onda = document.createElement('span');
        onda.className = 'sgc-ripple';
        onda.style.cssText = 'position:absolute;width:' + d + 'px;height:' + d + 'px;left:' + (e.clientX - r.left - d / 2) + 'px;top:' + (e.clientY - r.top - d / 2) + 'px';
        btn.appendChild(onda);
        onda.addEventListener('animationend', function () { onda.remove(); });
    });

    /* ---------- Revelado al hacer scroll ---------- */
    // En la portada las entradas son reversibles: el texto sale al abandonar la pantalla.
    const reversible = !!document.querySelector('.welcome-hero-section');
    if (reversible) root.classList.add('sgc-reversible');

    const observador = 'IntersectionObserver' in window && !reducido
        ? new IntersectionObserver(function (entradas) {
            entradas.forEach(function (en) {
                if (reversible && en.target.matches('.sgc-split, [data-reveal]')) {
                    const arriba = en.boundingClientRect.top < (en.rootBounds ? en.rootBounds.top : 0) + 10;
                    en.target.classList.toggle('is-in', en.isIntersecting);
                    en.target.classList.toggle('is-out-up', !en.isIntersecting && arriba);
                    return;
                }
                if (!en.isIntersecting) return;
                en.target.classList.add('is-in');
                if (en.target.matches('[data-count], .sgc-countup')) contar(en.target);
                observador.unobserve(en.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' })
        : null;

    function observar(el) {
        if (observador) observador.observe(el);
        else {
            el.classList.add('is-in');
            if (el.matches('[data-count], .sgc-countup')) contar(el);
        }
    }

    /**
     * Divide un título en palabras. Conserva los <span> internos (colores, resaltados)
     * dividiendo sus nodos de texto; se omite si contiene iconos u otros elementos.
     */
    function dividir(titulo) {
        if (titulo.dataset.split === 'done') return false;
        if (titulo.querySelector(':scope *:not(span):not(strong):not(em):not(br), i, svg, img')) return false;
        const texto = titulo.textContent.replace(/\s+/g, ' ').trim();
        const total = texto.split(' ').length;
        if (!texto || total > 18) return false;

        let i = 0;
        (function recorrer(nodo) {
            Array.from(nodo.childNodes).forEach(function (h) {
                if (h.nodeType === 1) { recorrer(h); return; }
                if (h.nodeType !== 3 || !h.textContent.trim()) return;
                const frag = document.createDocumentFragment();
                h.textContent.split(/(\s+)/).forEach(function (p) {
                    if (!p) return;
                    if (/^\s+$/.test(p)) { frag.appendChild(document.createTextNode(' ')); return; }
                    const w = document.createElement('span');
                    w.className = 'sgc-word';
                    w.setAttribute('aria-hidden', 'true');
                    w.style.setProperty('--i', i++);
                    const inner = document.createElement('span');
                    inner.textContent = p;
                    w.appendChild(inner);
                    frag.appendChild(w);
                });
                h.replaceWith(frag);
            });
        })(titulo);

        titulo.setAttribute('aria-label', texto);
        titulo.classList.add('sgc-split');
        titulo.dataset.split = 'done';
        return true;
    }

    /* ---------- Interacciones con puntero fino (ratón) ---------- */
    const punteroFino = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    if (punteroFino && !reducido) {
        // Foco de luz que sigue al cursor dentro de botones y tarjetas.
        document.addEventListener('pointermove', function (e) {
            const el = e.target.closest('.btn, .btn-sena-cta-primary, .btn-sena-cta-outline, .sgc-tilt, .content-wrapper .card.sgc-hoverable');
            if (!el) return;
            const r = el.getBoundingClientRect();
            el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            el.style.setProperty('--my', (e.clientY - r.top) + 'px');
        }, { passive: true });

        // Botones magnéticos: se desplazan levemente hacia el cursor.
        document.addEventListener('pointermove', function (e) {
            const el = e.target.closest('[data-magnetic], .btn-sena-cta-primary, .btn-sena-cta-outline');
            if (!el) return;
            const r = el.getBoundingClientRect();
            const x = (e.clientX - r.left - r.width / 2) / r.width;
            const y = (e.clientY - r.top - r.height / 2) / r.height;
            el.style.setProperty('--mag-x', (x * 10).toFixed(2) + 'px');
            el.style.setProperty('--mag-y', (y * 8).toFixed(2) + 'px');
        }, { passive: true });
        document.addEventListener('pointerout', function (e) {
            const el = e.target.closest('[data-magnetic], .btn-sena-cta-primary, .btn-sena-cta-outline, .sgc-tilt');
            if (!el || el.contains(e.relatedTarget)) return;
            el.style.removeProperty('--mag-x');
            el.style.removeProperty('--mag-y');
            el.style.removeProperty('--rx');
            el.style.removeProperty('--ry');
        });

        // Inclinación 3D sutil en tarjetas marcadas con .sgc-tilt.
        document.addEventListener('pointermove', function (e) {
            const el = e.target.closest('.sgc-tilt');
            if (!el) return;
            const r = el.getBoundingClientRect();
            el.style.setProperty('--ry', (((e.clientX - r.left) / r.width - 0.5) * 6).toFixed(2) + 'deg');
            el.style.setProperty('--rx', ((0.5 - (e.clientY - r.top) / r.height) * 6).toFixed(2) + 'deg');
        }, { passive: true });
    }

    /* ---------- Parallax y navbar compacta ---------- */
    let parallax = [];
    function medirParallax() {
        parallax = Array.from(document.querySelectorAll('[data-parallax]'));
    }
    function aplicarParallax() {
        if (reducido) return;
        const vh = window.innerHeight;
        parallax.forEach(function (el) {
            const r = el.getBoundingClientRect();
            if (r.bottom < -100 || r.top > vh + 100) return;
            const vel = parseFloat(el.dataset.parallax) || 0.08;
            const centro = r.top + r.height / 2 - vh / 2;
            el.style.setProperty('--parallax-y', (-centro * vel).toFixed(1) + 'px');
        });
        const nav = document.querySelector('.welcome-navbar, .main-header');
        if (nav) nav.classList.toggle('is-scrolled', window.scrollY > 24);
    }
    window.addEventListener('scroll', function () { requestAnimationFrame(aplicarParallax); }, { passive: true });

    /** Contador numérico respetando separadores y sufijos (ej. "1.250", "85%"). */
    function contar(el) {
        if (el.dataset.counted || reducido) return;
        const texto = el.textContent.trim();
        const m = texto.match(/^([^\d-]*)(-?[\d.,]+)(.*)$/);
        const objetivo = el.dataset.count !== undefined && el.dataset.count !== ''
            ? parseFloat(el.dataset.count)
            : m ? parseFloat(m[2].replace(/\./g, '').replace(',', '.')) : NaN;
        if (isNaN(objetivo)) return;
        el.dataset.counted = '1';
        const pre = m ? m[1] : '', suf = m ? m[3] : '';
        const decimales = (String(objetivo).split('.')[1] || '').length;
        const fmt = new Intl.NumberFormat('es-CO', { minimumFractionDigits: decimales, maximumFractionDigits: decimales });
        const inicio = performance.now(), dur = 1100;
        (function paso(t) {
            const p = Math.min(1, (t - inicio) / dur);
            const e = 1 - Math.pow(1 - p, 3);
            el.textContent = pre + fmt.format(objetivo * e) + suf;
            if (p < 1) requestAnimationFrame(paso);
        })(inicio);
    }

    function iniciar(contexto) {
        contexto = contexto || document;

        // Títulos de página y de sección.
        contexto.querySelectorAll('.content-wrapper h1, .content-wrapper h2, .welcome-section-title, .hero-title-main, [data-split]').forEach(function (h) {
            if (!h.closest('.modal, .card-header, table') && dividir(h)) observar(h);
        });

        // Etiquetas de sección y subtítulos: entrada suave.
        contexto.querySelectorAll('.pill-section-tag, .welcome-section-subtitle, .welcome-hero-subtitle, .content-wrapper .content-header p').forEach(function (el) {
            if (!el.hasAttribute('data-reveal') && !el.closest('.reveal-from-left, .reveal-from-right')) {
                el.setAttribute('data-reveal', 'fade');
                observar(el);
            }
        });

        // Parallax suave en el panel ilustrativo del hero.
        contexto.querySelectorAll('.hero-mint-canvas').forEach(function (el) {
            if (!el.hasAttribute('data-parallax')) el.setAttribute('data-parallax', '0.06');
        });
        contexto.querySelectorAll('.welcome-section-bg-alt .card, #funcionalidades .row > [class*="col-"] > div, #roles .row > [class*="col-"] > div').forEach(function (el) {
            el.classList.add('sgc-tilt');
        });
        medirParallax();
        aplicarParallax();

        // Tarjetas: aparición escalonada por fila.
        let i = 0, padre = null;
        contexto.querySelectorAll('.content-wrapper .card, .content-wrapper .alert:not(.alert-dismissible)').forEach(function (c) {
            if (c.closest('.modal') || c.parentElement.closest('.card') || c.hasAttribute('data-reveal')) return;
            const grupo = c.closest('.row') || c.parentElement;
            i = grupo === padre ? i + 1 : 0;
            padre = grupo;
            c.setAttribute('data-reveal', '');
            c.style.setProperty('--reveal-delay', Math.min(i, 6) * 70 + 'ms');
            if (c.querySelector('a[href], [onclick]') || c.matches('a, [onclick]')) c.classList.add('sgc-hoverable');
            observar(c);
        });

        // Elementos marcados manualmente.
        contexto.querySelectorAll('[data-reveal]:not(.is-in), [data-count], .sgc-countup').forEach(observar);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { iniciar(); });
    else iniciar();

    // fluid.js reemplaza el contenido: se vuelve a aplicar y se sincroniza Lenis.
    const contenido = document.querySelector('.content-wrapper');
    if (contenido && 'MutationObserver' in window) {
        let espera;
        new MutationObserver(function () {
            clearTimeout(espera);
            espera = setTimeout(function () {
                iniciar(contenido);
                if (lenis) lenis.resize();
                alDesplazar();
            }, 30);
        }).observe(contenido, { childList: true });
    }

    /* ---------- Scroll scrub (portada): cards ligadas al desplazamiento ----------
     * Cada card calcula su progreso de entrada (desde abajo) y de salida (por arriba)
     * y lo interpola con inercia, como en sitios de producto tipo Apple/Nike. */
    const scrubs = [];
    const SEL_CARDS = '#funcionalidades .row > [class*="col-"], #roles .row > [class*="col-"], #sgc-areas-view .area-card, .welcome-cta-section';

    function registrarScrub() {
        if (reducido || !reversible) return;
        scrubs.length = 0;
        document.querySelectorAll(SEL_CARDS).forEach(function (el) {
            el.classList.remove('reveal-from-left', 'reveal-from-right', 'reveal-from-bottom', 'reveal-scale-up');
            el.classList.add('sgc-scrub');
            const hermanos = el.parentElement ? Array.from(el.parentElement.children) : [el];
            const cols = Math.max(1, Math.round((el.parentElement || el).offsetWidth / Math.max(1, el.offsetWidth)));
            const prev = el._scrub;
            el._scrub = prev || { e: 0, x: 0 };
            el._scrub.col = hermanos.indexOf(el) % cols;
            el._scrub.lado = el._scrub.col === 0 && cols > 2 ? -1 : (el._scrub.col === cols - 1 && cols > 2 ? 1 : 0);
            scrubs.push(el);
        });
        const hero = document.querySelector('.welcome-hero-section .anim-hero-left');
        if (hero) { hero._scrub = hero._scrub || { e: 1, x: 0, hero: true }; scrubs.push(hero); }
        animarScrub();
    }

    const lerp = function (a, b, t) { return a + (b - a) * t; };
    const clamp = function (v) { return v < 0 ? 0 : v > 1 ? 1 : v; };
    const suave = function (t) { return 1 - Math.pow(1 - t, 3); };
    let scrubActivo = false;

    function pasoScrub() {
        const vh = window.innerHeight;
        const nav = document.querySelector('.welcome-navbar');
        const techo = nav ? nav.offsetHeight : 0;
        let enMovimiento = false;

        scrubs.forEach(function (el) {
            const s = el._scrub;
            const r = el.getBoundingClientRect();
            if (r.bottom < -200 || r.top > vh + 200) { s.e = s.hero ? 1 : 0; return; }

            // Entrada: recorrido del 0 al 1 en el último 40 % inferior de la pantalla.
            const retraso = (s.col || 0) * 0.07;
            const eObj = s.hero ? 1 : clamp((vh - r.top) / (vh * 0.42) - retraso);
            // Salida: comienza cuando la card toca la barra superior.
            const xObj = clamp((techo + 40 - r.top) / (r.height * (s.hero ? 0.9 : 1.1)));

            s.e = lerp(s.e, eObj, 0.16);
            s.x = lerp(s.x, xObj, 0.16);
            if (Math.abs(s.e - eObj) > 0.001 || Math.abs(s.x - xObj) > 0.001) enMovimiento = true;

            const e = suave(s.e), x = suave(s.x);
            const ty = (1 - e) * 80 - x * (s.hero ? 90 : 40);
            const tx = (1 - e) * 40 * (s.lado || 0);
            const esc = (0.9 + 0.1 * e) * (1 - x * 0.08);
            const op = Math.min(e, 1 - x * 0.85);
            const blur = (1 - e) * 8 + x * 6;

            // El hero conserva su animación de carga hasta que empieza a salir.
            if (s.hero && x < 0.002) { el.style.removeProperty('opacity'); el.style.translate = ''; el.style.scale = ''; el.style.filter = ''; return; }
            el.style.setProperty('opacity', op.toFixed(3), 'important');
            el.style.translate = tx.toFixed(1) + 'px ' + ty.toFixed(1) + 'px';
            el.style.scale = esc.toFixed(4);
            el.style.filter = blur > 0.15 ? 'blur(' + blur.toFixed(2) + 'px)' : '';
        });

        if (enMovimiento) requestAnimationFrame(pasoScrub);
        else scrubActivo = false;
    }

    function animarScrub() {
        if (scrubActivo || !scrubs.length) return;
        scrubActivo = true;
        requestAnimationFrame(pasoScrub);
    }

    if (reversible && !reducido) {
        window.addEventListener('scroll', animarScrub, { passive: true });
        window.addEventListener('resize', function () { registrarScrub(); }, { passive: true });
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', registrarScrub);
        else registrarScrub();

        // Las tarjetas de área se cargan por AJAX: se registran al aparecer.
        const areas = document.getElementById('sgc-areas-view');
        if (areas && 'MutationObserver' in window) {
            let t;
            new MutationObserver(function () { clearTimeout(t); t = setTimeout(registrarScrub, 40); })
                .observe(areas, { childList: true, subtree: true });
        }
    }

    window.sgcMotion = { refresh: iniciar, scrollTo: irA };
})();
