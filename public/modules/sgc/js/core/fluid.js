/**
 * Navegación fluida del SGC: actualiza el contenido y el menú sin recargar la página.
 * Es una mejora progresiva: los enlaces y formularios también funcionan sin este archivo.
 *
 * Usa data-no-fluid en un enlace o formulario para conservar la navegación normal.
 */
(function () {
    'use strict';

    const CONTENIDO = '.content-wrapper';
    const SCRIPTS = '#sgc-page-scripts';
    const MENU = '.main-sidebar';
    const envioNativo = HTMLFormElement.prototype.submit;

    let cargaActual = null;
    let enviando = false;
    let rutaActual = location.pathname + location.search;

    const barra = document.createElement('div');
    barra.className = 'sgc-progreso';
    barra.setAttribute('role', 'status');
    barra.setAttribute('aria-live', 'polite');
    document.body.appendChild(barra);

    function ocupado(activo) {
        barra.classList.toggle('activa', activo);
        barra.textContent = activo ? 'Cargando…' : '';
        document.querySelector(CONTENIDO)?.setAttribute('aria-busy', String(activo));
    }

    function esRutaFluida(url) {
        return url.origin === location.origin
            && url.pathname.startsWith('/sgc/')
            && !url.pathname.startsWith('/sgc/public/')
            && !/\/(download|download-adjunto|export|excel|pdf)(\/|$)/.test(url.pathname);
    }

    function avisar(titulo, texto) {
        if (window.Swal) {
            Swal.fire({ icon: 'error', title: titulo, text: texto, confirmButtonText: 'Entendido', confirmButtonColor: '#2E6F40' });
        } else {
            alert(titulo + '\n' + texto);
        }
    }

    function leerEstado(doc) {
        try {
            return JSON.parse(doc.getElementById('sgc-estado')?.textContent || '{}');
        } catch (e) {
            return {};
        }
    }

    function limpiarModales() {
        document.querySelectorAll('.modal').forEach(function (modal) {
            window.bootstrap?.Modal.getInstance(modal)?.dispose();
        });
        document.querySelectorAll('.modal-backdrop').forEach(function (fondo) { fondo.remove(); });
        document.body.classList.remove('modal-open', 'sidebar-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
    }

    /**
     * Ejecuta los scripts de la vista. El eval indirecto publica las funciones que usan los onclick,
     * pero mantiene let y const aislados: así una vista puede abrirse varias veces.
     * El código viene de la misma respuesta del servidor que se habría ejecutado al recargar.
     */
    function ejecutarScripts(contenedores) {
        const alCargar = [];
        const original = document.addEventListener;

        document.addEventListener = function (tipo, accion, opciones) {
            if (tipo === 'DOMContentLoaded') {
                alCargar.push(accion);
            } else {
                original.call(document, tipo, accion, opciones);
            }
        };

        try {
            contenedores.forEach(function (contenedor) {
                contenedor.querySelectorAll('script').forEach(function (script) {
                    if (script.src || (script.type && script.type !== 'text/javascript')) return;
                    try {
                        (0, eval)(script.textContent);
                    } catch (e) {
                        console.error('[SGC] Error en un script de la vista:', e);
                    }
                });
            });
        } finally {
            delete document.addEventListener;
        }

        alCargar.forEach(function (accion) {
            try {
                accion.call(document, new Event('DOMContentLoaded'));
            } catch (e) {
                console.error('[SGC] Error al iniciar la vista:', e);
            }
        });
    }

    /** Entrada suave del contenido nuevo (solo al cambiar de pantalla, no al filtrar). */
    function animarEntrada(contenedor, mismaPantalla) {
        if (mismaPantalla || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        contenedor.classList.remove('sgc-entrada');
        void contenedor.offsetWidth;
        contenedor.classList.add('sgc-entrada');
        setTimeout(function () { contenedor.classList.remove('sgc-entrada'); }, 700);
    }

    function mostrar(doc, url, guardarHistorial) {
        const nuevo = doc.querySelector(CONTENIDO);
        const nuevosScripts = doc.querySelector(SCRIPTS);
        const actual = document.querySelector(CONTENIDO);
        const actualesScripts = document.querySelector(SCRIPTS);

        if (!nuevo || !nuevosScripts || !actual || !actualesScripts) return false;

        const mismaPantalla = url.pathname === location.pathname;
        const posicion = window.scrollY;
        if (mismaPantalla && !url.hash) url.hash = location.hash;

        limpiarModales();
        if (guardarHistorial) {
            history[url.href === location.href ? 'replaceState' : 'pushState']({}, '', url.href);
        }
        rutaActual = url.pathname + url.search;
        document.title = doc.title;

        const token = doc.querySelector('meta[name="csrf-token"]')?.content;
        if (token) document.querySelector('meta[name="csrf-token"]').content = token;

        const menu = document.querySelector(MENU);
        const menuNuevo = doc.querySelector(MENU);
        if (menu && menuNuevo) {
            const desplazamiento = menu.querySelector('.sidebar')?.scrollTop || 0;
            menu.innerHTML = menuNuevo.innerHTML;
            const lista = menu.querySelector('.sidebar');
            if (lista) lista.scrollTop = desplazamiento;
        }

        actual.innerHTML = nuevo.innerHTML;
        actualesScripts.innerHTML = nuevosScripts.innerHTML;
        ejecutarScripts([actual, actualesScripts]);
        animarEntrada(actual, mismaPantalla);

        window.scrollTo(0, mismaPantalla ? posicion : 0);
        actual.focus({ preventScroll: true });
        window.cargarNotificaciones?.();

        return true;
    }

    function limpiarErrores(form) {
        form.querySelectorAll('.sgc-error').forEach(function (e) { e.remove(); });
        form.querySelectorAll('.is-invalid').forEach(function (campo) {
            campo.classList.remove('is-invalid');
            campo.removeAttribute('aria-invalid');
        });
    }

    /** Mantiene la ventana abierta y señala los errores, sin perder datos ni archivos. */
    function mostrarErrores(form, estado) {
        limpiarErrores(form);

        const errores = estado.errores || {};
        const mensajes = Object.values(errores).flat();
        if (estado.error) mensajes.unshift(estado.error);

        const resumen = document.createElement('div');
        resumen.className = 'alert alert-danger sgc-error m-3';
        resumen.setAttribute('role', 'alert');
        resumen.tabIndex = -1;
        mensajes.forEach(function (mensaje) {
            const linea = document.createElement('div');
            linea.textContent = mensaje;
            resumen.appendChild(linea);
        });
        (form.querySelector('.modal-body') || form).prepend(resumen);

        Object.keys(errores).forEach(function (nombre) {
            const campo = form.querySelector('[name="' + CSS.escape(nombre) + '"]:not([type="hidden"])');
            campo?.classList.add('is-invalid');
            campo?.setAttribute('aria-invalid', 'true');
        });

        resumen.scrollIntoView({ block: 'center' });
        resumen.focus({ preventScroll: true });
    }

    function nombreDescarga(respuesta) {
        const cabecera = respuesta.headers.get('content-disposition') || '';
        return cabecera.match(/filename="?([^";]+)"?/)?.[1] || 'descarga';
    }

    async function descargar(respuesta) {
        const enlace = document.createElement('a');
        enlace.href = URL.createObjectURL(await respuesta.blob());
        enlace.download = nombreDescarga(respuesta);
        document.body.appendChild(enlace);
        enlace.click();
        enlace.remove();
        setTimeout(function () { URL.revokeObjectURL(enlace.href); }, 10000);
    }

    async function cargar(destino, opciones) {
        const url = new URL(destino, location.href);
        const esPost = opciones.method === 'POST';
        if (enviando) return;

        // Avisos para skeleton.js (skeleton, shimmer e interfaz optimista).
        const emitir = function (nombre, extra) {
            document.dispatchEvent(new CustomEvent(nombre, { detail: Object.assign({
                url: url, esPost: esPost, form: opciones.form || null,
                mismaPantalla: url.pathname === location.pathname,
            }, extra) }));
        };
        let exito = false;

        cargaActual?.abort();
        const control = new AbortController();
        cargaActual = control;
        enviando = esPost;
        ocupado(true);
        emitir('sgc:carga-inicio');

        try {
            const respuesta = await fetch(url.href, {
                method: opciones.method || 'GET',
                body: opciones.body,
                signal: control.signal,
                credentials: 'same-origin',
                headers: { Accept: 'text/html,application/xhtml+xml' },
            });

            if (respuesta.status === 419) {
                avisar('Sesión expirada', 'Tu sesión expiró. Recarga la página e inicia sesión de nuevo.');
                return;
            }
            if (!respuesta.ok) {
                avisar('No se pudo completar la acción', respuesta.status === 403
                    ? 'No tienes permiso para realizar esta acción.'
                    : 'El servidor respondió con el error ' + respuesta.status + '.');
                return;
            }

            const esHtml = (respuesta.headers.get('content-type') || '').includes('text/html');
            if (!esHtml) {
                if (esPost) {
                    await descargar(respuesta);
                    exito = true;
                } else {
                    location.assign(url.href);
                }
                return;
            }

            const doc = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
            if (control.signal.aborted) return;

            const estado = leerEstado(doc);
            const hayErrores = estado.error || Object.keys(estado.errores || {}).length > 0;
            if (esPost && hayErrores && opciones.form?.isConnected && opciones.form.closest('.modal')) {
                mostrarErrores(opciones.form, estado);
                return;
            }

            const final = new URL(respuesta.url);
            if (!respuesta.redirected) final.hash = url.hash;
            if (mostrar(doc, final, opciones.historial !== false)) {
                exito = true;
            } else {
                location.assign(final.href);
            }
        } catch (e) {
            if (e.name === 'AbortError') return;
            console.error('[SGC]', e);
            // Un envío no se repite: el servidor pudo haberlo procesado.
            avisar('Sin conexión', esPost
                ? 'No se pudo confirmar el resultado. Revisa el listado antes de intentarlo de nuevo.'
                : 'No se pudo cargar la pantalla. Revisa tu conexión e inténtalo de nuevo.');
        } finally {
            if (esPost) enviando = false;
            if (cargaActual === control) {
                cargaActual = null;
                ocupado(false);
                emitir('sgc:carga-fin', { exito: exito });
            }
        }
    }

    /** Devuelve false cuando el formulario debe enviarse de la forma normal. */
    function enviarFormulario(form, boton) {
        const accion = new URL(boton?.getAttribute('formaction') || form.getAttribute('action') || location.href, location.href);
        const metodo = (boton?.getAttribute('formmethod') || form.getAttribute('method') || 'GET').toUpperCase();
        // Las exportaciones por POST sí pasan por aquí: se descargan sin salir de la pantalla.
        const permitido = esRutaFluida(accion)
            || (metodo === 'POST' && accion.origin === location.origin && accion.pathname.startsWith('/sgc/'));

        if (form.dataset.noFluid !== undefined || (form.target && form.target !== '_self') || !permitido) return false;
        if (enviando) return true;

        const datos = boton ? new FormData(form, boton) : new FormData(form);

        if (metodo === 'GET') {
            accion.search = new URLSearchParams(
                [...datos].filter(function (par) { return typeof par[1] === 'string' && par[1] !== ''; })
            ).toString();
            cargar(accion.href, {});
            return true;
        }

        limpiarErrores(form);
        const botones = [...form.querySelectorAll('button[type="submit"], button:not([type])')]
            .filter(function (b) { return !b.disabled; });
        botones.forEach(function (b) { b.disabled = true; });
        form.setAttribute('aria-busy', 'true');

        cargar(accion.href, { method: 'POST', body: datos, form: form }).finally(function () {
            botones.forEach(function (b) { b.disabled = false; });
            form.removeAttribute('aria-busy');
        });

        return true;
    }

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        const enlace = e.target.closest('a[href]');
        if (!enlace || enlace.hasAttribute('download') || enlace.dataset.noFluid !== undefined
            || enlace.dataset.bsToggle || (enlace.target && enlace.target !== '_self')) return;

        const url = new URL(enlace.href, location.href);
        const soloAncla = url.hash && url.pathname === location.pathname && url.search === location.search;
        if (!esRutaFluida(url) || soloAncla || enlace.getAttribute('href').startsWith('#')) return;

        e.preventDefault();
        const itemMenu = enlace.closest('.main-sidebar .nav-link');
        if (itemMenu) {
            document.querySelectorAll('.main-sidebar .nav-link.active').forEach(function (l) { l.classList.remove('active'); });
            itemMenu.classList.add('active');
        }
        cargar(url.href, {});
    });

    document.addEventListener('submit', function (e) {
        if (!e.defaultPrevented && enviarFormulario(e.target, e.submitter)) e.preventDefault();
    });

    // form.submit() no emite el evento submit; lo usan los filtros y las confirmaciones.
    HTMLFormElement.prototype.submit = function () {
        if (!enviarFormulario(this, null)) envioNativo.call(this);
    };

    window.addEventListener('popstate', function () {
        // Los cambios de pestaña (#areas, #tipos) también emiten popstate.
        if (location.pathname + location.search !== rutaActual) {
            cargar(location.href, { historial: false });
        }
    });

    window.SGC = { visitar: function (url) {
        const destino = new URL(url, location.href);
        if (esRutaFluida(destino)) {
            cargar(destino.href, {});
        } else {
            location.assign(destino.href);
        }
    } };
})();
