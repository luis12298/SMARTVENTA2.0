<style>
    .font-mono,
    #barcode {
        font-family: ui-monospace, Consolas, monospace;
    }

    .qty-input,
    .cost-input {
        -moz-appearance: textfield;
    }

    .qty-input::-webkit-outer-spin-button,
    .qty-input::-webkit-inner-spin-button,
    .cost-input::-webkit-outer-spin-button,
    .cost-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .compra-check {
        padding-bottom: 14px;
    }

    .compra-check .form-hint {
        margin: 2px 0 0 35px;
    }
</style>

<div class="row">
    <div class="col s12">

        <div class="card card-top-primary">
            <div class="card-header">
                <h3 class="card-header-title"><i class="fa-solid fa-truck-ramp-box me-2"></i>Nueva compra</h3>
            </div>
            <div class="card-content">
                <div class="row row-flex mb-0">
                    <div class="col s12 m4">
                        <div class="select-field">
                            <label for="cmbProveedor">Proveedor</label>
                            <select id="cmbProveedor" class="browser-default">
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                    </div>
                    <div class="input-field col s12 m3">
                        <input type="text" id="txtDocumento" maxlength="50" autocomplete="off">
                        <label for="txtDocumento">No. de factura del proveedor (opcional)</label>
                    </div>
                    <div class="input-field col s12 m2">
                        <input type="date" id="txtFecha">
                        <label for="txtFecha" class="active">Fecha del documento</label>
                    </div>
                    <div class="col s12 m3 compra-check" id="boxPagarCaja">
                        <label>
                            <input type="checkbox" class="filled-in" id="chkCaja">
                            <span>Pagar desde caja</span>
                        </label>
                        <div class="form-hint">Registra la salida de dinero en la caja abierta</div>
                    </div>
                </div>
                <div class="row row-flex mb-0">
                    <div class="col s12 m4">
                        <div class="select-field">
                            <label for="cmbTipoCompra">Forma de pago</label>
                            <select id="cmbTipoCompra" class="browser-default">
                                <option value="Contado">Contado (pagar ya)</option>
                                <option value="Credito">Crédito (pagar después)</option>
                            </select>
                        </div>
                    </div>
                    <div class="input-field col s12 m3 hide" id="boxVence">
                        <input type="date" id="txtVence">
                        <label for="txtVence" class="active">Fecha de vencimiento (opcional)</label>
                    </div>
                    <div class="col s12 m5 hide" id="hintCredito">
                        <div class="form-hint">Queda como cuenta por pagar; se paga desde el módulo Cuentas por pagar.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-content card-content-bordered">
                <div class="field-row">
                    <div class="input-field">
                        <i class="fas fa-barcode prefix"></i>
                        <input id="barcode" type="text" autocomplete="off"
                            placeholder="Escanee el código, o escriba el nombre y presione Enter">
                        <label for="barcode" class="active">Código de barras o nombre</label>
                    </div>
                    <button class="btn waves-effect waves-light" type="button" onclick="addByBarcode()">
                        <i class="fas fa-plus"></i> Agregar
                    </button>
                    <button class="btn-flat btn-outline waves-effect" type="button" onclick="openSearch()">
                        <i class="fas fa-search"></i> Buscar <span class="key-hint">(F10)</span>
                    </button>
                </div>
            </div>

            <div class="table-wrap">
                <table class="table table-hover table-sm table-edge mb-0" id="lineasTable">
                    <thead class="thead-light">
                        <tr>
                            <th style="width:45px;">#</th>
                            <th>Código</th>
                            <th>Producto</th>
                            <th class="text-end">Stock actual</th>
                            <th style="width:150px;">Cantidad</th>
                            <th style="width:170px;">Costo</th>
                            <th class="text-end">Subtotal</th>
                            <th style="width:45px;"></th>
                        </tr>
                    </thead>
                    <tbody id="lineasBody"></tbody>
                </table>
            </div>
            <div id="emptyState" class="empty-state">
                <p>Aún no hay productos en esta compra.</p>
                <small>Escanee un código de barras o use Buscar para agregarlos.</small>
            </div>

            <div class="card-footer-bar">
                <div class="kv-row">
                    <div>
                        <div class="kv-label">Líneas</div>
                        <div class="fs-5 fw-semibold" id="lineasVal">0</div>
                    </div>
                    <div>
                        <div class="kv-label">Total de la compra</div>
                        <div class="fs-4 fw-bold" id="totalVal">L 0.00</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn-flat btn-outline-red waves-effect waves-red" onclick="limpiarCompra()">Limpiar</button>
                    <button class="btn green darken-1 waves-effect waves-light" id="btnGuardar" onclick="guardarCompra()">
                        <i class="bi bi-check2-circle"></i> Guardar compra <span class="key-hint">(F9)</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="searchModal" class="modal modal-lg modal-fixed-footer">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Buscar producto</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>
        <div class="search-sticky">
            <div class="input-field mt-0">
                <i class="fas fa-search prefix"></i>
                <input id="searchInput" type="text" autocomplete="off" placeholder="Nombre o código" oninput="renderSearch()">
                <label for="searchInput" class="active">Buscar</label>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table table-hover table-sm mb-0 table-clickable">
                <thead class="thead-light">
                    <tr>
                        <th>Código</th>
                        <th>Descripción</th>
                        <th>Unidad</th>
                        <th class="text-end">Costo</th>
                        <th class="text-end">Stock (unid.)</th>
                    </tr>
                </thead>
                <tbody id="searchBody"></tbody>
            </table>
        </div>
        <div id="searchEmpty" class="empty-state hide">No se encontraron productos.</div>
    </div>
    <div class="modal-footer">
        <small class="text-muted footer-hint">Use ↑ ↓ y Enter, o haga clic en un producto</small>
        <button type="button" class="btn-flat btn-outline waves-effect modal-close">Cerrar</button>
    </div>
