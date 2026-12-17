{{-- Funciones compartidas por el portal público y las vistas internas del SGC. --}}
<script>
    /** Escapa textos (también dentro de listas y objetos) antes de usarlos en plantillas HTML. */
    function sgcEscapar(valor) {
        if (typeof valor === 'string') {
            const entidades = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
            return valor.replace(/[&<>"']/g, caracter => entidades[caracter]);
        }
        if (Array.isArray(valor)) return valor.map(sgcEscapar);
        if (valor && typeof valor === 'object') {
            return Object.fromEntries(Object.entries(valor).map(([clave, v]) => [sgcEscapar(clave), sgcEscapar(v)]));
        }
        return valor;
    }

    /**
     * Carga el detalle de un documento generado por Blade.
     * Devuelve el elemento insertado o null si ya se pidió otro documento.
     */
    async function sgcCargarDetalle(url, contenedor, pestana) {
        const solicitud = String(Number(contenedor.dataset.solicitud || 0) + 1);
        contenedor.dataset.solicitud = solicitud;

        let html;
        try {
            const respuesta = await fetch(url, { headers: { 'Accept': 'text/html' } });
            // Una redirección significa que la sesión expiró o que no hay permiso.
            if (!respuesta.ok || respuesta.redirected) throw new Error('No se pudo cargar el documento.');
            html = await respuesta.text();
        } catch (error) {
            if (contenedor.dataset.solicitud !== solicitud) return null;
            throw error;
        }
        if (contenedor.dataset.solicitud !== solicitud) return null;

        contenedor.innerHTML = html;

        // Los paneles llegan inactivos: se reinician los botones para activar la pestaña pedida.
        pestana.closest('[role="tablist"]').querySelectorAll('[data-bs-toggle="tab"]').forEach(boton => {
            boton.classList.remove('active');
            boton.setAttribute('aria-selected', 'false');
        });
        new bootstrap.Tab(pestana).show();

        return contenedor.firstElementChild;
    }

    /** Filtra las versiones que Blade ya dejó en el historial. */
    function sgcFiltrarHistorial(selector) {
        const historial = selector.closest('[data-historial]');
        const versiones = Array.from(historial.querySelectorAll('[data-categorias]'));
        const visibles = versiones.filter(version => {
            const visible = selector.value === 'all' || version.dataset.categorias.split(' ').includes(selector.value);
            version.classList.toggle('d-none', !visible);
            version.classList.remove('timeline-v-item-last');
            return visible;
        });

        visibles.at(-1)?.classList.add('timeline-v-item-last');
        historial.querySelector('[data-historial-vacio]').classList.toggle('d-none', visibles.length > 0);
    }
</script>
