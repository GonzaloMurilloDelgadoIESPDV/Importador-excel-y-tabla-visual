<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Importador Excel y Tabla Interactiva</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/Excel.css') ?>">
</head>
<body>

    <div class="container">
        <h2>Exportador Excel a base de datos</h2>

        <?php if (session()->getFlashdata('mensaje_exito')) : ?>
            <div class="success-box"><?= session()->getFlashdata('mensaje_exito') ?></div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error_list')) : ?>
            <div class="error-box">
                <strong>Errores críticos en las filas del Excel:</strong>
                <ul>
                    <?php foreach (session()->getFlashdata('error_list') as $err) : ?>
                        <li><?= esc($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php elseif (session()->getFlashdata('mensaje_error')) : ?>
            <div class="error-box"><?= session()->getFlashdata('mensaje_error') ?></div>
        <?php endif; ?>

        <div class="card">
            <form id="formImportador" onsubmit="return false;" enctype="multipart/form-data">
                <label for="archivo_excel">Selecciona tu archivo: </label>
                <input type="file" name="excel_file" id="archivo_excel" accept=".xlsx, .xls" required>
                <button type="button" id="btnIniciarImportacion" class="btn-import">Importar</button>
            </form>

            <div id="contenedorProgreso" style="display: none; margin-top: 20px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 14px; font-weight: bold; color: #2c3e50;">
                    <span id="textoProgreso">Preparando archivos...</span>
                    <span id="porcentajeProgreso">0%</span>
                </div>
                <div style="width: 100%; background-color: #eaedf1; height: 12px; border-radius: 6px; overflow: hidden; box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);">
                    <div id="barraProgresoEfectiva" style="width: 0%; height: 100%; background-color: #2ecc71; transition: width 0.1s linear;"></div>
                </div>
                <p id="contadorFilasDetalle" style="margin: 5px 0 0 0; font-size: 12px; color: #7f8c8d;">Procesadas: 0 / 0 filas</p>
            </div>
        </div>

        <br><hr><br>

        <div class="tools-grid">
            <input type="text" id="inputBuscador" class="search-input" placeholder="🔍 Escribe para buscar en tiempo real...">
            <select id="selectFiltroCampo" class="filter-select">
                <option value="todos">🔎 Buscar en: Todos los campos</option>
                <option value="id">ID de Registro</option>
                <option value="dni">Tarjeta DNI</option>
                <option value="nombre">Nombre</option>
                <option value="apellido">Apellido</option>
                <option value="email">Email</option>
                <option value="telefono">Teléfono</option>
                <option value="sexo">Sexo (M/F/O)</option>
            </select>
        </div>

        <h3>Usuarios en el Sistema</h3>
        <p class="instructor">💡 <strong>Consejo visual:</strong> Haz clic en los títulos azules para ordenar la lista alfabética o numéricamente.</p>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr style="cursor: pointer;">
                        <th data-columna="id" title="Haz clic para ordenar por número">ID <br><small style="font-size: 10px; color: #bdc3c7;">(1-9)</small></th>
                        <th data-columna="dni" title="Haz clic para ordenar por documento">DNI <br><small style="font-size: 10px; color: #bdc3c7;">(A-Z)</small></th>
                        <th data-columna="nombre" title="Haz clic para ordenar por nombre">Nombre <br><small style="font-size: 10px; color: #bdc3c7;">(A-Z)</small></th>
                        <th data-columna="apellido" title="Haz clic para ordenar por apellido">Apellido <br><small style="font-size: 10px; color: #bdc3c7;">(A-Z)</small></th>
                        <th data-columna="email" title="Haz clic para ordenar por correo">Email <br><small style="font-size: 10px; color: #bdc3c7;">(A-Z)</small></th>
                        <th data-columna="telefono" title="Haz clic para ordenar por teléfono">Teléfono <br><small style="font-size: 10px; color: #bdc3c7;">(1-9)</small></th>
                        <th data-columna="sexo" title="Haz clic para ordenar por género">Sexo <br><small style="font-size: 10px; color: #bdc3c7;">(A-Z)</small></th>
                        <th data-columna="fecha_nacimiento" title="Haz clic para ordenar por fecha">F. Nacimiento <br><small style="font-size: 10px; color: #bdc3c7;">(📅)</small></th>
                        <th style="cursor: default;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="cuerpoTablaUsuarios">
                    <?php if(!empty($usuarios)): foreach($usuarios as $user): ?>
                        <tr data-id="<?= $user['id'] ?>">
                            <td><?= $user['id'] ?></td>
                            <td contenteditable="true" data-campo="dni"><?= esc($user['dni']) ?></td>
                            <td contenteditable="true" data-campo="nombre"><?= esc($user['nombre']) ?></td>
                            <td contenteditable="true" data-campo="apellido"><?= esc($user['apellido']) ?></td>
                            <td contenteditable="true" data-campo="email"><?= esc($user['email']) ?></td>
                            <td contenteditable="true" data-campo="telefono"><?= esc($user['telefono']) ?></td>
                            <td contenteditable="true" data-campo="sexo"><?= esc($user['sexo']) ?></td>
                            <td contenteditable="true" data-campo="fecha_nacimiento"><?= date('d-m-Y', strtotime($user['fecha_nacimiento'])) ?></td>
                            <td>
                                <span class="btn-delete" data-url="<?= site_url('eliminar/'.$user['id']) ?>" style="color:red; cursor:pointer; text-decoration:underline; font-weight:bold;">Eliminar</span>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr id="filaNoData"><td colspan="9" class="no-data">No hay registros cargados en el sistema.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination-container">
            <span id="infoPaginacion">0-0 de 0</span>
            <button id="btnPrev" class="pagination-btn" disabled>◀</button>
            <button id="btnNext" class="pagination-btn" disabled>▶</button>
        </div>
    </div>

    <div id="customModal" class="modal-overlay">
        <div class="modal-box">
            <h4 id="modalTitle">Confirmar Acción</h4>
            <p id="modalMessage">¿Estás seguro de realizar este cambio?</p>
            <div class="modal-buttons">
                <button id="modalBtnCancel" class="btn-modal btn-cancel">Cancelar</button>
                <button id="modalBtnConfirm" class="btn-modal btn-confirm">Confirmar</button>
            </div>
        </div>
    </div>

    <script>
        const BASE_URL = '<?= base_url() ?>';
    </script>
    <script src="<?= base_url('assets/js/excel.js') ?>"></script>
</body>
</html>