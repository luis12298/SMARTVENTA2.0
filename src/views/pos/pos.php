<style>
    body {
        height: 100vh;
        overflow: hidden;
        margin: 0;
    }

    #app {
        display: flex;
        height: 100vh;
    }

    #left {
        flex: 1;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: #f8f9fa;
    }

    #products {
        flex: 1;
        overflow-y: auto;
    }

    #right {
        width: 340px;
        display: flex;
        flex-direction: column;
        border-left: 1px solid #dee2e6;
        background: #fff;
        height: calc(100vh - 80px);
    }

    #ticket-items {
        flex: 1 1 auto;
        overflow-y: auto;
        min-height: 0;
    }

    .product-card {
        cursor: pointer;
        user-select: none;
        transition: transform .1s, box-shadow .1s;
    }

    .product-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, .12);
    }

    .product-card:active {
        opacity: .75;
        transform: scale(.97);
    }

    .product-card.sin-stock {
        opacity: .5;
    }

    .qty-input {
        width: 62px;
        text-align: center;
    }
</style>

<div id="app">

    <!-- IZQUIERDA: PRODUCTOS -->
    <div id="left">

        <!-- Buscador -->
        <div class="px-3 py-2 bg-white border-bottom flex-shrink-0">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-primary text-white">
                    <i class="bi bi-search"></i>
                </span>
                <input id="search-input" type="text" class="form-control"
                    placeholder="Buscar producto o escanear código..." oninput="renderProducts()" autocomplete="off">
                <button class="btn btn-outline-secondary" onclick="clearSearch()">
                    <i class="bi bi-x"></i>
                </button>
            </div>
        </div>

        <!-- Grid de productos -->
        <div id="products" class="p-3">
            <div class="row g-2" id="products-grid"></div>
        </div>

    </div>

    <!-- DERECHA: TICKET -->
    <div id="right">

        <!-- Cliente -->
        <div class="px-3 py-2 border-bottom bg-light flex-shrink-0">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-primary text-white">
                    <i class="bi bi-person-fill"></i>
                </span>
                <input id="client-name-input" type="search" class="form-control"
                    placeholder="Cliente (vacío = Consumidor Final)" maxlength="100" autocomplete="off">
            </div>
            <div id="client-info" class="small text-muted mt-1" style="display:none"></div>
        </div>

        <!-- Aviso de la última venta / errores -->
        <div id="msgVenta" class="px-2 pt-2 flex-shrink-0" style="display:none"></div>

        <!-- Items del ticket -->
        <div id="ticket-items" class="p-2"></div>

        <!-- Subtotal / ISV -->
        <div class="px-3 py-2 border-top bg-light flex-shrink-0">
            <div class="d-flex justify-content-between small">
                <span>Subtotal</span>
                <span id="total-sub">L 0.00</span>
            </div>
            <div class="d-flex justify-content-between small">
                <span>ISV</span>
                <span id="total-isv">L 0.00</span>
            </div>
        </div>

        <!-- Total -->
        <div class="px-3 py-2 border-top bg-light flex-shrink-0">
            <div class="d-flex justify-content-between fw-bold fs-6">
                <span>TOTAL</span>
                <span id="total-val">L 0.00</span>
            </div>
        </div>

        <!-- Botón terminar -->
        <div class="px-3 pb-3 pt-2 border-top flex-shrink-0">
            <button id="btn-terminar" class="btn btn-success w-100 fw-bold"
                onclick="terminarPedido()" disabled>
                <i class="bi bi-check2-circle me-1"></i>TERMINAR VENTA
            </button>
        </div>

    </div>
</div>

<!-- ═══════════════════════════════════════════
     MODAL COBRO
