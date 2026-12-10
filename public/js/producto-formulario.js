(function () {
    'use strict';

    const formulario = document.getElementById('formProducto');
    const boton = document.getElementById('btnProducto');
    const estado = document.getElementById('producto-aviso');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const archivo = formulario.elements.archivo_foto;
    const enlace = formulario.elements.foto_url;
    const vista = document.getElementById('foto-vista-previa');
    const sinVista = document.getElementById('foto-sin-vista');
    const estadoFoto = document.getElementById('foto-estado');
    const cancelar = document.getElementById('foto-cancelar-cambio');
    const fotoGuardada = archivo.closest('[data-foto-guardada]').dataset.fotoGuardada;
    const formatos = ['image/jpeg', 'image/png', 'image/webp'];
    let vistaLocal;
    let archivoSubido;
    let urlSubida;
    let esperaEnlace;

    async function solicitar(url, metodo, datos) {
        const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
        let body = datos;
        if (!(datos instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(datos);
        }
        const resultado = await fetch(url, { method: metodo, headers, body });
        const contenido = await resultado.json().catch(() => ({}));
        if (!resultado.ok) {
            if (resultado.status === 413) throw new Error('La foto supera el tamaño que acepta el servidor.');
            throw new Error(Object.values(contenido.errors || {})[0]?.[0] || contenido.message || 'No se pudo guardar el producto.');
        }
        return contenido;
    }

    function lista(valor, separador) {
        return (valor || '').split(separador).map(texto => texto.trim()).filter(Boolean);
    }

    function avisarFoto(texto, error = false) {
        estadoFoto.textContent = texto;
        estadoFoto.classList.toggle('is-error', error);
    }

    function mostrarFoto(url, texto) {
        vista.hidden = !url;
        sinVista.hidden = Boolean(url);
        sinVista.textContent = 'Sin foto';
        if (url) vista.src = url;
        else vista.removeAttribute('src');
        avisarFoto(texto);
    }

    function limpiarSeleccion() {
        window.clearTimeout(esperaEnlace);
        if (vistaLocal) URL.revokeObjectURL(vistaLocal);
        vistaLocal = null;
        archivo.setCustomValidity('');
        archivoSubido = null;
        urlSubida = null;
    }

    function mostrarEnlace() {
        const valor = enlace.value.trim();
        const guardada = Boolean(valor) && valor === fotoGuardada;
        const url = /^https?:\/\//i.test(valor) && enlace.validity.valid ? valor : '';
        mostrarFoto(url, guardada ? 'Foto guardada.' : url ? 'Vista previa del enlace. Guarda el producto para aplicarlo.' : 'La foto es opcional.');
        cancelar.hidden = valor === fotoGuardada;
    }

    function fallarVista() {
        vista.hidden = true;
        sinVista.hidden = false;
        sinVista.textContent = 'Vista previa no disponible';
        avisarFoto('No se pudo abrir la imagen. Puedes seleccionar otro archivo o cambiar el enlace.', true);
    }

    vista.addEventListener('error', fallarVista);
    if (vista.getAttribute('src') && vista.complete && !vista.naturalWidth) fallarVista();

    archivo.addEventListener('change', () => {
        limpiarSeleccion();
        const foto = archivo.files[0];
        if (!foto) {
            mostrarEnlace();
            return;
        }
        cancelar.hidden = false;
        if (foto.size > 4 * 1024 * 1024 || (foto.type && !formatos.includes(foto.type))) {
            const mensaje = 'Selecciona un archivo JPG, PNG o WebP de hasta 4 MB.';
            mostrarEnlace();
            cancelar.hidden = false;
            archivo.setCustomValidity(mensaje);
            avisarFoto(mensaje, true);
            return;
        }
        vistaLocal = URL.createObjectURL(foto);
        mostrarFoto(vistaLocal, foto.name + ' seleccionado. Guarda el producto para aplicar la foto.');
    });

    enlace.addEventListener('input', () => {
        limpiarSeleccion();
        archivo.value = '';
        esperaEnlace = window.setTimeout(mostrarEnlace, 350);
    });

    cancelar.addEventListener('click', () => {
        limpiarSeleccion();
        archivo.value = '';
        enlace.value = fotoGuardada;
        mostrarEnlace();
        archivo.focus();
    });

    formulario.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (boton.disabled) return;

        const cuerpo = Object.fromEntries(new FormData(formulario));
        const foto = archivo.files[0];
        boton.disabled = true;
        archivo.disabled = true;
        enlace.disabled = true;
        cancelar.disabled = true;
        estado.textContent = 'Guardando producto…';
        try {
            if (foto) {
                avisarFoto('Subiendo foto…');
                if (archivoSubido !== foto) {
                    const datos = new FormData();
                    datos.append('foto', foto);
                    const subida = await solicitar('/api/fotos', 'POST', datos);
                    if (!subida.foto_url) throw new Error('El servidor no devolvió el enlace de la foto.');
                    urlSubida = new URL(subida.foto_url, window.location.href).href;
                    archivoSubido = foto;
                }
                const imagenSubida = new Image();
                imagenSubida.referrerPolicy = 'no-referrer';
                imagenSubida.src = urlSubida;
                await imagenSubida.decode().catch(() => {
                    throw new Error('El archivo se recibió, pero no se puede abrir. Reintenta guardar la foto.');
                });
                cuerpo.foto_url = urlSubida;
                avisarFoto('Foto subida. Guardando los cambios del producto…');
            }

            delete cuerpo.archivo_foto;
            cuerpo.zonas_entrega = lista(cuerpo.zonas_entrega, ',');
            cuerpo.documentacion = lista(cuerpo.documentacion, /\r?\n/);
            cuerpo.requiere_refrigeracion = cuerpo.requiere_refrigeracion === '1';

            const { producto } = await solicitar(formulario.dataset.api, formulario.dataset.metodo, cuerpo);
            if (!producto?.id) throw new Error('No se recibió la confirmación del producto guardado.');
            estado.textContent = 'Producto guardado.';
            window.location.assign(formulario.dataset.destino.replace(/\/$/, '') + '/' + encodeURIComponent(producto.id));
        } catch (error) {
            estado.textContent = error.message;
            if (foto) avisarFoto('La foto aún no quedó guardada en el producto. Corrige el error y reintenta.', true);
            boton.disabled = false;
            archivo.disabled = false;
            enlace.disabled = false;
            cancelar.disabled = false;
        }
    });
})();