</div>


<script>
    window.__moduleInit = function() {
        const API = '../../controllers/CompraController.php';

        let PRODUCTS = [];
        let lineas = []; // {key, p, qty, cost}
        let guardando = false;

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const round2 = x => Math.round((x + Number.EPSILON) * 100) / 100;
        const round3 = x => Math.round((x + Number.EPSILON) * 1000) / 1000;
        const money = n => 'L ' + (Number(n) || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const qtyTxt = n => Number.isInteger(n) ? String(n) : String(parseFloat(Number(n).toFixed(3)));
        const keyDe = p => p.idProducto + '-' + (p.idPresentacion || 0);
        const hoy = () => {
            const d = new Date();
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        };
        const focusBarcode = () => {
            const b = document.getElementById('barcode');
            if (b) b.focus();
        };

        // Antes: bootstrap.Toast con data-bs-delay="2800"
        function showToast(msg) {
            M.Toast.dismissAll();
            M.toast({
                html: esc(msg),
                displayLength: 2800,
                classes: 'toast-dark'
            });
        }

        /* ---------- carga ---------- */
        function cargarInicio() {
            $('#txtFecha').val(hoy()).attr('max', hoy());
            $.getJSON(API, {
                action: 'inicio'
            }, function(r) {
                if (!r.success) {
                    showToast(r.error || 'No se pudieron cargar los proveedores');
                    return;
                }
                $('#cmbProveedor').html('<option value="">Seleccione...</option>' + r.proveedores.map(p =>
                    `<option value="${p.IdProveedor}">${esc(p.Nombre)}</option>`).join(''));
                if (r.proveedores.length === 1) $('#cmbProveedor').val(r.proveedores[0].IdProveedor);
            }).fail(xhr => showToast((xhr.responseJSON && xhr.responseJSON.error) || 'Error al cargar proveedores'));
        }

        function cargarProductos() {
            $.ajax({
                url: API,
                method: 'GET',
                data: {
                    action: 'productos'
                },
                dataType: 'json',
                success: function(json) {
                    if (!Array.isArray(json)) {
                        showToast((json && json.error) || 'No se pudieron cargar los productos');
                        return;
                    }
                    PRODUCTS = json.map(p => ({
                        idProducto: parseInt(p.IdProducto),
                        idPresentacion: p.IdPresentacion ? parseInt(p.IdPresentacion) : null,
                        code: String(p.code ?? ''),
                        name: p.name,
                        unit: p.unit,
                        cost: Number(p.cost),
                        stock: Number(p.stock),
                        factor: Number(p.factor) || 1
                    }));
                    lineas.forEach(l => {
                        const p = PRODUCTS.find(x => keyDe(x) === l.key);
                        if (p) l.p = p;
                    });
                    render();
                },
                error: function(xhr) {
                    console.error(xhr.status, xhr.responseText);
                    showToast('No se pudieron cargar los productos');
                }
            });
        }

        /* ---------- líneas ---------- */
        function agregar(p) {
            const key = keyDe(p);
            const existente = lineas.find(l => l.key === key);
            if (existente) {
                existente.qty = round3(existente.qty + 1);
            } else {
                lineas.push({
                    key,
                    p,
                    qty: 1,
                    cost: p.cost
                });
            }
            render();
            // cursor en la cantidad de esa línea para escribirla de una vez
            const idx = lineas.findIndex(l => l.key === key);
            const el = document.querySelector(`#lineasBody tr:nth-child(${idx + 1}) .qty-input`);
            if (el) {
                el.focus();
                el.select();
            }
        }

        function addByBarcode() {
            const input = document.getElementById('barcode');
            const raw = input.value.trim();
            if (!raw) return;
            const q = raw.toLowerCase();
            const exacto = PRODUCTS.find(p => p.code !== '' && p.code.toLowerCase() === q);
            if (exacto) {
                input.value = '';
                agregar(exacto);
                return;
            }
            const coinc = PRODUCTS.filter(p => p.name.toLowerCase().includes(q));
            if (coinc.length === 1) {
                input.value = '';
                agregar(coinc[0]);
            } else {
                openSearch(raw); // 0 o varios resultados: que elija en la búsqueda
            }
        }

        function setQty(idx, raw) {
            const l = lineas[idx];
            const n = parseFloat(String(raw).replace(',', '.'));
            if (isNaN(n) || n <= 0) {
                showToast('Digite una cantidad mayor a 0');
            } else if (l.p.idPresentacion && !Number.isInteger(n)) {
                showToast('Las cajas se compran en cantidades enteras');
            } else {
                l.qty = round3(n);
            }
            render();
        }

        function setCost(idx, raw) {
            const n = parseFloat(String(raw).replace(',', '.'));
            if (isNaN(n) || n < 0) {
                showToast('Digite un costo válido');
            } else {
                lineas[idx].cost = round2(n);
            }
            render();
        }

        function removeRow(idx) {
            lineas.splice(idx, 1);
            render();
            focusBarcode();
        }

        function limpiarCompra() {
            if (!lineas.length) return;
            if (!confirm('¿Quitar todos los productos de esta compra?')) return;
            lineas = [];
            render();
            focusBarcode();
        }

        function total() {
            return round2(lineas.reduce((s, l) => s + round2(l.qty * l.cost), 0));
        }

        function render() {
            const body = document.getElementById('lineasBody');
            document.getElementById('emptyState').classList.toggle('hide', lineas.length > 0);
            document.getElementById('lineasTable').classList.toggle('hide', lineas.length === 0);
            body.innerHTML = lineas.map((l, i) => {
                const cambio = Math.abs(l.cost - l.p.cost) > 0.001;
                return `
                <tr>
                    <td>${i + 1}</td>
                    <td class="font-mono text-muted">${esc(l.p.code)}</td>
                    <td>${esc(l.p.name)}${l.p.idPresentacion ? ` <small class="text-muted">(${qtyTxt(l.p.factor)} unid. c/u)</small>` : ''}</td>
                    <td class="text-end">${qtyTxt(l.p.stock)}</td>
                    <td>
                        <div class="qty-box">
                            <input type="number" class="browser-default qty-input" min="0" step="${l.p.idPresentacion ? '1' : '0.001'}"
                                value="${qtyTxt(l.qty)}" onchange="setQty(${i}, this.value)"
                                onkeydown="if(event.key==='Enter'){this.blur();document.getElementById('barcode').focus();}">
                            <span class="qty-unit">${esc(l.p.unit)}</span>
                        </div>
                    </td>
                    <td>
                        <div class="qty-box">
                            <span class="qty-unit qty-unit-left">L</span>
                            <input type="number" class="browser-default cost-input" min="0" step="0.01"
                                value="${l.cost.toFixed(2)}" onchange="setCost(${i}, this.value)"
                                onkeydown="if(event.key==='Enter'){this.blur();document.getElementById('barcode').focus();}">
                        </div>
                        ${cambio ? `<div class="text-sm text-warning">Antes: ${money(l.p.cost)}</div>` : ''}
                    </td>
                    <td class="text-end fw-semibold nowrap">${money(l.qty * l.cost)}</td>
                    <td class="text-end">
                        <button class="btn-flat btn-xs btn-outline-red" onclick="removeRow(${i})" title="Quitar">&times;</button>
                    </td>
                </tr>`;
            }).join('');
            document.getElementById('lineasVal').textContent = lineas.length;
            document.getElementById('totalVal').textContent = money(total());
        }

        /* ---------- forma de pago ---------- */
        $('#cmbTipoCompra').on('change', function() {
            const credito = $(this).val() === 'Credito';
            $('#boxVence, #hintCredito').toggleClass('hide', !credito);
            $('#boxPagarCaja').toggleClass('hide', credito);
            if (credito) $('#chkCaja').prop('checked', false);
        });

        /* ---------- guardar ---------- */
        function guardarCompra() {
            if (guardando) return;
            if (!$('#cmbProveedor').val()) {
                showToast('Seleccione el proveedor');
                $('#cmbProveedor').trigger('focus');
                return;
            }
            if (!lineas.length) {
                showToast('Agregue al menos un producto');
                return;
            }
            if (lineas.some(l => !(l.qty > 0))) {
                showToast('Hay productos sin cantidad');
                return;
            }
            const credito = $('#cmbTipoCompra').val() === 'Credito';
            const pagar = !credito && $('#chkCaja').is(':checked');
            const vence = credito ? $('#txtVence').val() : '';
            if (vence && vence < $('#txtFecha').val()) {
                showToast('La fecha de vencimiento no puede ser anterior a la fecha de la compra');
                return;
            }
            if (!confirm('¿Guardar la compra por ' + money(total()) + (credito ? ' a CRÉDITO (quedará por pagar al proveedor)' : (pagar ? ' y registrar la salida en caja' : '')) + '?\nEl stock de los productos aumentará.')) return;

            guardando = true;
            $('#btnGuardar').prop('disabled', true);
            $.ajax({
                url: API,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'guardar',
                    idProveedor: $('#cmbProveedor').val(),
                    noDocumento: $('#txtDocumento').val().trim(),
                    fecha: $('#txtFecha').val(),
                    pagarCaja: pagar ? '1' : '0',
                    tipo: credito ? 'Credito' : 'Contado',
                    vence: vence,
                    // el servidor recalcula los subtotales y el total
                    items: JSON.stringify(lineas.map(l => ({
                        idProducto: l.p.idProducto,
                        idPresentacion: l.p.idPresentacion,
                        cantidad: l.qty,
                        precioCompra: l.cost
                    })))
                },
                success: function(r) {
                    if (!r.success) {
                        showToast(r.error || 'No se pudo guardar la compra');
                        return;
                    }
                    showToast('Compra #' + r.compra.IdCompra + ' guardada · ' + money(parseFloat(r.compra.Total)) + ' · stock actualizado' +
                        (r.compra.TipoCompra === 'Credito' ? ' · queda en Cuentas por pagar' : ''));
                    lineas = [];
                    $('#txtDocumento').val('');
                    $('#chkCaja').prop('checked', false);
                    $('#cmbTipoCompra').val('Contado').trigger('change');
                    $('#txtVence').val('');
                    $('#txtFecha').val(hoy());
                    M.updateTextFields();
                    cargarProductos();
                    render();
                    focusBarcode();
                },
                error: function(xhr) {
                    console.error(xhr.status, xhr.responseText);
                    showToast((xhr.responseJSON && xhr.responseJSON.error) || 'Error de red al guardar la compra');
                },
                complete: function() {
                    guardando = false;
                    $('#btnGuardar').prop('disabled', false);
                }
            });
        }

        /* ---------- búsqueda ---------- */
        const searchInput = document.getElementById('searchInput');
        let searchResults = [];
        let searchActive = 0;
        let elegido = null;

        // onOpenEnd / onCloseEnd reemplazan a shown.bs.modal / hidden.bs.modal
        const searchModal = M.Modal.init(document.getElementById('searchModal'), {
            onOpenEnd: () => {
                searchInput.focus();
                searchInput.select();
            },
            onCloseEnd: () => {
                const p = elegido;
                elegido = null;
                document.getElementById('barcode').value = '';
                if (p) agregar(p);
                else focusBarcode();
            }
        });

        function openSearch(texto) {
            searchInput.value = typeof texto === 'string' ? texto : '';
            renderSearch();
            searchModal.open(); // antes: searchModal.show()
        }

        function renderSearch() {
            const q = searchInput.value.trim().toLowerCase();
            searchResults = PRODUCTS.filter(p => !q || p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q));
            searchActive = 0;
            drawSearch();
        }

        function drawSearch() {
            const body = document.getElementById('searchBody');
            document.getElementById('searchEmpty').classList.toggle('hide', searchResults.length > 0);
            body.innerHTML = '';
            searchResults.slice(0, 200).forEach((p, i) => {
                const tr = document.createElement('tr');
                if (i === searchActive) tr.className = 'row-active';
                tr.innerHTML = `
                    <td class="font-mono text-muted">${esc(p.code)}</td>
                    <td class="fw-semibold">${esc(p.name)}</td>
                    <td>${esc(p.unit)}</td>
                    <td class="text-end">${money(p.cost)}</td>
                    <td class="text-end">${qtyTxt(p.stock)}</td>`;
                tr.onclick = () => {
                    elegido = searchResults[i];
                    searchModal.close();
                };
                body.appendChild(tr);
            });
            const active = body.children[searchActive];
            if (active) active.scrollIntoView({
                block: 'nearest'
            });
        }

        searchInput.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                searchActive = Math.min(searchResults.length - 1, searchActive + 1);
                drawSearch();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                searchActive = Math.max(0, searchActive - 1);
                drawSearch();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (searchResults.length) {
                    elegido = searchResults[searchActive];
                    searchModal.close();
                }
            }
        });

        document.getElementById('barcode').addEventListener('keydown', e => {
            if (e.key === 'Enter') addByBarcode();
        });

        /* ---------- atajos globales ----------
           Se quita el listener anterior si el módulo se vuelve a cargar (si no, se acumulan) */
        if (window.__comprasKeydown) document.removeEventListener('keydown', window.__comprasKeydown);
        window.__comprasKeydown = function(e) {
            if (!document.getElementById('lineasBody')) return; // ya se navegó a otro módulo
            if (document.querySelector('.modal.open')) return; // antes: .modal.show
            if (e.key === 'F10') {
                e.preventDefault();
                openSearch();
            }
            if (e.key === 'F9') {
                e.preventDefault();
                guardarCompra();
            }
        };
        document.addEventListener('keydown', window.__comprasKeydown);

        Object.assign(window, {
            addByBarcode,
            openSearch,
            renderSearch,
            setQty,
            setCost,
            removeRow,
            limpiarCompra,
            guardarCompra
        });

        // Antes iba dentro de $(function(){...})
        cargarInicio();
        cargarProductos();
        render();
        focusBarcode();
    };
</script>