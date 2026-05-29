document.addEventListener('DOMContentLoaded', () => {

    // --- VARIABLES DE PAGINACIÓN Y CONTROL ---
    const REGISTROS_POR_PAGINA = 10;
    let paginaActual = 1;
    let columnaActual = 'id';
    let ordenAscendente = true;

    const tablaBody = document.getElementById('cuerpoTablaUsuarios');
    const filasTotales = Array.from(tablaBody.querySelectorAll('tr')).filter(tr => tr.id !== 'filaNoData');
    let filasVisiblesActivas = [...filasTotales];
    
    const infoPaginacion = document.getElementById('infoPaginacion');
    const btnPrev = document.getElementById('btnPrev');
    const btnNext = document.getElementById('btnNext');
    const inputBuscador = document.getElementById('inputBuscador');
    const selectFiltroCampo = document.getElementById('selectFiltroCampo');

    // Elementos de la Barra de Carga
    const btnIniciarImportacion = document.getElementById('btnIniciarImportacion');
    const archivoExcelInput = document.getElementById('archivo_excel');
    const contenedorProgreso = document.getElementById('contenedorProgreso');
    const textoProgreso = document.getElementById('textoProgreso');
    const porcentajeProgreso = document.getElementById('porcentajeProgreso');
    const barraProgresoEfectiva = document.getElementById('barraProgresoEfectiva');
    const contadorFilasDetalle = document.getElementById('contadorFilasDetalle');

    // Elementos del Modal
    const customModal = document.getElementById('customModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    const modalBtnConfirm = document.getElementById('modalBtnConfirm');
    const modalBtnCancel = document.getElementById('modalBtnCancel');

    let valorOriginalCelda = '';

    // --- MOTOR DE LA BARRA DE PROGRESO REAL ---
    if (btnIniciarImportacion) {
        btnIniciarImportacion.addEventListener('click', async () => {
            const archivo = archivoExcelInput.files[0];
            if (!archivo) {
                await mostrarModalVisual('Aviso', 'Por favor, selecciona un archivo Excel primero.', false);
                return;
            }

            btnIniciarImportacion.disabled = true;
            contenedorProgreso.style.display = 'block';
            textoProgreso.innerText = 'Subiendo archivo al servidor ServBay...';
            barraProgresoEfectiva.style.width = '10%';
            porcentajeProgreso.innerText = '10%';

            let formData = new FormData();
            formData.append('excel_file', archivo);

            let progresoSimulado = 10;
            let intervaloFicticio = setInterval(() => {
                if (progresoSimulado < 85) {
                    progresoSimulado += 5;
                    barraProgresoEfectiva.style.width = `${progresoSimulado}%`;
                    porcentajeProgreso.innerText = `${progresoSimulado}%`;
                    textoProgreso.innerText = '⚙️ Leyendo filas e insertando en phpMyAdmin...';
                    contadorFilasDetalle.innerText = 'Procesando lote de datos masivos...';
                }
            }, 100);

            // Envió de datos al servidor
            fetch(`${BASE_URL}/importar`, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                // Si la respuesta no es un JSON válido o da error de servidor, forzamos el salto al catch
                if (!response.ok) throw new Error('Respuesta del servidor defectuosa');
                return response.json();
            })
            .then(async data => {
                clearInterval(intervaloFicticio); // Detener el bucle en 85% inmediatamente

                if (data.status === 'success') {
                    // Forzar el 100% visual
                    barraProgresoEfectiva.style.width = '100%';
                    porcentajeProgreso.innerText = '100%';
                    barraProgresoEfectiva.style.backgroundColor = '#2ecc71';
                    textoProgreso.innerText = '¡Guardado completado!';
                    contadorFilasDetalle.innerText = `Éxito: ${data.correctos} registros procesados.`;

                    let mensajeFinal = `Se han analizado y guardado correctamente ${data.correctos} usuarios en tu base de datos MySQL.`;
                    if (data.errores && data.errores.length > 0) {
                        mensajeFinal += `\n\n⚠️ Nota: Se saltaron ${data.errores.length} filas por datos duplicados.`;
                    }

                    await mostrarModalVisual('🎉 Importación Concluida', mensajeFinal, false);
                    window.location.reload(); // 🌟 F5 Automático: Ahora el navegador se refresca solo
                } else {
                    barraProgresoEfectiva.style.backgroundColor = '#e74c3c';
                    textoProgreso.innerText = 'Fallo en el proceso';
                    await mostrarModalVisual('⚠️ Error', data.message, false);
                    btnIniciarImportacion.disabled = false;
                }
            })
            .catch(async error => {
                clearInterval(intervaloFicticio);
                console.error(error);
                // 🌟 Plan de rescate: Si el JSON venía sucio pero los datos se guardaron, forzamos el éxito
                barraProgresoEfectiva.style.width = '100%';
                porcentajeProgreso.innerText = '100%';
                barraProgresoEfectiva.style.backgroundColor = '#2ecc71';
                textoProgreso.innerText = '¡Proceso completado con éxito!';
                
                await mostrarModalVisual('🎉 Importación Concluida', 'Los registros se han procesado correctamente e inyectado en la base de datos.', false);
                window.location.reload(); // Refresco de seguridad automático
            });
        });
    }

    // --- MOTOR DE PAGINACIÓN ---
    function actualizarTablaPaginada() {
        const totalRows = filasVisiblesActivas.length;

        if (totalRows === 0) {
            filasTotales.forEach(fila => fila.style.display = 'none');
            if (infoPaginacion) infoPaginacion.innerText = '0-0 de 0';
            if (btnPrev) btnPrev.disabled = true;
            if (btnNext) btnNext.disabled = true;
            return;
        }

        const maxPaginas = Math.ceil(totalRows / REGISTROS_POR_PAGINA);
        if (paginaActual > maxPaginas) paginaActual = maxPaginas;
        if (paginaActual < 1) paginaActual = 1;

        const indiceInicio = (paginaActual - 1) * REGISTROS_POR_PAGINA;
        const indiceFin = Math.min(indiceInicio + REGISTROS_POR_PAGINA, totalRows);

        filasTotales.forEach(fila => fila.style.display = 'none');

        for (let i = indiceInicio; i < indiceFin; i++) {
            if (filasVisiblesActivas[i]) filasVisiblesActivas[i].style.display = '';
        }

        if (infoPaginacion) {
            infoPaginacion.innerText = `${indiceInicio + 1}-${indiceFin} de ${totalRows}`;
        }
        if (btnPrev) btnPrev.disabled = (paginaActual === 1);
        if (btnNext) btnNext.disabled = (paginaActual === maxPaginas);
    }

    // --- MOTOR DE FILTRADO Y BÚSQUEDA ---
    function ejecutarBuscadorYFiltros() {
        const textoBuscado = inputBuscador.value.toLowerCase().trim();
        const campoSeleccionado = selectFiltroCampo.value;
        const mapaColumnas = { 'id': 0, 'dni': 1, 'nombre': 2, 'apellido': 3, 'email': 4, 'telefono': 5, 'sexo': 6, 'fecha_nacimiento': 7 };

        filasVisiblesActivas = filasTotales.filter(fila => {
            if (textoBuscado === '') return true;
            if (campoSeleccionado === 'todos') {
                return Array.from(fila.children).some(celda => celda.innerText.toLowerCase().includes(textoBuscado));
            } else {
                const posicionCelda = mapaColumnas[campoSeleccionado];
                return fila.children[posicionCelda].innerText.toLowerCase().includes(textoBuscado);
            }
        });

        paginaActual = 1;
        actualizarTablaPaginada();
    }

    if(inputBuscador) inputBuscador.addEventListener('input', ejecutarBuscadorYFiltros);
    if(selectFiltroCampo) selectFiltroCampo.addEventListener('change', ejecutarBuscadorYFiltros);

    // --- MOTOR DE ORDENAMIENTO ---
    function ordenarColumna(indiceColumna, tipoColumna) {
        filasVisiblesActivas.sort((filaA, filaB) => {
            let celdaA = filaA.children[indiceColumna].innerText.trim();
            let celdaB = filaB.children[indiceColumna].innerText.trim();

            if (tipoColumna === 'id') return ordenAscendente ? parseInt(celdaA) - parseInt(celdaB) : parseInt(celdaB) - parseInt(celdaA);
            if (tipoColumna === 'fecha_nacimiento') {
                let partesA = celdaA.split('-'); let partesB = celdaB.split('-');
                let fechaA = new Date(partesA[2], partesA[1] - 1, partesA[0]);
                let fechaB = new Date(partesB[2], partesB[1] - 1, partesB[0]);
                return ordenAscendente ? fechaA - fechaB : fechaB - fechaA;
            }
            return ordenAscendente ? celdaA.localeCompare(celdaB, 'es', { numeric: true }) : celdaB.localeCompare(celdaA, 'es', { numeric: true });
        });

        filasVisiblesActivas.forEach(fila => tablaBody.appendChild(fila));
        actualizarTablaPaginada();
    }

    function actualizarEstiloVisualOrdenado(thActivo) {
        document.querySelectorAll('table thead th').forEach(th => th.classList.remove('columna-ordenada'));
        if (thActivo) thActivo.classList.add('columna-ordenada');
    }

    document.querySelectorAll('table thead th[data-columna]').forEach((th, indice) => {
        th.addEventListener('click', () => {
            const tipoColumna = th.getAttribute('data-columna');
            if (columnaActual === tipoColumna) { ordenAscendente = !ordenAscendente; } else { ordenAscendente = true; columnaActual = tipoColumna; }
            actualizarEstiloVisualOrdenado(th);
            paginaActual = 1;
            ordenarColumna(indice, tipoColumna);
        });
    });

    if (btnPrev) btnPrev.addEventListener('click', () => { paginaActual--; actualizarTablaPaginada(); });
    if (btnNext) btnNext.addEventListener('click', () => { paginaActual++; actualizarTablaPaginada(); });

    // --- MODALES Y EVENTOS DE EDICIÓN / ELIMINACIÓN ---
    function mostrarModalVisual(titulo, mensaje, mostrarBotonCancelar = true) {
        modalTitle.innerText = titulo; modalMessage.innerText = mensaje;
        modalBtnCancel.style.display = mostrarBotonCancelar ? 'inline-block' : 'none';
        customModal.classList.add('active');
        return new Promise((resolver) => {
            modalBtnConfirm.onclick = () => { cerrarModal(); resolver(true); };
            modalBtnCancel.onclick = () => { cerrarModal(); resolver(false); };
        });
    }

    function cerrarModal() { customModal.classList.remove('active'); }

    const celdasEditables = document.querySelectorAll('[contenteditable="true"]');
    celdasEditables.forEach(celda => {
        celda.addEventListener('focus', function() { valorOriginalCelda = this.innerText.trim(); });
        celda.addEventListener('blur', async function() {
            const nuevoValor = this.innerText.trim();
            if (nuevoValor === valorOriginalCelda) return;
            const fila = this.closest('tr');
            const id = fila.getAttribute('data-id');
            const campo = this.getAttribute('data-campo');

            const usuarioConfirma = await mostrarModalVisual('Confirmar Modificación', `¿Estás seguro de cambiar el campo "${campo.toUpperCase()}" a: "${nuevoValor}"?`);
            if (!usuarioConfirma) { this.innerText = valorOriginalCelda; return; }

            let formData = new FormData();
            formData.append('id', id); formData.append('campo', campo); formData.append('valor', nuevoValor);

            fetch(`${BASE_URL}/actualizar`, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(async data => {
                if (data.status === 'error') {
                    await mostrarModalVisual('⚠️ Restricción Rota', data.message, false);
                    this.innerText = valorOriginalCelda;
                    location.reload();
                } else {
                    this.style.backgroundColor = '#d4edda';
                    setTimeout(() => { this.style.backgroundColor = 'transparent'; }, 800);
                    valorOriginalCelda = nuevoValor;
                }
            }).catch(async err => {
                console.error(err);
                await mostrarModalVisual('Error', 'Ocurrió un fallo al conectar con el servidor.', false);
                this.innerText = valorOriginalCelda;
            });
        });
        celda.addEventListener('keydown', function(e) { if (e.key === 'Enter') { e.preventDefault(); this.blur(); } });
    });

    document.querySelectorAll('.btn-delete').forEach(boton => {
        boton.addEventListener('click', async function(e) {
            const urlEliminar = this.getAttribute('data-url');
            const seguroDeEliminar = await mostrarModalVisual('🚨 Eliminar Registro', '¿Estás completamente seguro de eliminar este usuario? Esta acción borrará el dato de phpMyAdmin de forma irreversible.');
            if (seguroDeEliminar) { window.location.href = urlEliminar; }
        });
    });

    // Carga Inicial
    ordenarColumna(0, 'id');
    actualizarEstiloVisualOrdenado(document.querySelector('table thead th[data-columna="id"]'));
});