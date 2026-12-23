<style>
    /* DataTables ajustado al tema Materialize del sistema */
    #impWrap .dt-container {
        font-size: 14px;
    }

    #impWrap .dt-container select.dt-input {
        display: inline-block;
        width: auto;
        height: 34px;
        margin: 0 6px;
        padding: 0 6px;
        border: 1px solid #cfd8dc;
        border-radius: 4px;
        background: #fff;
    }

    #impWrap table.dataTable {
        width: 100% !important;
        border-collapse: collapse;
    }

    #impWrap table.dataTable>thead>tr>th,
    #impWrap table.dataTable>tbody>tr>td {
        padding: 7px 10px;
    }

    #impWrap table.dataTable>thead>tr>th {
        padding-right: 26px;
    }

    #impWrap table.dataTable>thead>tr>th.dt-orderable-none {
        padding-right: 10px;
    }

    #impWrap table.dataTable>tbody>tr.fila-error>td {
        background: #fff5f5;
    }

    #impWrap table.dataTable>tbody>tr.fila-omitida>td {
        background: #fffaf0;
    }

    #impWrap table.dataTable>tbody>tr.fila-importada>td {
        background: #f3faf3;
    }

    /* Materialize le da estilos globales a <nav>: se anulan en la paginación */
    #impWrap .dt-paging nav {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        width: auto;
        height: auto;
        line-height: normal;
        background: transparent;
        box-shadow: none;
        color: inherit;
    }

    #impWrap .dt-paging .dt-paging-button {
        margin: 0 2px;
        padding: 4px 10px;
        min-width: 32px;
        height: 32px;
        line-height: 1;
        border: 1px solid transparent;
        border-radius: 4px;
        background: transparent;
        color: #455a64;
        cursor: pointer;
    }

    #impWrap .dt-paging .dt-paging-button:hover:not(.disabled):not(.current) {
        background: #e3f2fd;
        color: #1976d2;
    }

    #impWrap .dt-paging .dt-paging-button.disabled {
        opacity: .4;
        cursor: default;
    }

    #impWrap .dt-paging .dt-paging-button.current {
        background: #1976d2;
        color: #fff !important;
        border-color: #1976d2;
    }

    #impWrap .imp-paso {
        font-weight: 600;
        color: #1976d2;
        margin: 0 0 6px;
    }

    #impWrap .imp-filtro select {
        display: block;
        width: 100%;
        height: 38px;
        padding: 0 8px;
        border: 1px solid #cfd8dc;
        border-radius: 4px;
        background: #fff;
    }

    #impWrap .imp-msg {
        font-size: 12px;
        color: #607d8b;
    }

    #impWrap .imp-msg.err {
        color: #c62828;
    }

    #impWrap .imp-aviso {
        color: #ef6c00;
    }

    #impWrap .imp-cargando {
        padding: 18px 0;
        text-align: center;
        color: #607d8b;
    }
</style>

