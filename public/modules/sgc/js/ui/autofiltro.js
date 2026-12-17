/**
 * SGC · Filtros automáticos.
 * Los formularios de filtro (method="GET" dentro del contenido) se consultan solos:
 *  - select, fecha, checkbox y radio: al cambiar.
 *  - texto / búsqueda / número: 450 ms después de dejar de escribir (o al pulsar Enter).
 * El botón "Filtrar" se oculta (sigue funcionando sin JavaScript) y el cursor vuelve
 * al campo donde se escribía cuando llega la respuesta.
 *
 * data-no-autofiltro en un <form> o en un campo lo excluye.
 */
(function () {
    'use strict';

    const ESPERA = 450;
    const EXCLUIR_ACCION = /\/(download|export|excel|pdf)(\/|$)/;
    let temporizador = null;
    let foco = null; // { form, nombre, inicio, fin }

    document.documentElement.classList.add('sgc-autofiltro');

    function esFiltro(form) {
        if (!form || form.tagName !== 'FORM') return false;
        if ((form.getAttribute('method') || 'GET').toUpperCase() !== 'GET') return false;
        if (form.dataset.noAutofiltro !== undefined || (form.target && form.target !== '_self')) return false;
        if (!form.closest('.content-wrapper')) return false;
        const accion = new URL(form.getAttribute('action') || location.href, location.href);
        return accion.origin === location.origin && !EXCLUIR_ACCION.test(accion.pathname);
    }

    function campoValido(campo) {
        return campo && campo.form && esFiltro(campo.form)
            && campo.dataset.noAutofiltro === undefined
            && !campo.hasAttribute('onchange'); // ya se envía solo
    }

    function esTexto(campo) {
        return campo.tagName === 'INPUT' && /^(text|search|number|email|tel)$/i.test(campo.type || 'text');
    }

    function enviar(form, campo) {
        clearTimeout(temporizador);
        if (campo && esTexto(campo)) {
            foco = { nombre: campo.name, inicio: campo.selectionStart, fin: campo.selectionEnd };
        } else {
            foco = null;
        }
        // Al cambiar un filtro se vuelve a la primera página.
        const pagina = form.querySelector('input[name="page"]');
        if (pagina) pagina.value = '1';
        if (typeof form.requestSubmit === 'function') form.requestSubmit();
        else form.submit();
    }

    document.addEventListener('change', function (e) {
        const campo = e.target;
        if (!campoValido(campo) || esTexto(campo)) return;
        enviar(campo.form, campo);
    });

    document.addEventListener('input', function (e) {
        const campo = e.target;
        if (!campoValido(campo) || !esTexto(campo)) return;
        clearTimeout(temporizador);
        const valor = campo.value;
        temporizador = setTimeout(function () {
            if (campo.isConnected && campo.value === valor) enviar(campo.form, campo);
        }, ESPERA);
    });

    // Enter envía al instante (sin esperar el retardo).
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        const campo = e.target;
        if (!campoValido(campo) || !esTexto(campo)) return;
        e.preventDefault();
        enviar(campo.form, campo);
    });

    // Devuelve el cursor al campo de búsqueda tras recargar los resultados.
    document.addEventListener('sgc:carga-fin', function (e) {
        if (!foco || e.detail.esPost) return;
        const datos = foco;
        foco = null;
        if (!datos.nombre) return;
        const campo = document.querySelector('.content-wrapper form [name="' + CSS.escape(datos.nombre) + '"]');
        if (!campo) return;
        campo.focus({ preventScroll: true });
        try { campo.setSelectionRange(datos.inicio, datos.fin); } catch (err) { /* number no admite selección */ }
    });
})();