════════════════════════════════════════════ -->
<div class="modal fade" id="modalCobro" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">

            <div class="modal-header py-2">
                <h6 class="modal-title">
                    <i class="bi bi-cash-coin me-1"></i>Cobrar Venta
                </h6>
            </div>

            <div class="modal-body">

                <!-- Alerta de error -->
                <div class="alert alert-danger py-1 small" id="alertCobro"
                    style="display:none"></div>

                <!-- Total a cobrar -->
                <div class="d-flex justify-content-between fw-bold fs-5 mb-3 border-bottom pb-2">
                    <span>Total</span>
                    <span id="cobroTotal" class="text-primary">L 0.00</span>
                </div>

                <!-- Tipo de venta -->
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tipo de venta</label>
                    <select id="cobroTipoVenta" class="form-select form-select-sm"
                        onchange="onTipoVentaChange()">
                        <option value="Contado">Contado</option>
                        <option value="Credito">Crédito</option>
                    </select>
                </div>

                <!-- Solo contado -->
                <div id="seccionContado">
                    <!-- Método de pago -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Método de pago</label>
                        <select id="cobroTipoPago" class="form-select form-select-sm"
                            onchange="onTipoPagoChange()"></select>
                    </div>

                    <!-- Sección solo efectivo -->
                    <div id="seccionEfectivo">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Monto recibido</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">L</span>
                                <input id="cobroIngresado" type="number" min="0" step="0.01"
                                    class="form-control" placeholder="0.00"
                                    oninput="calcularCambio()">
                            </div>
                        </div>
                        <div class="mb-1">
                            <label class="form-label small fw-semibold">Cambio</label>
                            <input id="cobroCambio" type="text"
                                class="form-control form-control-sm bg-light fw-bold text-success"
                                readonly value="L 0.00">
                        </div>
                    </div>
                </div>

                <!-- Solo crédito -->
                <div id="seccionCredito" style="display:none">
                    <div class="small text-muted mb-2" id="creditoInfo"></div>
                    <div class="mb-1">
                        <label class="form-label small fw-semibold">Fecha de vencimiento (opcional)</label>
                        <input id="cobroVence" type="date" class="form-control form-control-sm">
                    </div>
                </div>

            </div>

            <div class="modal-footer py-2 d-flex gap-2">
                <button class="btn btn-outline-primary btn-sm flex-grow-1" id="btnCobrarImprimir"
                    onclick="ejecutarCobro(true)">
                    <i class="bi bi-printer me-1"></i>Cobrar e Imprimir
                </button>
                <button class="btn btn-success btn-sm flex-grow-1" id="btnSoloCobrar"
                    onclick="ejecutarCobro(false)">
                    <i class="bi bi-check2-circle me-1"></i>Solo Cobrar
                </button>
                <button class="btn btn-secondary btn-sm flex-grow-1" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>Volver
                </button>
            </div>

        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {

        window.clearSearch = clearSearch;
        window.renderProducts = renderProducts;
        window.addItem = addItem;
        window.changeQty = changeQty;
        window.setQty = setQty;
        window.removeItem = removeItem;
        window.terminarPedido = terminarPedido;
        window.onTipoVentaChange = onTipoVentaChange;
        window.onTipoPagoChange = onTipoPagoChange;
        window.calcularCambio = calcularCambio;
        window.ejecutarCobro = ejecutarCobro;

        const API_VENTA = '../../controllers/VentaController.php';
        const API_PRODUCTO = '../../controllers/ProductoController.php';
        const API_CLIENTE = '../../controllers/ClienteController.php';
        const CONSUMIDOR_FINAL = 1;

        let products = []; // cosas vendibles: unidad base y cada presentación (caja)
        let baseStock = {}; // IdProducto -> stock en unidad base
        let ticket = []; // {key, p, qty}
        let cfg = {
            porcentajeISV: 0,
            metodosPago: []
        };
        let clienteSel = null; // cliente elegido del buscador (null = Consumidor Final)
        let totalCobro = 0; // total mostrado en el modal
        let cobrando = false; // evita doble clic = doble venta
        let modalCobro = null;
        let avisoTimer = null;

        /* ---------- utilidades ---------- */
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const round2 = x => Math.round((x + Number.EPSILON) * 100) / 100;
        const L = n => 'L ' + round2(n).toFixed(2);
        const qtyTxt = n => {
            const v = parseFloat(n || 0);
            return Number.isInteger(v) ? String(v) : v.toFixed(3).replace(/\.?0+$/, '');
        };
        const errorDe = (xhr, porDefecto) => (xhr.responseJSON && xhr.responseJSON.error) || porDefecto;
        const keyDe = p => p.idProducto + '-' + (p.idPresentacion || 0);

        function avisar(msg, tipo = 'success') {
            const el = document.getElementById('msgVenta');
            el.innerHTML = `<div class="alert alert-${tipo} py-1 px-2 small mb-1">${esc(msg)}</div>`;
            el.style.display = 'block';
            clearTimeout(avisoTimer);
            avisoTimer = setTimeout(() => {
                el.style.display = 'none';
            }, tipo === 'success' ? 6000 : 4000);
        }

        /* ---------- INIT ---------- */
        $(function() {
            modalCobro = new bootstrap.Modal(document.getElementById('modalCobro'));
            cargarInicio();
            cargarProductos();
            renderTicket();
            iniciarClientes();

            // Lector de código de barras: termina con Enter
            $('#search-input').on('keydown', function(e) {
                if (e.key !== 'Enter') return;
                const q = this.value.trim().toLowerCase();
                if (!q) return;
                const exacto = products.find(p => p.codigo.toLowerCase() === q);
                const lista = listaFiltrada();
                const elegido = exacto || (lista.length === 1 ? lista[0] : null);
                if (elegido) {
                    addItem(keyDe(elegido));
                    clearSearch();
                }
            });
        });

        /* ---------- DATOS ---------- */
        function cargarInicio() {
            $.getJSON(API_VENTA, {
                action: 'inicio'
            }, function(r) {
                if (!r.success) {
                    avisar(r.error || 'No se pudo cargar la configuración de venta', 'danger');
                    return;
                }
                cfg = r;
                cfg.porcentajeISV = parseFloat(r.porcentajeISV) || 0;
                $('#cobroTipoPago').html(r.metodosPago.map(m =>
                    `<option value="${m.IdMetodoPago}" data-nombre="${esc(m.Nombre)}">${esc(m.Nombre)}</option>`).join(''));
                renderTicket();
            }).fail(xhr => avisar(errorDe(xhr, 'Error al cargar la configuración de venta'), 'danger'));
        }

        function cargarProductos() {
            $.ajax({
                url: API_PRODUCTO,
                method: 'GET',
                data: {
                    action: 'ventas_producto'
                },
                dataType: 'json',
                success: function(data) {
                    if (!Array.isArray(data)) {
                        console.error('Respuesta inesperada del servidor:', data);
                        avisar((data && data.error) || 'No se pudieron cargar los productos', 'danger');
                        return;
                    }
                    products = data.map(p => ({
                        idProducto: parseInt(p.IdProducto),
                        idPresentacion: p.IdPresentacion ? parseInt(p.IdPresentacion) : null,
                        codigo: p.code ?? '',
                        name: p.name,
                        unit: p.unit,
                        price: parseFloat(p.price),
                        stock: parseFloat(p.stock),
                        factor: parseFloat(p.factor),
                        isv: parseInt(p.aplicaISV) === 1
                    }));
                    baseStock = {};
                    products.filter(p => p.idPresentacion === null)
                        .forEach(p => baseStock[p.idProducto] = p.stock);

                    // El ticket puede tener productos de antes: se refrescan sus datos
                    ticket = ticket.map(i => ({
                        ...i,
                        p: products.find(p => keyDe(p) === i.key) || i.p
                    }));
                    renderProducts();
                    renderTicket();
                },
                error: function(xhr) {
                    avisar(errorDe(xhr, 'Error al cargar productos'), 'danger');
                }
            });
        }

        /* ---------- BÚSQUEDA ---------- */
        function clearSearch() {
            document.getElementById('search-input').value = '';
            renderProducts();
        }

        function listaFiltrada() {
            const q = document.getElementById('search-input').value.trim().toLowerCase();
            return q ? products.filter(p => p.codigo.toLowerCase() === q || p.name.toLowerCase().includes(q)) : products;
        }

        function renderProducts() {
            const list = listaFiltrada();
            document.getElementById('products-grid').innerHTML = list.length ?
                list.map(p => {
                    const agotado = p.stock <= 0;
                    return `
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card product-card h-100 text-center border ${agotado ? 'sin-stock' : ''}" onclick="addItem('${keyDe(p)}')">
                            <div class="position-absolute top-0 start-0 m-2">
                                <img src="/src/assets/images/producto.svg" width="22" height="22" alt="icono">
                            </div>
                            <div class="position-absolute top-0 end-0 m-2">
                                <span class="badge ${agotado ? 'bg-danger' : 'bg-secondary'}" style="font-size:.65rem">
                                    ${qtyTxt(p.stock)}
                                </span>
                            </div>
                            <div class="card-body p-2">
                                ${p.codigo ? `<div class="text-muted mb-1" style="font-size:.68rem"># ${esc(p.codigo)}</div>` : ''}
                                <div class="small fw-semibold lh-sm mb-1">${esc(p.name)}</div>
                                <div class="small text-primary fw-bold">${L(p.price)}</div>
                                <div class="small text-secondary">${p.idPresentacion ? `Caja de ${qtyTxt(p.factor)}` : esc(p.unit)} · ${p.isv ? 'ISV ' + qtyTxt(cfg.porcentajeISV) + '%' : 'Exento'}</div>
                            </div>
                        </div>
                    </div>`;
                }).join('') :
                '<div class="col-12 text-center text-muted py-5"><i class="bi bi-search fs-3 d-block mb-2"></i>Sin resultados</div>';
        }

        /* ---------- TICKET ---------- */
        // Unidades base que ya consume el ticket de un producto (cajas x factor + sueltas)
        function consumoBase(idProducto, exceptoKey = null) {
            return ticket.filter(i => i.p.idProducto === idProducto && i.key !== exceptoKey)
                .reduce((s, i) => s + i.qty * i.p.factor, 0);
        }

        // Máximo que se puede vender de esta línea según el stock compartido
        function maxQty(p, exceptoKey) {
            const libre = (baseStock[p.idProducto] ?? 0) - consumoBase(p.idProducto, exceptoKey);
            const max = libre / p.factor;
            return p.idPresentacion ? Math.floor(max + 1e-9) : Math.floor(max * 1000 + 1e-9) / 1000;
        }

        function addItem(key) {
            const p = products.find(x => keyDe(x) === key);
            if (!p) return;
            const existing = ticket.find(i => i.key === key);
            const nuevaQty = (existing ? existing.qty : 0) + 1;
            if (nuevaQty > maxQty(p, key)) {
                avisar(`No hay más stock de "${p.name}".`, 'warning');
                return;
            }
            if (existing) existing.qty = nuevaQty;
            else ticket.push({
                key,
                p,
                qty: 1
            });
            renderTicket();
        }

        function changeQty(idx, delta) {
            setQty(idx, ticket[idx].qty + delta);
        }

        function setQty(idx, valor) {
            const i = ticket[idx];
            let q = parseFloat(valor);
            if (isNaN(q) || q <= 0) {
                ticket.splice(idx, 1);
                renderTicket();
                return;
            }
            if (i.p.idPresentacion) q = Math.floor(q); // las cajas se venden completas
            const max = maxQty(i.p, i.key);
            if (q > max) {
                q = max;
                avisar(`Stock máximo de "${i.p.name}": ${qtyTxt(max)}.`, 'warning');
            }
            if (q <= 0) ticket.splice(idx, 1);
            else i.qty = q;
            renderTicket();
        }

        function removeItem(idx) {
            ticket.splice(idx, 1);
            renderTicket();
        }

        // Mismo cálculo que hace la base: redondeo por línea; la base es la que manda
        function totales() {
            let sub = 0,
                isv = 0;
            ticket.forEach(i => {
                const s = round2(i.qty * i.p.price);
                sub += s;
                if (i.p.isv) isv += round2(s * cfg.porcentajeISV / 100);
            });
            return {
                sub: round2(sub),
                isv: round2(isv),
                total: round2(sub + isv)
            };
        }

        function renderTicket() {
            const el = document.getElementById('ticket-items');

            if (!ticket.length) {
                el.innerHTML = `<div class="text-center text-muted mt-5">
                    <i class="bi bi-receipt fs-3 d-block mb-2"></i>Sin productos aún</div>`;
                ['total-sub', 'total-isv', 'total-val'].forEach(id => document.getElementById(id).textContent = 'L 0.00');
                document.getElementById('btn-terminar').disabled = true;
                return;
            }

            el.innerHTML = ticket.map((i, idx) => `
                <div class="border-bottom py-1 px-1">
                    <div class="d-flex align-items-center gap-1">
                        <span class="small fw-semibold flex-grow-1">${esc(i.p.name)}</span>
                        <button class="btn btn-link text-danger p-0" onclick="removeItem(${idx})">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                    <div class="d-flex align-items-center gap-1 mt-1">
                        <button class="btn btn-outline-secondary btn-sm py-0 px-1" onclick="changeQty(${idx},-1)">−</button>
                        <input type="number" class="form-control form-control-sm qty-input py-0" min="0" step="${i.p.idPresentacion ? 1 : 'any'}"
                               value="${qtyTxt(i.qty)}" onchange="setQty(${idx}, this.value)">
                        <button class="btn btn-outline-secondary btn-sm py-0 px-1" onclick="changeQty(${idx},1)">+</button>
                        <span class="small text-muted ms-1">× ${L(i.p.price)}</span>
                        <span class="small text-primary fw-bold ms-auto" style="min-width:68px;text-align:right">
                            ${L(i.qty * i.p.price)}
                        </span>
                    </div>
                </div>`).join('');

            const t = totales();
            document.getElementById('total-sub').textContent = L(t.sub);
            document.getElementById('total-isv').textContent = L(t.isv);
            document.getElementById('total-val').textContent = L(t.total);
            document.getElementById('btn-terminar').disabled = false;
        }

        /* ---------- CLIENTE (autocomplete contra la base) ---------- */
        function iniciarClientes() {
            const $inp = $('#client-name-input');
            const nombreDe = c => (c.Nombre + ' ' + (c.Apellido || '')).trim();

            // Si escribe otra cosa después de elegir, deja de ser ese cliente
            $inp.on('input', function() {
                if (clienteSel && $(this).val().trim() !== nombreDe(clienteSel)) fijarCliente(null);
            });

            if (!$.fn.autocomplete) return; // sin jQuery UI se usa solo el nombre escrito
            $inp.autocomplete({
                minLength: 2,
                source: function(req, resp) {
                    $.getJSON(API_CLIENTE, {
                        action: 'buscar',
                        term: req.term
                    }, function(r) {
                        resp(Array.isArray(r) ? r.map(c => ({
                            label: nombreDe(c) + (c.Identificacion ? ' · ' + c.Identificacion : ''),
                            value: nombreDe(c),
                            cliente: c
                        })) : []);
                    }).fail(() => resp([]));
                },
                select: function(e, ui) {
                    fijarCliente(ui.item.cliente);
                }
            });
        }

        function fijarCliente(c) {
            clienteSel = (c && parseInt(c.IdCliente) !== CONSUMIDOR_FINAL) ? c : null;
            const info = document.getElementById('client-info');
            if (clienteSel) {
                const disp = Math.max(parseFloat(clienteSel.LimiteCredito) - parseFloat(clienteSel.SaldoPendiente), 0);
                info.textContent = `Cliente registrado · Crédito disponible: ${L(disp)}`;
                info.style.display = 'block';
            } else {
                info.style.display = 'none';
            }
        }

        /* ---------- TERMINAR VENTA → ABRIR COBRO (nada se guarda todavía) ---------- */
        function terminarPedido() {
            if (!ticket.length) return;
            totalCobro = totales().total;
            if (totalCobro <= 0) {
                avisar('El total de la venta debe ser mayor a cero.', 'warning');
                return;
            }
            abrirModalCobro(totalCobro);
        }

        /* ---------- MODAL COBRO ---------- */
        function abrirModalCobro(total) {
            document.getElementById('alertCobro').style.display = 'none';
            document.getElementById('cobroTotal').textContent = L(total);
            document.getElementById('cobroTipoVenta').value = 'Contado';
            document.getElementById('cobroIngresado').value = '';
            document.getElementById('cobroCambio').value = 'L 0.00';
            document.getElementById('cobroVence').value = '';

            // Crédito solo para clientes registrados
            const puedeCredito = !!clienteSel;
            const optCredito = document.querySelector('#cobroTipoVenta option[value="Credito"]');
            optCredito.disabled = !puedeCredito;
            optCredito.textContent = puedeCredito ? 'Crédito' : 'Crédito (elija un cliente registrado)';

            const sel = document.getElementById('cobroTipoPago');
            const efectivo = [...sel.options].find(o => (o.dataset.nombre || '').toLowerCase() === 'efectivo');
            if (efectivo) sel.value = efectivo.value;

            onTipoVentaChange();
            modalCobro.show();
        }

        function esEfectivo() {
            const sel = document.getElementById('cobroTipoPago');
            const op = sel.options[sel.selectedIndex];
            return !!op && (op.dataset.nombre || '').toLowerCase() === 'efectivo';
        }

        function onTipoVentaChange() {
            const credito = document.getElementById('cobroTipoVenta').value === 'Credito';
            document.getElementById('seccionContado').style.display = credito ? 'none' : '';
            document.getElementById('seccionCredito').style.display = credito ? '' : 'none';
            if (credito && clienteSel) {
                const disp = Math.max(parseFloat(clienteSel.LimiteCredito) - parseFloat(clienteSel.SaldoPendiente), 0);
                document.getElementById('creditoInfo').textContent =
                    `Límite ${L(clienteSel.LimiteCredito)} · Saldo ${L(clienteSel.SaldoPendiente)} · Disponible ${L(disp)}`;
            }
            onTipoPagoChange();
        }

        function onTipoPagoChange() {
            const mostrar = esEfectivo() && document.getElementById('cobroTipoVenta').value === 'Contado';
            document.getElementById('seccionEfectivo').style.display = mostrar ? '' : 'none';
            if (!mostrar) {
                document.getElementById('cobroIngresado').value = '';
                document.getElementById('cobroCambio').value = 'L 0.00';
            }
        }

        function calcularCambio() {
            const ingresado = parseFloat(document.getElementById('cobroIngresado').value) || 0;
            const cambio = ingresado - totalCobro;
            document.getElementById('cobroCambio').value = cambio >= 0 ? L(cambio) : 'L 0.00';
        }

        function mostrarAlertaCobro(msg) {
            const el = document.getElementById('alertCobro');
            el.textContent = msg;
            el.style.display = 'block';
        }

        function setCobrando(v) {
            cobrando = v;
            $('#btnCobrarImprimir, #btnSoloCobrar').prop('disabled', v);
        }

        function ejecutarCobro(imprimir) {
            if (cobrando) return;

            const credito = document.getElementById('cobroTipoVenta').value === 'Credito';
            const efectivo = !credito && esEfectivo();
            const recibido = parseFloat(document.getElementById('cobroIngresado').value) || 0;

            if (efectivo && round2(recibido) < totalCobro) {
                mostrarAlertaCobro('El monto ingresado es menor al total.');
                return;
            }

            // Solo se envía QUÉ se vende y CUÁNTO: precios, ISV y totales los calcula la base
            const payload = {
                action: 'cobrar',
                idCliente: clienteSel ? clienteSel.IdCliente : '',
                clienteNombre: $('#client-name-input').val().trim(),
                idMetodoPago: $('#cobroTipoPago').val(),
                tipoVenta: credito ? 'Credito' : 'Contado',
                montoRecibido: efectivo ? recibido : 0,
                fechaVencimiento: credito ? $('#cobroVence').val() : '',
                items: JSON.stringify(ticket.map(i => ({
                    idProducto: i.p.idProducto,
                    idPresentacion: i.p.idPresentacion,
                    cantidad: i.qty
                })))
            };

            setCobrando(true);
            $.ajax({
                url: API_VENTA,
                method: 'POST',
                dataType: 'json',
                data: payload,
                success: function(resp) {
                    if (!resp.success) {
                        mostrarAlertaCobro(resp.error || 'Error al cobrar.');
                        // El stock pudo cambiar en otra caja: se refresca para ver lo real
                        cargarProductos();
                        return;
                    }
                    const v = resp.venta;
                    modalCobro.hide();

                    if (imprimir) {
                        window.open(`../../reports/factura.php?id=${v.IdFactura}`, '_blank');
                    }

                    let msg = `Venta ${v.NoFactura} registrada · Total ${L(v.Total)}`;
                    if (parseFloat(v.Cambio) > 0) msg += ` · Cambio ${L(v.Cambio)}`;
                    avisar(msg, 'success');

                    // Listo para la siguiente venta (el stock ya bajó en la base)
                    ticket = [];
                    clienteSel = null;
                    $('#client-name-input').val('');
                    fijarCliente(null);
                    cargarProductos();
                    renderTicket();
                },
                error: function(xhr) {
                    mostrarAlertaCobro(errorDe(xhr, 'Error de red al cobrar.'));
                    console.error('XHR:', xhr.responseText);
                },
                complete: function() {
                    setCobrando(false);
                }
            });
        }
    };
</script>