<div class="row" id="impWrap">
    <div class="col s12">

        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title">
                    <i class="fa-solid fa-file-excel me-2"></i>Importar productos desde Excel
                </h3>
                <button type="button" class="btn-small waves-effect waves-light" id="btnPlantilla">
                    <i class="bi bi-download"></i> Descargar plantilla
                </button>
            </div>

            <div class="card-content">

                <!-- PASO 1 y 2 -->
                <div class="row mb-0">
                    <div class="col s12 m6">
                        <p class="imp-paso">1. Descargue la plantilla y llénela</p>
                        <p class="form-hint">
                            Un producto por fila. Obligatorios: <strong>Código, Nombre, Categoría, Unidad y Precio de venta</strong>.
                            No cambie los títulos de las columnas. La hoja "Instrucciones" explica cada campo y la hoja "Listas"
                            trae las unidades y categorías que ya existen.
                        </p>
                    </div>
                    <div class="col s12 m6">
                        <p class="imp-paso">2. Seleccione el archivo (.xlsx)</p>
                        <div class="file-field input-field" style="margin-top:0">
                            <div class="btn btn-small waves-effect waves-light">
                                <span><i class="bi bi-folder2-open"></i> Seleccionar</span>
                                <input type="file" id="fileExcel" accept=".xlsx">
                            </div>
                            <div class="file-path-wrapper">
                                <input class="file-path" id="fileNombre" type="text" placeholder="Archivo con la plantilla llena" readonly>
                            </div>
                        </div>
                        <div class="switch" style="margin-bottom:6px">
                            <label>
                                No crear
                                <input type="checkbox" id="chkCrearCat" checked>
                                <span class="lever"></span>
                                Crear categorías nuevas
                            </label>
                        </div>
                        <p class="form-hint mb-0">Los códigos que ya existen o se repiten en el archivo <strong>no se duplican ni se modifican</strong>: se omiten y se le informa.</p>
                    </div>
                </div>

                <div class="alert-box alert-danger hide" id="impError" style="margin-top:14px"></div>
                <div class="imp-cargando hide" id="impCargando">
                    <div class="progress">
                        <div class="indeterminate"></div>
                    </div>
                    <span id="impCargandoTxt">Leyendo el archivo…</span>
                </div>

                <!-- PASO 3: revisión -->
                <div class="hide" id="boxRevision" style="margin-top:18px">
                    <p class="imp-paso">3. Revise el resultado antes de importar</p>

                    <div class="row mb-0">
                        <div class="col s6 m3">
                            <div class="card card-left-primary card-compact">
                                <div class="card-content">
                                    <div class="kv-label">Filas leídas</div>
                                    <div class="fs-4 fw-bold" id="cTotal">0</div>
                                </div>
                            </div>
                        </div>
                        <div class="col s6 m3">
                            <div class="card card-left-success card-compact">
                                <div class="card-content">
                                    <div class="kv-label" id="cOkLabel">Listos para importar</div>
                                    <div class="fs-4 fw-bold" id="cOk">0</div>
                                    <div class="text-sm text-muted" id="cOkSub"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col s6 m3">
                            <div class="card card-left-warning card-compact">
                                <div class="card-content">
                                    <div class="kv-label">Omitidos (código repetido)</div>
                                    <div class="fs-4 fw-bold" id="cOmitidos">0</div>
                                    <div class="text-sm text-muted">Ya existen o se repiten</div>
                                </div>
                            </div>
                        </div>
                        <div class="col s6 m3">
                            <div class="card card-left-danger card-compact">
                                <div class="card-content">
                                    <div class="kv-label">Con errores</div>
                                    <div class="fs-4 fw-bold" id="cErrores">0</div>
                                    <div class="text-sm text-muted">Corrija en el Excel</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row filtros-row" style="margin-top:6px">
                        <div class="col s12 m4 imp-filtro">
                            <label for="fEstado" class="imp-msg">Mostrar</label>
                            <select id="fEstado" class="browser-default">
                                <option value="">Todas las filas</option>
                                <option value="ok">Listos para importar</option>
                                <option value="importado">Importados</option>
                                <option value="existe">Ya existen (omitidos)</option>
                                <option value="duplicado">Repetidos en el archivo</option>
                                <option value="error">Con errores</option>
                            </select>
                        </div>
                        <div class="col s12 m8 right-align" style="padding-top:18px">
                            <button type="button" class="btn-flat btn-outline waves-effect hide" id="btnProblemas">
                                <i class="bi bi-file-earmark-excel"></i> Descargar filas con problemas
                            </button>
                            <button type="button" class="btn-flat btn-outline waves-effect" id="btnOtro">
                                <i class="bi bi-arrow-repeat"></i> Otro archivo
                            </button>
                            <button type="button" class="btn green darken-1 waves-effect waves-light" id="btnImportar" disabled>
                                <i class="bi bi-cloud-upload"></i> Importar <span id="btnImportarN">0</span> productos
                            </button>
                        </div>
                    </div>

                    <!-- progreso de la importación -->
                    <div class="hide" id="boxProgreso" style="margin:10px 0">
                        <div class="progress">
                            <div class="determinate" id="barra" style="width:0%"></div>
                        </div>
                        <span class="imp-msg" id="txtProgreso"></span>
                    </div>
                    <div class="alert-box alert-warning hide" id="impFinal"></div>

                    <div class="table-wrap">
                        <table class="table table-bordered table-hover table-sm" id="dgvImp">
                            <thead class="thead-primary">
                                <tr>
                                    <th>Fila</th>
                                    <th>Código</th>
                                    <th>Nombre</th>
                                    <th>Categoría</th>
                                    <th>Unidad</th>
                                    <th class="text-end">P. compra</th>
                                    <th class="text-end">P. venta</th>
                                    <th class="text-end">P. mayorista</th>
                                    <th class="text-center">ISV</th>
                                    <th class="text-end">Stock</th>
                                    <th>Resultado</th>
                                    <th>Observación</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const API = '../../controllers/ImportarProductoController.php';

        // Librerías (copiadas en el proyecto; si no están, se bajan de internet como respaldo)
        const DT_BASE = '/src/assets/vendor/datatables/';
        const DT_CDN = 'https://cdn.datatables.net/2.1.8/';
        const XL_BASE = 'https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js';
        const XL_CDN = 'https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js';

        const MAX_FILAS = 5000; // por archivo
        const LOTE = 200; // filas por envío al guardar
        const MAX_MB = 15;

        // ---------- utilidades ----------
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const miles = n => Number(n).toLocaleString('en-US');
        const dinero = v => (v === '' || v === null || v === undefined) ? '' :
            (isNaN(Number(v)) ? esc(v) : Number(v).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }));
        const cant = v => (v === '' || v === null || v === undefined) ? '' :
            (isNaN(Number(v)) ? esc(v) : String(parseFloat(Number(v).toFixed(3))));
        const normH = s => String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]/g, '');

        function cargarScript(local, cdn, listo) {
            return new Promise((ok, mal) => {
                if (listo()) return ok();
                $.getScript(local).done(ok).fail(() => $.getScript(cdn).done(ok).fail(() => mal(new Error('No se pudo cargar ' + local))));
            });
        }

        function cargarDataTables() {
            if (!$('link[data-dt]').length) $('<link rel="stylesheet" data-dt="1">').attr('href', DT_BASE + 'dataTables.min.css').appendTo('head');
            return new Promise((ok, mal) => {
                if ($.fn.DataTable) return ok();
                $.getScript(DT_BASE + 'dataTables.min.js').done(ok).fail(function() {
                    $('link[data-dt]').remove();
                    $('<link rel="stylesheet" data-dt="1">').attr('href', DT_CDN + 'css/dataTables.dataTables.min.css').appendTo('head');
                    $.getScript(DT_CDN + 'js/dataTables.min.js').done(ok).fail(() => mal(new Error('No se pudo cargar DataTables')));
                });
            });
        }
        const cargarExcel = () => cargarScript(XL_BASE, XL_CDN, () => window.ExcelJS);

        function mostrarError(msg) {
            $('#impError').text(msg).removeClass('hide');
        }
        const limpiarError = () => $('#impError').addClass('hide').text('');

        async function descargar(wb, nombre) {
            const buf = await wb.xlsx.writeBuffer();
            const blob = new Blob([buf], {
                type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = nombre;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(a.href), 3000);
        }

        // ---------- columnas de la plantilla ----------
        // key = nombre del campo; titulos = encabezados aceptados al leer (sin tildes, sin símbolos)
        const COLUMNAS = [{
                key: 'codigo',
                titulo: 'Código *',
                ancho: 18,
                obl: true,
                alias: ['codigo', 'codigodebarras', 'codigobarras', 'cod']
            },
            {
                key: 'nombre',
                titulo: 'Nombre *',
                ancho: 38,
                obl: true,
                alias: ['nombre', 'producto', 'descripcion', 'articulo']
            },
            {
                key: 'categoria',
                titulo: 'Categoría *',
                ancho: 20,
                obl: true,
                alias: ['categoria']
            },
            {
                key: 'unidad',
                titulo: 'Unidad *',
                ancho: 14,
                obl: true,
                alias: ['unidad', 'unidadbase', 'unidaddemedida', 'um']
            },
            {
                key: 'precioCompra',
                titulo: 'Precio compra',
                ancho: 15,
                alias: ['preciocompra', 'preciodecompra', 'costo', 'pcompra']
            },
            {
                key: 'precioVenta',
                titulo: 'Precio venta *',
                ancho: 15,
                obl: true,
                alias: ['precioventa', 'preciodeventa', 'pventa', 'precio']
            },
            {
                key: 'precioMayorista',
                titulo: 'Precio mayorista',
                ancho: 17,
                alias: ['preciomayorista', 'preciodemayorista', 'pmayorista', 'mayorista']
            },
            {
                key: 'aplicaISV',
                titulo: 'Aplica ISV',
                ancho: 12,
                alias: ['aplicaisv', 'isv', 'impuesto']
            },
            {
                key: 'stock',
                titulo: 'Stock inicial',
                ancho: 14,
                alias: ['stockinicial', 'stock', 'existencia', 'existencias', 'cantidad']
            },
            {
                key: 'stockMinimo',
                titulo: 'Stock mínimo',
                ancho: 14,
                alias: ['stockminimo', 'stockmin', 'minimo', 'existenciaminima']
            }
        ];

        // =====================================================================
        //  PLANTILLA
        // =====================================================================
        $('#btnPlantilla').on('click', async function() {
            const $b = $(this).prop('disabled', true);
            limpiarError();
            try {
                await cargarExcel();
                const listas = await $.getJSON(API, {
                    action: 'plantilla'
                });
                if (!listas.success) throw new Error(listas.error || 'No se pudieron leer las listas');
                await descargar(construirPlantilla(listas), 'plantilla_productos.xlsx');
            } catch (e) {
                mostrarError(e && e.responseJSON ? errorDe(e, 'No se pudo generar la plantilla') : (e.message || 'No se pudo generar la plantilla'));
            } finally {
                $b.prop('disabled', false);
            }
        });

        function construirPlantilla(listas) {
            const wb = new ExcelJS.Workbook();
            wb.creator = 'SmartVenta';

            // --- Hoja Productos ---
            const ws = wb.addWorksheet('Productos', {
                views: [{
                    state: 'frozen',
                    ySplit: 1
                }]
            });
            ws.columns = COLUMNAS.map(c => ({
                header: c.titulo,
                key: c.key,
                width: c.ancho
            }));
            const cab = ws.getRow(1);
            cab.height = 24;
            COLUMNAS.forEach((c, i) => {
                const cell = cab.getCell(i + 1);
                cell.font = {
                    bold: true,
                    color: {
                        argb: 'FFFFFFFF'
                    }
                };
                cell.fill = {
                    type: 'pattern',
                    pattern: 'solid',
                    fgColor: {
                        argb: c.obl ? 'FF1976D2' : 'FF607D8B'
                    }
                };
                cell.alignment = {
                    vertical: 'middle',
                    horizontal: 'center'
                };
            });
            // Código y nombre como TEXTO: así Excel no quita los ceros de la izquierda ni pasa a 7.5E+12
            ws.getColumn(1).numFmt = '@';
            ws.getColumn(2).numFmt = '@';
            ws.getColumn(3).numFmt = '@';
            ws.getColumn(4).numFmt = '@';
            [5, 6, 7].forEach(i => ws.getColumn(i).numFmt = '#,##0.00');

            // --- Hoja Listas ---
            const wl = wb.addWorksheet('Listas');
            wl.columns = [{
                    header: 'Unidad (prefijo)',
                    width: 18
                }, {
                    header: 'Unidad (nombre)',
                    width: 22
                }, {
                    header: '',
                    width: 4
                },
                {
                    header: 'Categorías existentes',
                    width: 32
                }
            ];
            listas.unidades.forEach((u, i) => {
                wl.getCell(i + 2, 1).value = u.Prefijo;
                wl.getCell(i + 2, 2).value = u.Nombre;
            });
            listas.categorias.forEach((c, i) => wl.getCell(i + 2, 4).value = c);
            wl.getRow(1).font = {
                bold: true
            };

            // Listas desplegables (en las primeras 2,000 filas; el sistema valida todo igual al importar)
            const FILAS_LISTA = 2000;
            const nU = Math.max(1, listas.unidades.length),
                nC = Math.max(1, listas.categorias.length);
            for (let r = 2; r <= FILAS_LISTA + 1; r++) {
                ws.getCell(r, 4).dataValidation = {
                    type: 'list',
                    allowBlank: true,
                    formulae: [`Listas!$A$2:$A$${nU + 1}`],
                    showErrorMessage: true,
                    errorStyle: 'warning',
                    errorTitle: 'Unidad',
                    error: 'Esa unidad no está en la lista. Use el prefijo o el nombre de la hoja Listas.'
                };
                ws.getCell(r, 8).dataValidation = {
                    type: 'list',
                    allowBlank: true,
                    formulae: ['"SI,NO"'],
                    showErrorMessage: true,
                    errorStyle: 'stop',
                    errorTitle: 'Aplica ISV',
                    error: 'Escriba SI o NO.'
                };
                if (listas.categorias.length) {
                    ws.getCell(r, 3).dataValidation = {
                        type: 'list',
                        allowBlank: true,
                        formulae: [`Listas!$D$2:$D$${nC + 1}`],
                        showErrorMessage: false // se permiten categorías nuevas
                    };
                }
            }

            // --- Hoja Instrucciones ---
            const wi = wb.addWorksheet('Instrucciones', {
                properties: {
                    tabColor: {
                        argb: 'FFF9A825'
                    }
                }
            });
            wi.columns = [{
                width: 22
            }, {
                width: 12
            }, {
                width: 92
            }];
            const filas = [
                ['IMPORTACIÓN DE PRODUCTOS', '', ''],
                ['', '', ''],
                ['Llene la hoja "Productos" (un producto por fila, sin dejar filas vacías entre ellos) y súbala en Importar productos.', '', ''],
                ['No cambie los títulos de la primera fila ni el orden de las columnas. Máximo 5,000 productos por archivo.', '', ''],
                ['', '', ''],
                ['Columna', 'Obligatoria', 'Cómo llenarla'],
                ['Código', 'SÍ', 'Código de barras o código interno. Máx. 50 caracteres. NO se puede repetir: si ya existe en el sistema (aunque esté dado de baja) o se repite en el archivo, esa fila se omite.'],
                ['Nombre', 'SÍ', 'Nombre del producto. Máx. 150 caracteres.'],
                ['Categoría', 'SÍ', 'Elija de la lista o escriba una nueva (se crea al importar si deja activada la opción "Crear categorías nuevas").'],
                ['Unidad', 'SÍ', 'Unidad base en que se cuenta el producto: use el prefijo (UND, LB, KG…) o el nombre. Debe existir; vea la hoja Listas.'],
                ['Precio compra', 'No', 'Costo por UNIDAD base. Si lo deja vacío queda en 0.00.'],
                ['Precio venta', 'SÍ', 'Precio por UNIDAD base, SIN el ISV (el sistema lo calcula). Use punto para los decimales: 25.50'],
                ['Precio mayorista', 'No', 'Opcional. No puede ser mayor al precio de venta. Vacío = sin precio mayorista.'],
                ['Aplica ISV', 'No', 'SI o NO (NO = producto exento). Si lo deja vacío se toma SI.'],
                ['Stock inicial', 'No', 'Existencia actual en unidades base. Queda registrada en el kardex como "Stock inicial". Vacío = 0.'],
                ['Stock mínimo', 'No', 'Cantidad que activa el aviso de stock bajo. Vacío = 0.'],
                ['', '', ''],
                ['Importante', '', 'Los precios y el stock son números: sin símbolo de moneda es lo mejor. Se aceptan miles con coma (1,500.50) pero NO la coma decimal (450,50).'],
                ['', '', 'Las presentaciones (caja, docena…) no se importan aquí; se agregan después editando el producto.'],
                ['', '', 'Si el archivo se interrumpe, vuelva a subirlo: los productos ya importados se omiten, no se duplican.']
            ];
            filas.forEach(f => wi.addRow(f));
            wi.getRow(1).font = {
                bold: true,
                size: 14
            };
            const h = wi.getRow(6);
            h.font = {
                bold: true,
                color: {
                    argb: 'FFFFFFFF'
                }
            };
            h.eachCell(c => c.fill = {
                type: 'pattern',
                pattern: 'solid',
                fgColor: {
                    argb: 'FF1976D2'
                }
            });
            wi.eachRow(r => r.eachCell(c => c.alignment = {
                wrapText: true,
                vertical: 'top'
            }));
            wi.mergeCells('A3:C3');
            wi.mergeCells('A4:C4');
            return wb;
        }

        // =====================================================================
        //  LEER EL ARCHIVO
        // =====================================================================
        let filasRaw = []; // lo leído del Excel (texto), en el mismo orden
        let rawPorFila = {}; // fila de Excel -> datos originales
        let datos = []; // resultado del servidor, para la tabla
        let dt = null;
        let ocupado = false;

        function textoCelda(v) {
            if (v === null || v === undefined) return '';
            if (v instanceof Date) return v.toISOString().slice(0, 10);
            if (typeof v === 'object') {
                if (v.richText) return v.richText.map(r => r.text).join('').trim();
                if ('result' in v) return textoCelda(v.result);
                if (v.text !== undefined) return String(v.text).trim();
                return ''; // errores de fórmula (#N/A…)
            }
            if (typeof v === 'number') return Number.isInteger(v) ? v.toFixed(0) : String(v);
            return String(v).trim();
        }

        async function leerExcel(file) {
            const wb = new ExcelJS.Workbook();
            await wb.xlsx.load(await file.arrayBuffer());
            const ws = wb.getWorksheet('Productos') || wb.worksheets[0];
            if (!ws) throw new Error('El archivo no tiene hojas.');

            // Fila de títulos: la primera (de las 10 primeras) que tenga Código y Nombre
            let filaTitulos = 0,
                mapa = {};
            for (let r = 1; r <= Math.min(10, ws.rowCount) && !filaTitulos; r++) {
                const m = {};
                ws.getRow(r).eachCell({
                    includeEmpty: false
                }, (cell, col) => {
                    const t = normH(textoCelda(cell.value));
                    const c = COLUMNAS.find(x => x.alias.includes(t));
                    if (c && !(c.key in m)) m[c.key] = col;
                });
                if (m.codigo && m.nombre) {
                    filaTitulos = r;
                    mapa = m;
                }
            }
            if (!filaTitulos) throw new Error('No se encontró la fila de títulos (Código, Nombre…). Use la plantilla del sistema.');
            const faltan = COLUMNAS.filter(c => c.obl && !(c.key in mapa)).map(c => c.titulo.replace(' *', ''));
            if (faltan.length) throw new Error('Faltan columnas obligatorias: ' + faltan.join(', ') + '. Descargue la plantilla y no cambie los títulos.');

            const filas = [];
            ws.eachRow({
                includeEmpty: false
            }, (row, n) => {
                if (n <= filaTitulos) return;
                const f = {
                    fila: n
                };
                let hay = false;
                COLUMNAS.forEach(c => {
                    f[c.key] = c.key in mapa ? textoCelda(row.getCell(mapa[c.key]).value) : '';
                    if (f[c.key] !== '') hay = true;
                });
                if (hay) filas.push(f);
            });
            if (!filas.length) throw new Error('El archivo no tiene productos para importar.');
            if (filas.length > MAX_FILAS) throw new Error('El archivo tiene ' + miles(filas.length) + ' productos; el máximo es ' + miles(MAX_FILAS) + ' por archivo. Divídalo en partes.');
            return filas;
        }

        $('#fileExcel').on('change', async function() {
            const file = this.files && this.files[0];
            if (!file) return;
            $('#fileNombre').val(file.name);
            await procesarArchivo(file);
            this.value = ''; // permite volver a elegir el mismo archivo ya corregido
        });
        $('#btnOtro').on('click', () => {
            if (ocupado) return;
            reiniciar();
            $('#fileExcel').trigger('click');
        });

        function reiniciar() {
            limpiarError();
            $('#boxRevision, #boxProgreso, #impFinal').addClass('hide');
            $('#fileNombre').val('');
            filasRaw = [];
            rawPorFila = {};
            datos = [];
            if (dt) dt.clear().draw();
        }

        function cargando(txt) {
            if (txt) {
                $('#impCargandoTxt').text(txt);
                $('#impCargando').removeClass('hide');
            } else {
                $('#impCargando').addClass('hide');
            }
        }

        async function procesarArchivo(file) {
            if (ocupado) return;
            reiniciar();
            $('#fileNombre').val(file.name);
            if (!/\.xlsx$/i.test(file.name)) return mostrarError('El archivo debe ser .xlsx (Excel). Si es .xls o .csv, ábralo en Excel y use "Guardar como → Libro de Excel (.xlsx)".');
            if (file.size > MAX_MB * 1048576) return mostrarError('El archivo pesa más de ' + MAX_MB + ' MB.');

            ocupado = true;
            try {
                cargando('Leyendo el archivo…');
                await Promise.all([cargarExcel(), cargarDataTables()]);
                filasRaw = await leerExcel(file);
                filasRaw.forEach(f => rawPorFila[f.fila] = f);

                cargando('Revisando ' + miles(filasRaw.length) + ' productos…');
                const r = await $.ajax({
                    url: API,
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'validar',
                        crearCategorias: $('#chkCrearCat').is(':checked') ? 1 : 0,
                        filas: JSON.stringify(filasRaw)
                    }
                });
                if (!r.success) throw new Error(r.error || 'No se pudo revisar el archivo');
                datos = r.filas;
                mostrarRevision();
            } catch (e) {
                reiniciar();
                $('#fileNombre').val(file.name);
                mostrarError(e && e.responseJSON ? errorDe(e, 'Error al revisar el archivo') : (e.message || 'No se pudo leer el archivo. ¿Es un Excel (.xlsx) válido?'));
            } finally {
                cargando(false);
                ocupado = false;
                if (datos.length) pintarResumen(); // ahora sí: el botón Importar queda habilitado
            }
        }

        // =====================================================================
        //  REVISIÓN (tabla con DataTables)
        // =====================================================================
        const CHIP = {
            ok: ['chip-success', 'Listo'],
            importado: ['chip-success', 'Importado'],
            existe: ['chip-warning', 'Ya existe'],
            duplicado: ['chip-warning', 'Repetido'],
            error: ['chip-danger', 'Error']
        };

        function iniciarTabla() {
            if (dt) return;
            dt = $('#dgvImp').DataTable({
                order: [],
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100],
                columns: [{
                        data: 'fila'
                    },
                    {
                        data: 'codigo',
                        render: (d, t) => t === 'display' ? esc(d) : (d ?? '')
                    },
                    {
                        data: 'nombre',
                        render: (d, t) => t === 'display' ? esc(d) : (d ?? '')
                    },
                    {
                        data: 'categoria',
                        render: (d, t, row) => t === 'display' ? esc(d) + (row.categoriaNueva && row.estado === 'ok' ? ' <span class="chip chip-sm">nueva</span>' : '') : (d ?? '')
                    },
                    {
                        data: 'unidad',
                        render: (d, t) => t === 'display' ? esc(d) : (d ?? '')
                    },
                    {
                        data: 'precioCompra',
                        className: 'text-end',
                        render: (d, t) => t === 'display' ? dinero(d) : (parseFloat(d) || 0)
                    },
                    {
                        data: 'precioVenta',
                        className: 'text-end',
                        render: (d, t) => t === 'display' ? dinero(d) : (parseFloat(d) || 0)
                    },
                    {
                        data: 'precioMayorista',
                        className: 'text-end',
                        render: (d, t) => t === 'display' ? (d === '' ? '<span class="text-muted">—</span>' : dinero(d)) : (parseFloat(d) || -1)
                    },
                    {
                        data: 'aplicaISV',
                        className: 'text-center',
                        render: (d, t) => (d === 1 || d === '1') ? 'Sí' : (d === 0 || d === '0') ? 'Exento' : esc(d)
                    },
                    {
                        data: 'stock',
                        className: 'text-end',
                        render: (d, t) => t === 'display' ? cant(d) : (parseFloat(d) || 0)
                    },
                    {
                        data: 'estado',
                        render: (d, t) => t === 'display' ? `<span class="chip chip-sm ${CHIP[d][0]}">${CHIP[d][1]}</span>` : d
                    },
                    {
                        data: 'mensaje',
                        orderable: false,
                        render: (d, t, row) => t === 'display' ?
                            (d ? `<span class="${row.estado === 'error' ? 'imp-msg err' : 'imp-msg'}">${esc(d)}</span>` : '') +
                            (row.aviso ? `<span class="imp-msg imp-aviso"><i class="bi bi-exclamation-triangle"></i> ${esc(row.aviso)}</span>` : '') : (d ?? '')
                    }
                ],
                createdRow: function(tr, row) {
                    if (row.estado === 'error') tr.classList.add('fila-error');
                    else if (row.estado === 'existe' || row.estado === 'duplicado') tr.classList.add('fila-omitida');
                    else if (row.estado === 'importado') tr.classList.add('fila-importada');
                },
                layout: {
                    topStart: 'pageLength',
                    topEnd: 'search',
                    bottomStart: 'info',
                    bottomEnd: 'paging'
                },
                language: {
                    search: 'Buscar:',
                    emptyTable: 'Sin filas.',
                    zeroRecords: 'No hay filas con ese filtro.',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ filas',
                    infoEmpty: 'Sin filas',
                    infoFiltered: '(filtrado de _MAX_)',
                    lengthMenu: 'Mostrar _MENU_ por página',
                    paginate: {
                        first: '«',
                        previous: '‹',
                        next: '›',
                        last: '»'
                    }
                },
                initComplete: function() {
                    $('#impWrap select.dt-input').addClass('browser-default');
                    $('#impWrap input.dt-input').addClass('browser-default');
                }
            });
        }

        $('#fEstado').on('change', function() {
            if (!dt) return;
            const v = $(this).val();
            dt.column(10).search(v ? '^' + v + '$' : '', true, false).draw();
        });

        function contar() {
            const c = {
                total: datos.length,
                ok: 0,
                importado: 0,
                existe: 0,
                duplicado: 0,
                error: 0
            };
            datos.forEach(d => c[d.estado]++);
            return c;
        }

        function pintarResumen() {
            const c = contar();
            const hechas = c.importado > 0;
            $('#cTotal').text(miles(c.total));
            $('#cOkLabel').text(hechas ? 'Importados' : 'Listos para importar');
            $('#cOk').text(miles(hechas ? c.importado : c.ok));
            const nuevas = new Set(datos.filter(d => d.estado === 'ok' && d.categoriaNueva).map(d => String(d.categoria).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase())).size;
            $('#cOkSub').text(hechas ? (c.ok ? miles(c.ok) + ' pendientes' : '') : (nuevas ? 'Se crearán ' + nuevas + ' categorías nuevas' : ''));
            $('#cOmitidos').text(miles(c.existe + c.duplicado));
            $('#cErrores').text(miles(c.error));
            $('#btnImportarN').text(miles(c.ok));
            $('#btnImportar').prop('disabled', c.ok === 0 || ocupado);
            $('#btnProblemas').toggleClass('hide', (c.error + c.duplicado) === 0);
        }

        function mostrarRevision() {
            iniciarTabla();
            $('#fEstado').val('');
            dt.column(10).search('');
            dt.clear();
            dt.rows.add(datos);
            dt.draw();
            pintarResumen();
            $('#impFinal').addClass('hide');
            $('#boxRevision').removeClass('hide');
        }

        // =====================================================================
        //  IMPORTAR (de a lotes, con barra de progreso)
        // =====================================================================
        const avisarSalida = e => {
            e.preventDefault();
            e.returnValue = '';
        };

        $('#btnImportar').on('click', async function() {
            if (ocupado) return;
            const listos = datos.filter(d => d.estado === 'ok');
            if (!listos.length) return;
            const nuevas = new Set(listos.filter(d => d.categoriaNueva).map(d => String(d.categoria).toLowerCase())).size;
            if (!confirm('¿Importar ' + miles(listos.length) + ' productos nuevos?' + (nuevas ? '\nSe crearán ' + nuevas + ' categorías nuevas.' : '') + '\n\nLos códigos que ya existen no se modifican.')) return;

            ocupado = true;
            window.addEventListener('beforeunload', avisarSalida);
            $('#btnImportar, #btnOtro, #btnPlantilla, #fileExcel').prop('disabled', true);
            $('#impFinal').addClass('hide');
            $('#boxProgreso').removeClass('hide');
            const crear = $('#chkCrearCat').is(':checked') ? 1 : 0;
            const porFila = {};
            datos.forEach(d => porFila[d.fila] = d);

            let hechos = 0,
                fallosSeguidos = 0;
            const total = listos.length;
            for (let i = 0; i < total; i += LOTE) {
                const lote = listos.slice(i, i + LOTE);
                $('#txtProgreso').text('Importando… ' + miles(Math.min(i + LOTE, total)) + ' de ' + miles(total));
                try {
                    const r = await $.ajax({
                        url: API,
                        method: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'importar',
                            crearCategorias: crear,
                            filas: JSON.stringify(lote.map(d => rawPorFila[d.fila]))
                        }
                    });
                    if (!r.success) throw new Error(r.error || 'Error al guardar');
                    r.filas.forEach(x => {
                        const d = porFila[x.fila];
                        if (d) {
                            d.estado = x.estado;
                            d.mensaje = x.mensaje || '';
                            d.aviso = '';
                        }
                    });
                    fallosSeguidos = 0;
                } catch (e) {
                    const msg = e && e.responseJSON ? errorDe(e, 'Error de conexión') : (e.message || 'Error de conexión');
                    lote.forEach(d => {
                        d.estado = 'error';
                        d.mensaje = 'No se guardó: ' + msg;
                    });
                    if (++fallosSeguidos >= 3) {
                        for (let j = i + LOTE; j < total; j += 1) {
                            if (listos[j].estado === 'ok') {
                                listos[j].estado = 'error';
                                listos[j].mensaje = 'No se envió: se detuvo la importación por errores seguidos.';
                            }
                        }
                        break;
                    }
                }
                hechos = Math.min(i + LOTE, total);
                $('#barra').css('width', Math.round(hechos * 100 / total) + '%');
                dt.clear().rows.add(datos).draw(false);
                pintarResumen();
            }

            window.removeEventListener('beforeunload', avisarSalida);
            ocupado = false;
            $('#btnOtro, #btnPlantilla, #fileExcel').prop('disabled', false);
            dt.clear().rows.add(datos).draw(false);
            pintarResumen();

            const c = contar();
            $('#boxProgreso').addClass('hide');
            $('#barra').css('width', '0%');
            $('#impFinal').removeClass('alert-warning alert-danger alert-success')
                .addClass(c.error ? 'alert-warning' : 'alert-success')
                .html('<strong>Importación terminada:</strong> ' + miles(c.importado) + ' productos importados' +
                    (c.existe ? ', ' + miles(c.existe) + ' omitidos porque ya existían' : '') +
                    (c.duplicado ? ', ' + miles(c.duplicado) + ' repetidos en el archivo' : '') +
                    (c.error ? ', ' + miles(c.error) + ' con problemas (descargue la lista, corríjala y súbala de nuevo).' : '.'))
                .removeClass('hide');
            M.toast({
                html: miles(c.importado) + ' productos importados',
                classes: 'toast-dark',
                displayLength: 4000
            });
        });

        // =====================================================================
        //  DESCARGAR LAS FILAS CON PROBLEMAS (mismo formato de la plantilla, listas para corregir y resubir)
        // =====================================================================
        $('#btnProblemas').on('click', async function() {
            const malas = datos.filter(d => d.estado === 'error' || d.estado === 'duplicado');
            if (!malas.length) return;
            const $b = $(this).prop('disabled', true);
            try {
                await cargarExcel();
                const wb = new ExcelJS.Workbook();
                const ws = wb.addWorksheet('Productos', {
                    views: [{
                        state: 'frozen',
                        ySplit: 1
                    }]
                });
                ws.columns = COLUMNAS.map(c => ({
                    header: c.titulo,
                    key: c.key,
                    width: c.ancho
                })).concat([{
                    header: 'Observación (el sistema la ignora)',
                    key: 'obs',
                    width: 70
                }]);
                ws.getRow(1).eachCell((cell, i) => {
                    cell.font = {
                        bold: true,
                        color: {
                            argb: 'FFFFFFFF'
                        }
                    };
                    cell.fill = {
                        type: 'pattern',
                        pattern: 'solid',
                        fgColor: {
                            argb: i > COLUMNAS.length ? 'FFC62828' : (COLUMNAS[i - 1].obl ? 'FF1976D2' : 'FF607D8B')
                        }
                    };
                });
                [1, 2, 3, 4].forEach(i => ws.getColumn(i).numFmt = '@');
                malas.forEach(d => {
                    const raw = rawPorFila[d.fila] || {};
                    const fila = {};
                    COLUMNAS.forEach(c => fila[c.key] = raw[c.key] ?? '');
                    fila.obs = 'Fila ' + d.fila + ' del archivo: ' + d.mensaje;
                    ws.addRow(fila);
                });
                await descargar(wb, 'productos_con_problemas.xlsx');
            } catch (e) {
                mostrarError(e.message || 'No se pudo generar el archivo');
            } finally {
                $b.prop('disabled', false);
            }
        });

        // Cambiar la opción de categorías con un archivo ya cargado: se revisa de nuevo
        $('#chkCrearCat').on('change', async function() {
            if (ocupado || !filasRaw.length || contar().importado) return;
            ocupado = true;
            try {
                cargando('Revisando de nuevo…');
                const r = await $.ajax({
                    url: API,
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'validar',
                        crearCategorias: $(this).is(':checked') ? 1 : 0,
                        filas: JSON.stringify(filasRaw)
                    }
                });
                if (r.success) {
                    datos = r.filas;
                    mostrarRevision();
                }
            } catch (e) {
                mostrarError(errorDe(e, 'No se pudo revisar de nuevo'));
            } finally {
                cargando(false);
                ocupado = false;
                pintarResumen();
            }
        });
    };
</script>