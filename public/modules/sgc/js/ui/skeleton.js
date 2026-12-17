/**
 * SGC · Skeleton screens, shimmer e interfaz optimista.
 * Escucha los eventos de fluid.js (sgc:carga-inicio / sgc:carga-fin):
 *  - Cambio de pantalla  -> skeleton de la vista completa (tras 120 ms, para no parpadear).
 *  - Filtros / paginación -> shimmer sobre las filas de las tablas.
 *  - Envío de formularios -> botón "Guardando…" y, en eliminaciones, la fila desaparece
 *    al instante; si el servidor rechaza la acción, se restaura con un aviso.
 *
 * Opciones en el HTML:
 *  data-optimista="eliminar" en un <form>: fuerza el borrado optimista.
 *  data-optimista="no"       en un <form>: lo desactiva.
 *  data-optimista-objetivo=".selector": elemento a ocultar (por defecto la fila / tarjeta).
 *  data-optimista-mensaje="Texto": mensaje del aviso instantáneo.
 */
(function () {
    'use strict';

    const CONTENIDO = '.content-wrapper';
    let temporizador = null;
    let pendiente = null; // { form, objetivo, boton, textoBoton }

    /* ---------- Utilidades ---------- */
    function sk(clase, estilo) {
        return '<span class="sgc-sk ' + clase + '"' + (estilo ? ' style="' + estilo + '"' : '') + '></span>';
    }

    let toastActual = null;
    function toast(texto, error) {
        toastActual?.remove();
        const t = document.createElement('div');
        t.className = 'sgc-toast-optimista' + (error ? ' error' : '');
        t.setAttribute('role', 'status');
        t.innerHTML = '<i class="fas ' + (error ? 'fa-rotate-left' : 'fa-check') + '"></i><span></span>';
        t.querySelector('span').textContent = texto;
        document.body.appendChild(t);
        toastActual = t;
        requestAnimationFrame(function () { t.classList.add('visible'); });
        setTimeout(function () {
            t.classList.remove('visible');
            setTimeout(function () { t.remove(); }, 350);
        }, error ? 4000 : 2200);
    }

    /* ---------- Skeleton de pantalla completa ---------- */
    function plantillaVista(url) {
        const esTablero = /dashboard|reportes|tablero/i.test(url.pathname) || /\/sgc\/?$/.test(url.pathname);
        let html = '<div class="sgc-skeleton-vista" aria-hidden="true">'
            + '<div class="sgc-sk-cab"><div>' + sk('sgc-sk-titulo') + sk('sgc-sk-sub') + '</div>' + sk('sgc-sk-boton') + '</div>';

        if (esTablero) {
            html += '<div class="sgc-sk-tarjetas">';
            for (let i = 0; i < 4; i++) {
                html += '<div class="sgc-sk-tarjeta">' + sk('sgc-sk-circulo')
                    + '<div>' + sk('sgc-sk-linea', 'width:55%') + sk('sgc-sk-linea', 'height:20px;width:35%') + '</div></div>';
            }
            html += '</div>';
        }

        html += '<div class="sgc-sk-panel">' + sk('sgc-sk-linea', 'width:25%;height:16px;margin-bottom:18px');
        const filas = esTablero ? 4 : 7;
        for (let f = 0; f < filas; f++) {
            html += '<div class="sgc-sk-fila">'
                + sk('', 'width:' + (60 + (f * 13) % 35) + '%')
                + sk('', 'width:' + (50 + (f * 17) % 45) + '%')
                + sk('', 'width:70%') + sk('', 'width:55%') + '</div>';
        }
        return html + '</div></div>';
    }

    function mostrarSkeletonVista(url) {
        const cont = document.querySelector(CONTENIDO);
        if (!cont) return;
        cont.querySelector('.sgc-skeleton-vista')?.remove();
        cont.insertAdjacentHTML('beforeend', plantillaVista(url));
        cont.classList.add('sgc-cargando-vista');
        window.scrollTo(0, 0);
    }

    function mostrarShimmerTablas() {
        document.querySelectorAll(CONTENIDO + ' table tbody').forEach(function (tb) {
            tb.classList.add('sgc-tabla-cargando');
        });
    }

    function limpiarCarga() {
        clearTimeout(temporizador);
        const cont = document.querySelector(CONTENIDO);
        if (!cont) return;
        cont.classList.remove('sgc-cargando-vista');
        cont.querySelectorAll('.sgc-skeleton-vista').forEach(function (n) { n.remove(); });
        cont.querySelectorAll('.sgc-tabla-cargando').forEach(function (n) { n.classList.remove('sgc-tabla-cargando'); });
    }

    /* ---------- Interfaz optimista ---------- */
    function metodoReal(form) {
        return (form.querySelector('input[name="_method"]')?.value || form.getAttribute('method') || 'GET').toUpperCase();
    }

    function objetivoOptimista(form) {
        const modo = form.dataset.optimista;
        if (modo === 'no') return null;
        if (modo !== 'eliminar' && metodoReal(form) !== 'DELETE') return null;
        if (form.dataset.optimistaObjetivo) return document.querySelector(form.dataset.optimistaObjetivo);
        return form.closest('tr, li, .card, [data-optimista-item]');
    }

    /** Botón que dispara el envío: el que se presionó o el primer botón de envío del formulario. */
    let ultimoBoton = null;
    document.addEventListener('click', function (e) {
        const b = e.target.closest('button, input[type="submit"]');
        if (b && b.form) ultimoBoton = b;
    }, true);

    function botonDeEnvio(form) {
        if (ultimoBoton && ultimoBoton.form === form && ultimoBoton.isConnected
            && (ultimoBoton.type === 'submit')) return ultimoBoton;
        // Confirmaciones (SweetAlert -> form.submit()) y formularios en modales con botón externo.
        return form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]')
            || (form.id && document.querySelector('[form="' + CSS.escape(form.id) + '"][type="submit"]'));
    }

    /** Spinner en el botón sin cambiar su tamaño. */
    function cargarBoton(boton) {
        if (!boton || boton.classList.contains('sgc-btn-guardando')) return;
        const r = boton.getBoundingClientRect();
        boton.dataset.sgcEstilo = boton.getAttribute('style') || '';
        boton.style.width = r.width + 'px';
        boton.style.height = r.height + 'px';
        boton.classList.add('sgc-btn-guardando');
        boton.setAttribute('aria-busy', 'true');
    }

    function liberarBoton(boton) {
        if (!boton || !boton.classList.contains('sgc-btn-guardando')) return;
        boton.classList.remove('sgc-btn-guardando');
        boton.removeAttribute('aria-busy');
        if (boton.dataset.sgcEstilo) boton.setAttribute('style', boton.dataset.sgcEstilo);
        else boton.removeAttribute('style');
        delete boton.dataset.sgcEstilo;
    }

    function aplicarOptimista(form) {
        const objetivo = objetivoOptimista(form);
        const boton = botonDeEnvio(form);
        pendiente = { form: form, objetivo: objetivo, boton: boton };

        if (objetivo) {
            objetivo.classList.add('sgc-optimista-saliendo');
            setTimeout(function () {
                if (pendiente && pendiente.objetivo === objetivo) objetivo.classList.add('sgc-optimista-oculto');
            }, 300);
            toast(form.dataset.optimistaMensaje || 'Registro eliminado');
        } else {
            cargarBoton(boton);
        }
    }

    function resolverOptimista(exito) {
        if (!pendiente) return;
        const p = pendiente;
        pendiente = null;
        liberarBoton(p.boton);
        if (!exito && p.objetivo && p.objetivo.isConnected) {
            p.objetivo.classList.remove('sgc-optimista-saliendo', 'sgc-optimista-oculto');
            void p.objetivo.offsetWidth;
            p.objetivo.classList.add('sgc-optimista-revertido');
            setTimeout(function () { p.objetivo.classList.remove('sgc-optimista-revertido'); }, 600);
            toast('No se pudo completar. Se restauró el registro.', true);
        }
    }

    // Formularios que se envían de forma normal (data-no-fluid, rutas fuera de fluid.js):
    // el spinner queda activo hasta que el navegador cambia de página.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (e.defaultPrevented || form.dataset.optimista === 'no'
            || (form.getAttribute('method') || 'GET').toUpperCase() !== 'POST'
            || (form.target && form.target !== '_self')) return;
        const boton = e.submitter || botonDeEnvio(form);
        cargarBoton(boton);
        // Si es una descarga, la página no cambia: se libera a los pocos segundos.
        setTimeout(function () { liberarBoton(boton); }, 6000);
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.sgc-btn-guardando').forEach(liberarBoton);
    });

    /* ---------- Eventos de fluid.js ---------- */
    document.addEventListener('sgc:carga-inicio', function (e) {
        const d = e.detail;
        clearTimeout(temporizador);
        if (d.esPost) {
            if (d.form) aplicarOptimista(d.form);
            return;
        }
        if (d.mismaPantalla) {
            mostrarShimmerTablas();
        } else {
            temporizador = setTimeout(function () { mostrarSkeletonVista(d.url); }, 120);
        }
    });

    document.addEventListener('sgc:carga-fin', function (e) {
        limpiarCarga();
        if (e.detail.esPost) resolverOptimista(e.detail.exito);
    });

    // Si el usuario vuelve con el botón "atrás" desde la caché del navegador.
    window.addEventListener('pageshow', limpiarCarga);

    /* ---------- Shimmer en imágenes ---------- */
    function prepararImagenes(raiz) {
        (raiz || document).querySelectorAll(CONTENIDO + ' img:not(.sgc-img-lista)').forEach(function (img) {
            img.classList.add('sgc-img-lista');
            if (img.complete && img.naturalWidth) return;
            img.classList.add('sgc-shimmer', 'sgc-img-cargando');
            const fin = function () { img.classList.remove('sgc-shimmer', 'sgc-img-cargando'); };
            img.addEventListener('load', fin, { once: true });
            img.addEventListener('error', fin, { once: true });
        });
    }
    prepararImagenes();
    document.addEventListener('sgc:carga-fin', function () { prepararImagenes(); });

    /* API pública para vistas que cargan datos con fetch propio. */
    window.SGC = window.SGC || {};
    window.SGC.skeleton = {
        /** Rellena un contenedor con N líneas de skeleton mientras llega la información. */
        lineas: function (contenedor, n) {
            if (!contenedor) return;
            let html = '';
            for (let i = 0; i < (n || 3); i++) html += sk('sgc-sk-linea', 'width:' + (90 - (i * 17) % 40) + '%');
            contenedor.innerHTML = html;
        },
        toast: toast,
    };
})();
