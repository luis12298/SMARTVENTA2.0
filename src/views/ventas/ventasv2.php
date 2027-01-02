<style>
    /* ═══ Estilos propios del Punto de Venta ═══ */
    body {
        background-color: #f1f3f5;
    }

    .font-mono,
    #barcode {
        font-family: ui-monospace, Consolas, monospace;
    }

    .qty-input {
        -moz-appearance: textfield;
    }

    .qty-input::-webkit-outer-spin-button,
    .qty-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    /* Fila input + botón (reemplaza input-group) */
    .pos-row {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .pos-row .input-field {
        flex: 1;
        margin-top: .5rem;
        margin-bottom: .5rem;
    }

    .pos-row .input-field .prefix {
        font-size: 1.4rem;
        top: .85rem;
        color: var(--text-muted);
    }

    /* Autocompletado de clientes */
    .client-list {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 100%;
        margin-bottom: 4px !important;
        z-index: 1050;
        max-height: 260px;
        overflow: auto;
        margin: 0;
        background: #fff;
        box-shadow: var(--shadow-md);
    }

    .client-list .collection-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 12px;
        cursor: pointer;
        color: var(--text) !important;
        line-height: 1.4;
    }

    .client-list .collection-item:hover {
        background: var(--accent-soft) !important;
    }

    .client-list .disp {
        margin-left: auto;
        font-size: 12px;
        color: var(--text-muted);
    }

    .client-info {
        font-size: 13px;
        color: var(--text-muted);
        margin: 0;
    }

    /* Código de barras: grande y bien visible */
    .barcode-box {
        margin-bottom: 14px;
    }

    .barcode-label {
        display: block;
        margin-bottom: 6px;
        font-size: 14px;
        font-weight: 600;
        color: var(--accent);
    }

    .barcode-box #barcode {
        flex: 1;
        height: 64px;
        margin: 0;
        padding: 0 18px;
        font-size: 1.7rem;
        letter-spacing: .5px;
        background: #fff;
        border: 2px solid var(--accent);
        border-radius: 8px;
        box-shadow: 0 0 0 4px var(--accent-soft);
        box-sizing: border-box;
        outline: none;
    }

    .barcode-box #barcode:focus {
        box-shadow: 0 0 0 5px var(--accent-soft), 0 2px 8px rgba(0, 0, 0, .12);
    }

    .barcode-box #barcode::placeholder {
        font-size: 1.1rem;
        letter-spacing: 0;
    }

    .barcode-box .btn-large {
        height: 64px;
        line-height: 64px;
        padding: 0 26px;
        font-size: 1rem;
    }

    /* Cliente en el pie */
    .pos-client {
        padding: 14px 20px 10px;
        border-top: 1px solid var(--border);
        background: #f8fafc;
    }

    .pos-client-row {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .pos-client-label {
        font-size: 15px;
        font-weight: 600;
        color: var(--accent);
        white-space: nowrap;
    }

    .pos-client-field {
        position: relative;
        flex: 1;
    }

    .pos-client-field #clientSearch {
        width: 100%;
        height: 48px;
        margin: 0;
        padding: 0 14px;
        font-size: 1.15rem;
        background: #fff;
        border: 2px solid var(--border);
        border-radius: 8px;
        box-sizing: border-box;
        outline: none;
    }

    .pos-client-field #clientSearch:focus {
        border-color: var(--accent);
    }

    .pos-client-clear {
        height: 48px;
        font-size: 1.4rem;
    }

    .pos-client-sub {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 24px;
        margin-top: 8px;
        min-height: 20px;
    }

    .pos-client-sub .client-info.hide {
        display: none;
    }

    .key-hint {
        opacity: .65;
        font-size: .85em;
        margin-left: 2px;
    }

    /* Pestañas de tickets (antes nav-tabs; NO usar .nav-link: es la clase del sidebar) */
    .card-header.tabs-header {
        padding: 10px 16px 0;
        background: #fff;
    }

    .ticket-tabs {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 4px;
        margin: 0;
    }

    .ticket-tab {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        border: 1px solid transparent;
        border-bottom: none;
        border-radius: 6px 6px 0 0;
        margin-bottom: -1px;
        color: var(--text-muted);
        cursor: pointer;
        white-space: nowrap;
    }

    .ticket-tab:hover {
        background: rgba(0, 0, 0, .04);
    }

    .ticket-tab.active {
        background: #fff;
        border-color: var(--border);
        color: var(--accent);
        font-weight: 500;
    }

    .ticket-tab small {
        color: var(--text-muted);
        font-weight: 400;
    }

    .tab-close {
        cursor: pointer;
        font-size: 18px;
        line-height: 1;
        color: var(--text-muted);
    }

    .tab-close:hover {
        color: var(--danger);
    }

    .ticket-tabs .tab-add {
        align-self: center;
        margin-left: 8px;
        margin-bottom: 6px;
    }

    /* Tabla del ticket */
    .pos-table th:first-child,
    .pos-table td:first-child {
        padding-left: 16px;
    }

    .pos-table th:last-child,
    .pos-table td:last-child {
        padding-right: 16px;
    }

    /* Tabla más grande y cómoda de leer (ticket y buscador) */
    #ticketTable,
    #searchModal .pos-table {
        font-size: 1.1rem;
    }

    #ticketTable th,
    #ticketTable td,
    #searchModal .pos-table th,
    #searchModal .pos-table td {
        padding-top: 14px;
        padding-bottom: 14px;
    }

    #ticketTable .qty-box input {
        height: 38px;
        font-size: 1.05rem;
    }

    #ticketTable .qty-unit {
        font-size: 13px;
    }

    #ticketTable .font-mono {
        font-size: 1rem;
    }

    .pos-table tr.row-warning td {
        background: #fff8e1;
    }

    .pos-table tr.row-active td {
        background: var(--accent-soft);
    }

    .qty-box {
        display: flex;
        border: 1px solid var(--border);
        border-radius: var(--radius);
        overflow: hidden;
        background: #fff;
    }

    .qty-box:focus-within {
        border-color: var(--accent);
    }

    .qty-box input {
        flex: 1;
        min-width: 0;
        border: none;
        outline: none;
        height: 30px;
        padding: 0 8px;
        text-align: right;
        background: transparent;
    }

    .qty-unit {
        display: flex;
        align-items: center;
        padding: 0 8px;
        font-size: 12px;
        color: var(--text-muted);
        background: #f5f5f5;
        border-left: 1px solid var(--border);
    }

    .empty-state {
        text-align: center;
        color: var(--text-muted);
        padding: 48px 16px;
    }

    .empty-state p {
        margin: 0 0 4px;
    }

    /* Pie con totales */
    .pos-footer {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 14px 20px;
        border-top: 1px solid var(--border);
        background: #fff;
    }

    .totals {
        display: flex;
        flex-wrap: wrap;
        gap: 28px;
    }

    .tot-label {
        font-size: 12px;
        color: var(--text-muted);
    }

    .tot-val {
        font-size: 1.25rem;
    }

    .tot-total {
        font-size: 1.5rem;
        font-weight: 700;
    }

    /* Última venta cobrada: separada de los totales del carrito */
    .tot-ultimo {
        padding-left: 28px;
        border-left: 1px solid var(--border);
    }

    /* Descuento general */
    .tot-desc .tot-val {
        color: var(--danger);
    }

    .desc-prev {
        margin-top: 8px;
        font-size: 14px;
        color: var(--text-muted);
        min-height: 20px;
    }

    .pay-print {
        margin-top: 14px;
    }

    /* Modal de cobro */
    .pay-total {
        font-size: 2.4rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .pay-quick {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .pay-result {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 16px;
    }

    .pay-result-val {
        font-size: 1.5rem;
        font-weight: 700;
    }

    .pay-footer {
        flex-direction: column;
        align-items: stretch !important;
    }

    .key-help {
        font-size: 12px;
        color: var(--text-muted);
        text-align: center;
        margin-top: 6px;
    }

    /* Modal de cantidad */
    .qty-name {
        text-align: center;
        font-size: 1.25rem;
        font-weight: 600;
    }

    .qty-meta {
        text-align: center;
        font-size: 12px;
        color: var(--text-muted);
        margin-bottom: 8px;
    }

    .qty-modal input {
        text-align: right;
    }

    /* Modal de búsqueda: buscador fijo arriba al hacer scroll */
    .search-sticky {
        position: sticky;
        top: -24px;
        background: #fff;
        z-index: 2;
        padding-top: 4px;
    }

    #searchBody tr {
        cursor: pointer;
    }

    /* ═══ Pantalla 2 de ventas: mosaicos + carrito a la derecha ═══ */
    .v2-wrap {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(380px, 1fr);
        gap: 14px;
        align-items: start;
    }

    .v2-wrap>.card {
        margin: 0;
    }

    .v2-right {
        position: sticky;
        top: 8px;
    }

    .v2-searchbar {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
        flex-wrap: wrap;
    }

    .v2-search {
        position: relative;
        flex: 1;
        min-width: 220px;
    }

    .v2-search i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
    }

    .v2-search #barcode {
        width: 100%;
        height: 46px;
        margin: 0;
        padding: 0 14px 0 38px;
        font-size: 1.1rem;
        background: #fff;
        border: 2px solid var(--border);
        border-radius: 8px;
        box-sizing: border-box;
        outline: none;
    }

    .v2-search #barcode:focus {
        border-color: var(--accent);
        box-shadow: 0 0 0 3px var(--accent-soft);
    }

    .v2-cats {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 12px;
    }

    .v2-cat {
        padding: 7px 14px;
        border: 1px solid var(--border);
        border-radius: 6px;
        background: #f8fafc;
        cursor: pointer;
        font-size: 13px;
        text-transform: uppercase;
        color: var(--text);
        user-select: none;
    }

    .v2-cat:hover {
        background: var(--accent-soft);
    }

    .v2-cat.active {
        background: var(--accent);
        border-color: var(--accent);
        color: #fff;
    }

    .v2-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 10px;
        max-height: calc(100vh - 230px);
        overflow-y: auto;
        padding: 2px 4px 8px 2px;
    }

    .v2-tile {
        position: relative;
        display: flex;
        flex-direction: column;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 8px;
        cursor: pointer;
        overflow: hidden;
        user-select: none;
        transition: box-shadow .12s, transform .05s;
    }

    /* Primer mosaico: crear producto */
    .v2-new {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 160px;
        border: 2px dashed #90a4ae;
        border-radius: 8px;
        background: #fff;
        color: #455a64;
        cursor: pointer;
        user-select: none;
        font-weight: 600;
        font-size: .9rem;
        transition: background .12s, border-color .12s;
    }

    .v2-new:hover {
        background: #e3f2fd;
        border-color: #1976d2;
        color: #1976d2;
    }

    .v2-new i {
        font-size: 1.8rem;
        line-height: 1;
    }

    .v2-tile:hover {
        box-shadow: 0 3px 10px rgba(0, 0, 0, .15);
    }

    .v2-tile:active {
        transform: scale(.98);
    }

    .v2-tile.agotado {
        opacity: .5;
    }

    .v2-tile .v2-img {
        height: 110px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f5f6f8;
    }

    .v2-tile .v2-img img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .v2-tile .v2-img .v2-ph {
        font-size: 2.2rem;
        font-weight: 700;
        color: #c5cad3;
    }

    .v2-tile .v2-info {
        padding: 6px 8px 8px;
        display: flex;
        flex-direction: column;
        gap: 2px;
        flex: 1;
    }

    .v2-tile .v2-name {
        font-size: 12.5px;
        line-height: 1.25;
        height: 31px;
        overflow: hidden;
        color: var(--text);
    }

    .v2-tile .v2-meta {
        display: flex;
        justify-content: space-between;
        font-size: 11px;
        color: var(--text-muted);
    }

    .v2-tile .v2-price {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--accent);
    }

    .v2-tile .v2-badge {
        position: absolute;
        top: 6px;
        right: 6px;
        min-width: 24px;
        height: 24px;
        padding: 0 6px;
        border-radius: 12px;
        background: #e53935;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        line-height: 24px;
        text-align: center;
    }

    .v2-tile .v2-badge.hide {
        display: none;
    }

    .v2-tile .v2-promo {
        position: absolute;
        top: 6px;
        left: 6px;
        padding: 1px 6px;
        border-radius: 4px;
        background: #43a047;
        color: #fff;
        font-size: 10px;
    }

    /* Carrito más angosto: se ocultan #, código y categoría */
    .v2-right #ticketTable th:nth-child(1),
    .v2-right #ticketTable td:nth-child(1),
    .v2-right #ticketTable th:nth-child(2),
    .v2-right #ticketTable td:nth-child(2),
    .v2-right #ticketTable th:nth-child(4),
    .v2-right #ticketTable td:nth-child(4) {
        display: none;
    }

    .v2-right #ticketTable {
        font-size: .95rem;
    }

    .v2-right #ticketTable {
        width: 100%;
    }

    .v2-right #ticketTable td:nth-child(3) {
        min-width: 140px;
    }

    .v2-right #ticketTable td:nth-child(5),
    .v2-right #ticketTable td:nth-child(7) {
        white-space: nowrap;
    }

    .v2-right #ticketTable th:nth-child(6) {
        width: 130px !important;
    }

    .v2-right .table-wrap {
        max-height: calc(100vh - 470px);
        min-height: 120px;
        overflow-y: auto;
    }

    .v2-right .pos-footer {
        flex-direction: column;
        align-items: stretch;
        gap: 10px;
    }

    .v2-right .totals {
        flex-wrap: wrap;
        gap: 8px 18px;
    }

    .v2-right .pos-footer .btn-large {
        height: 46px;
        line-height: 46px;
        padding: 0 14px;
        font-size: .9rem;
        flex: 1;
    }

    .v2-right .pos-footer .d-flex {
        width: 100%;
    }

    @media (max-width: 1000px) {
        .v2-wrap {
            grid-template-columns: 1fr;
        }

        .v2-right {
            position: static;
        }

        .v2-grid {
            max-height: 60vh;
        }
    }
</style>


<div class="v2-wrap">
    <!-- IZQUIERDA: mosaicos de productos -->
    <section class="card v2-left">
        <div class="card-content">
            <div class="v2-searchbar">
                <div class="v2-search">
                    <i class="fas fa-search"></i>
                    <input id="barcode" type="text" class="browser-default" autocomplete="off"
                        placeholder="Buscar producto o escanear código y presionar Enter">
                </div>
                <button class="btn-flat btn-sm btn-outline waves-effect" onclick="openSearch()" title="Búsqueda en lista">
                    <i class="fas fa-list"></i> Lista <span class="key-hint">(F10)</span>
                </button>
                <button class="btn-flat btn-sm btn-outline-red waves-effect waves-red" onclick="cancelTicket()">
                    <i class="fas fa-ban"></i> Cancelar todo <span class="key-hint">(F5)</span>
                </button>
            </div>
            <div class="v2-cats" id="catBar"></div>
            <div class="v2-grid" id="tileGrid"></div>
            <div id="tileEmpty" class="empty-state hide">
                <p>No hay productos que coincidan.</p>
            </div>
        </div>
    </section>
    <!-- DERECHA: carritos (tickets) -->
    <section class="card v2-right">
        <div class="card-header tabs-header">
            <div class="ticket-tabs" id="tabsHolder"></div>
        </div>

        <div class="table-wrap">
            <table class="table table-hover table-sm pos-table mb-0" id="ticketTable">
                <thead class="thead-light">
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Código de barras</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th class="text-end">Precio</th>
                        <th class="text-center" style="width:200px;">Cantidad</th>
                        <th class="text-end">Importe</th>
                        <th style="width:50px;"></th>
                    </tr>
                </thead>
                <tbody id="ticketBody"></tbody>
            </table>
        </div>
        <div id="emptyState" class="empty-state">
            <p>El carrito está vacío.</p>
            <small>Escanee un código de barras para agregar productos.</small>
        </div>

        <!-- Cliente (en el pie, junto a los totales y al botón Cobrar) -->
        <div class="pos-client">
            <div class="pos-client-row">
                <label for="clientSearch" class="pos-client-label"><i class="fas fa-user"></i> Cliente</label>
                <div class="pos-client-field">
                    <input id="clientSearch" type="text" class="browser-default" autocomplete="off"
                        placeholder="Consumidor Final — escriba nombre o identificación para buscar">
                    <div id="clientList" class="collection client-list hide"></div>
                </div>
                <button class="btn-flat btn-outline waves-effect pos-client-clear" type="button" onclick="clearCliente()"
                    title="Volver a Consumidor Final">&times;</button>
            </div>
            <div class="pos-client-sub">
                <div id="clientInfo" class="client-info"></div>
                <div id="mayRow" class="client-info hide">
                    <div class="switch">
                        <label>
                            Precio normal
                            <input type="checkbox" id="chkMayorista" checked>
                            <span class="lever"></span>
                            Precio mayorista
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="pos-footer">
            <div class="totals">
                <div>
                    <div class="tot-label">Artículos</div>
                    <div class="tot-val fw-semibold" id="artVal">0</div>
                </div>
                <div>
                    <div class="tot-label">Subtotal</div>
                    <div class="tot-val" id="subVal">L 0.00</div>
                </div>
                <div id="descBox" class="tot-desc hide">
                    <div class="tot-label">Descuento</div>
                    <div class="tot-val" id="descVal">-L 0.00</div>
                </div>
                <div>
                    <div class="tot-label">ISV</div>
                    <div class="tot-val" id="isvVal">L 0.00</div>
                </div>
                <div>
                    <div class="tot-label">Total</div>
                    <div class="tot-total" id="totalVal">L 0.00</div>
                </div>
                <div class="tot-ultimo">
                    <div class="tot-label">Pagó con</div>
                    <div class="tot-val fw-semibold" id="pagoConVal">L 0.00</div>
                </div>
                <div>
                    <div class="tot-label">Último cambio</div>
                    <div class="tot-val fw-semibold" id="cambioVal">L 0.00</div>
                </div>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <button class="btn btn-large orange darken-2 waves-effect waves-light" id="descBtn" onclick="openDesc()">
                    <i class="fas fa-percent"></i> Descuento <span class="key-hint">(F7)</span>
                </button>
                <button class="btn btn-large blue-grey darken-1 waves-effect waves-light" id="cotBtn" onclick="openCot()">
                    <i class="bi bi-file-earmark-text"></i> Cotizar <span class="key-hint">(F8)</span>
                </button>
                <button class="btn btn-large green darken-1 waves-effect waves-light" id="chargeBtn" onclick="openPay()">
                    <i class="fas fa-cash-register"></i> Cobrar <span class="key-hint">(F9)</span>
                </button>
            </div>
        </div>
    </section>
</div>

<!-- ═══ Modal: Crear producto / servicio rápido ═══ -->
<div id="newProdModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Crear producto</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>
        <div class="alert-box alert-danger d-none" id="npError"></div>
        <div id="npAviso" style="background:#fff8e1;border-left:4px solid #f9a825;color:#5d4037;padding:8px 12px;border-radius:4px;font-size:.85rem;margin-bottom:10px;">
            <strong><i class="bi bi-exclamation-triangle"></i> Solo para emergencias.</strong>
            Lo ideal es registrar el producto con una <strong>compra</strong> (Compras → Órdenes de compra) o desde Productos, para que queden el costo, el proveedor y el inventario completos.
        </div>
        <div class="seg-group mb-2" id="npTipo">
            <button type="button" class="seg-btn active" data-tipo="P">Producto</button>
            <button type="button" class="seg-btn" data-tipo="S">Servicio (sin stock)</button>
        </div>
        <div class="input-field">
            <input id="npNombre" type="text" maxlength="150" autocomplete="off">
            <label for="npNombre">Nombre *</label>
        </div>
        <div class="row mb-0">
            <div class="input-field col s6">
                <input id="npPrecio" type="number" min="0" step="0.01" autocomplete="off">
                <label for="npPrecio">Precio de venta *</label>
            </div>
            <div class="input-field col s6" id="npCostoBox">
                <input id="npCosto" type="number" min="0" step="0.01" autocomplete="off">
                <label for="npCosto">Precio de compra</label>
            </div>
        </div>
        <div class="row mb-0">
            <div class="input-field col s6" id="npStockBox">
                <input id="npStock" type="number" min="0" step="any" value="0" autocomplete="off">
                <label for="npStock" class="active">Existencia inicial</label>
            </div>
            <div class="input-field col s6">
                <input id="npCodigo" type="text" maxlength="50" autocomplete="off">
                <label for="npCodigo">Código (opcional)</label>
            </div>
        </div>
        <div class="select-field mb-2">
            <label for="npCategoria">Categoría *</label>
            <select id="npCategoria" class="browser-default"></select>
        </div>
        <label>
            <input type="checkbox" id="npExento">
            <span>Exento de ISV</span>
        </label>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="npGuardar">Crear</button>
    </div>
</div>

<!-- ═══ Modal: Descuento general ═══ -->
<div id="descModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Descuento general</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>
        <div class="tot-label">Subtotal de la venta (antes de ISV)</div>
        <div class="pay-total" id="descSubtotal">L 0.00</div>

        <div class="seg-group my-3" id="descTabs">
            <button type="button" class="seg-btn active" data-tipo="P" onclick="setDescTipo('P')">Porcentaje (%)</button>
            <button type="button" class="seg-btn" data-tipo="M" onclick="setDescTipo('M')">Monto (L)</button>
        </div>

        <div class="input-field input-lg mb-0">
            <input id="descValor" type="number" min="0" step="0.01" placeholder="0" oninput="previewDesc()">
            <label for="descValor" class="active" id="descLabel">Porcentaje de descuento</label>
        </div>
        <div class="desc-prev" id="descPrev"></div>
        <p class="form-hint">Se aplica al subtotal y el ISV se recalcula proporcionalmente.</p>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat btn-outline-red waves-effect" id="descQuitarBtn" onclick="quitarDesc()">Quitar descuento</button>
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn orange darken-2 waves-effect waves-light" onclick="aplicarDesc()">Aplicar</button>
    </div>
</div>

<!-- ═══ Modal: Guardar cotización ═══ -->
<div id="cotModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Guardar cotización</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>
        <p class="mb-2" id="cotResumen"></p>
        <div class="input-field" id="cotNombreBox">
            <input type="text" id="cotNombre" maxlength="100" autocomplete="off">
            <label for="cotNombre">Nombre del cliente (opcional)</label>
        </div>
        <div class="input-field">
            <input type="number" id="cotDias" min="1" max="365" step="1" value="15">
            <label for="cotDias" class="active">Válida por (días)</label>
        </div>
        <div class="input-field">
            <input type="text" id="cotObs" maxlength="250" autocomplete="off">
            <label for="cotObs">Observaciones (opcional)</label>
        </div>
        <p class="form-hint">No descuenta inventario ni registra dinero en caja.</p>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" id="cotGuardarBtn" onclick="guardarCot()">Guardar cotización</button>
    </div>
</div>

<!-- ═══ Modal: Cobrar ═══ -->
<div id="payModal" class="modal modal-sm">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Cobrar venta</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>

        <div class="tot-label">Total a cobrar</div>
        <div class="pay-total" id="payTotal">L 0.00</div>
        <div class="tot-label mb-3" id="payCliente">Consumidor Final</div>

        <!-- Selector de método (reemplaza btn-group) -->
        <div class="seg-group mb-3" id="payTabs">
            <button type="button" class="seg-btn active" data-mode="efectivo" onclick="setPayMode('efectivo')">Efectivo</button>
            <button type="button" class="seg-btn" data-mode="tarjeta" onclick="setPayMode('tarjeta')">Tarjeta</button>
            <button type="button" class="seg-btn" data-mode="transferencia" onclick="setPayMode('transferencia')">Transferencia</button>
            <button type="button" class="seg-btn" id="btnCredito" data-mode="credito" onclick="setPayMode('credito')">Crédito</button>
            <button type="button" class="seg-btn" data-mode="mixto" onclick="setPayMode('mixto')">Mixto</button>
        </div>

        <div id="payPanel-efectivo">
            <div class="input-field input-lg mb-2">
                <input id="cashInput" type="number" min="0" step="0.01" placeholder="0.00" oninput="updatePay()">
                <label for="cashInput" class="active">Efectivo recibido (vacío = exacto)</label>
            </div>
            <div class="pay-quick">
                <button type="button" class="btn-flat btn-sm btn-outline" onclick="quickCash(null)">Exacto</button>
                <button type="button" class="btn-flat btn-sm btn-outline" onclick="quickCash(100)">L 100</button>
                <button type="button" class="btn-flat btn-sm btn-outline" onclick="quickCash(200)">L 200</button>
                <button type="button" class="btn-flat btn-sm btn-outline" onclick="quickCash(500)">L 500</button>
                <button type="button" class="btn-flat btn-sm btn-outline" onclick="quickCash(1000)">L 1,000</button>
            </div>
        </div>

        <div id="payPanel-tarjeta" class="hide">
            <div class="alert-box alert-light mb-0">Se cobrará el total con tarjeta.</div>
        </div>

        <div id="payPanel-transferencia" class="hide">
            <div class="alert-box alert-light mb-0">Se cobrará el total por transferencia.</div>
        </div>

        <div id="payPanel-mixto" class="hide">
            <div class="alert-box alert-light mb-2">Pague con varias formas (ej. efectivo + tarjeta). El cambio sale solo del efectivo.</div>
            <div id="mixLines"></div>
            <button type="button" class="btn-flat btn-sm btn-outline" onclick="mixAgregar()">+ Agregar forma de pago</button>
        </div>

        <div id="payPanel-credito" class="hide">
            <div class="alert-box alert-light mb-2" id="creditInfo"></div>
            <div class="input-field">
                <input id="creditDue" type="date">
                <label for="creditDue" class="active">Fecha de vencimiento (opcional)</label>
            </div>
        </div>

        <div id="payResult" class="pay-result">
            <span class="text-muted" id="payResultLabel">Cambio</span>
            <span class="pay-result-val text-success" id="payResultVal">L 0.00</span>
        </div>

        <div class="pay-print">
            <label>
                <input type="checkbox" id="chkImprimir">
                <span>Imprimir factura</span>
            </label>
        </div>
    </div>
    <div class="modal-footer pay-footer">
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn-flat btn-outline waves-effect modal-close">Cancelar (Esc)</button>
            <button type="button" class="btn green darken-1 waves-effect waves-light" id="payConfirmBtn" onclick="confirmPay()">Cobrar (Enter)</button>
        </div>
        <div class="key-help">F1 Efectivo &middot; F2 Tarjeta &middot; F3 Transferencia &middot; F4 Crédito &middot; F6 Mixto</div>
    </div>
</div>

<!-- ═══ Modal: Buscar producto (modal-fixed-footer = scroll interno, antes modal-dialog-scrollable) ═══ -->
<div id="searchModal" class="modal modal-lg modal-fixed-footer">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Buscar producto</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>
        <div class="search-sticky">
            <div class="input-field mt-0">
                <i class="fas fa-search prefix"></i>
                <input id="searchInput" type="text" autocomplete="off" placeholder="Nombre, código o categoría" oninput="renderSearch()">
                <label for="searchInput" class="active">Buscar</label>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table table-hover table-sm pos-table mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Código</th>
                        <th>Descripción</th>
                        <th>Categoría</th>
                        <th>Unidad</th>
                        <th class="text-end">Precio</th>
                        <th class="text-end">Existencia</th>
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

<!-- ═══ Modal: Cantidad (productos a granel) ═══ -->
<div id="qtyModal" class="modal modal-sm qty-modal">
    <div class="modal-content">
        <div class="modal-head">
            <h5 class="modal-title">Cantidad del producto</h5>
            <a href="#!" class="modal-close modal-x" aria-label="Cerrar">&times;</a>
        </div>

        <div class="qty-name" id="mName"></div>
        <div class="qty-meta">
            <span id="mCategory"></span> &middot; Existencia: <span id="mStock"></span>
        </div>

        <div class="row mb-0">
            <div class="input-field input-lg col s6">
                <input id="mQty" type="number" min="0" step="0.001" class="qty-input" oninput="modalFromQty()">
                <label for="mQty" class="active">Cantidad (<span id="mUnit"></span>)</label>
            </div>
            <div class="input-field input-lg col s6">
                <input id="mAmount" type="number" min="0" step="0.01" class="qty-input" oninput="modalFromAmount()">
                <label for="mAmount" class="active">Importe actual (L)</label>
            </div>
        </div>

        <div class="text-center">
            <span class="text-muted">Precio unitario:</span>
            <strong class="tot-val" id="mPrice"></strong>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn-flat btn-outline waves-effect modal-close">Cancelar</button>
        <button type="button" class="btn waves-effect waves-light" onclick="acceptQtyModal()">Aceptar</button>
    </div>
</div>

<!-- El toast de Bootstrap ya no hace falta: M.toast() crea su propio contenedor -->

<script>
    <?php readfile(__DIR__ . '/ventas_persistencia.js'); ?>
</script>
<script>
    window.__moduleInit = function() {
        /* ---- Bloqueo: sin caja abierta no se puede vender ---- */
        (function() {
            const raiz = document.querySelector('.v2-wrap, .pos-wrap');
            if (!raiz) return;
            const aviso = document.createElement('div');
            aviso.style.cssText = 'display:none;max-width:560px;margin:60px auto;padding:36px 28px;text-align:center;background:#fff;border-radius:10px;box-shadow:0 2px 12px rgba(0,0,0,.12)';
            aviso.innerHTML = '<i class="fas fa-lock" style="font-size:3rem;color:#e53935"></i>' +
                '<h5 style="margin:16px 0 8px">Ventas bloqueadas</h5>' +
                '<p id="avisoCajaTxt" style="color:#666;margin:0"></p>';
            raiz.parentNode.insertBefore(aviso, raiz);

            function revisar() {
                $.getJSON('../../controllers/CajaController.php', {
                    action: 'estado'
                }).done(function(r) {
                    const abierta = r && r.abierta === true;
                    raiz.style.display = abierta ? '' : 'none';
                    aviso.style.display = abierta ? 'none' : 'block';
                    if (!abierta) {
                        document.getElementById('avisoCajaTxt').textContent = r && r.requiereCaja === false ?
                            'Este usuario no trabaja con caja, por lo que no puede realizar ventas. Inicie sesión con un usuario cajero.' :
                            'Debe abrir la caja para poder vender.';
                    }
                });
            }
            revisar();
            $(document).on('caja:cambio', revisar);
        })();
        const API = '../../controllers/ProductoController.php';

        const API_PRODUCTO = '../../controllers/ProductoController.php';
        const API_VENTA = '../../controllers/VentaController.php';
        const API_CLIENTE = '../../controllers/ClienteController.php';
        const API_COT = '../../controllers/CotizacionController.php';
        // Solo Administrador y Jefe (el servidor también lo valida)
        const PUEDE_CREAR = <?= json_encode(in_array($_SESSION['rol'] ?? '', ['Administrador', 'Jefe'], true)) ?>;

        let PRODUCTS = [];
        let BASE_STOCK = {}; // IdProducto -> stock en unidad base
        let ISV_PCT = 0;
        let METODOS = {}; // efectivo|tarjeta|transferencia -> IdMetodoPago
        let cobrando = false;

        // Última venta cobrada (se conserva al cambiar de módulo y volver, mientras dure la pestaña)
        let ultimoPago = {
            pagoCon: 0,
            cambio: 0
        };
        try {
            const g = JSON.parse(sessionStorage.getItem('pos_ultimo_pago') || 'null');
            if (g && isFinite(g.pagoCon) && isFinite(g.cambio)) ultimoPago = g;
        } catch (e) {}

        function pintarUltimoPago() {
            document.getElementById('pagoConVal').textContent = money(ultimoPago.pagoCon);
            document.getElementById('cambioVal').textContent = money(ultimoPago.cambio);
        }

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const round2 = x => Math.round((x + Number.EPSILON) * 100) / 100;
        const qtyTxt = n => Number.isInteger(n) ? String(n) : String(parseFloat(n.toFixed(3)));
        const keyDe = p => p.idProducto + '-' + (p.idPresentacion || 0);
        const focusBarcode = () => {
            const b = document.getElementById('barcode');
            if (b) b.focus();
        };

        function loadInicio() {
            $.getJSON(API_VENTA, {
                action: 'inicio'
            }, function(r) {
                if (!r.success) {
                    showToast(r.error || 'No se pudo cargar la configuración');
                    return;
                }
                ISV_PCT = parseFloat(r.porcentajeISV) || 0;
                METODOS = {};
                r.metodosPago.forEach(m => {
                    METODOS[String(m.Nombre).toLowerCase()] = parseInt(m.IdMetodoPago);
                });
                renderAll();
            }).fail(xhr => showToast((xhr.responseJSON && xhr.responseJSON.error) || 'Error al cargar la configuración'));
        }

        function loadProducts() {
            $.ajax({
                url: API_PRODUCTO,
                type: 'POST',
                data: {
                    action: 'ventas_producto'
                },
                dataType: 'json',
                success: function(json) {
                    if (!Array.isArray(json)) {
                        showToast((json && json.error) || 'No se pudieron cargar los productos');
                        return;
                    }
                    PRODUCTS = json.map(function(p) {
                        const unit = p.unit || 'Unidad';
                        const pres = p.IdPresentacion ? parseInt(p.IdPresentacion) : null;
                        return {
                            idProducto: parseInt(p.IdProducto),
                            idPresentacion: pres,
                            code: String(p.code ?? ''),
                            name: p.name,
                            category: p.category || '',
                            unit: unit, // en las presentaciones ya viene su nombre real (Caja, Rollo, Bobina…)
                            price: Number(p.price),
                            priceMay: Number(p.priceMay) || 0,
                            promoQty: Number(p.promoQty) || 0,
                            promoPrice: Number(p.promoPrice) || 0,
                            stock: Number(p.stock),
                            service: parseInt(p.service) === 1, // servicio: no lleva inventario
                            image: p.image || '',
                            factor: Number(p.factor) || 1,
                            isv: parseInt(p.aplicaISV) === 1,
                            bulk: !pres && parseInt(p.decimals) === 1 // unidad marcada "se vende por fracción"
                        };
                    });
                    BASE_STOCK = {};
                    PRODUCTS.filter(p => !p.idPresentacion).forEach(p => BASE_STOCK[p.idProducto] = p.stock);

                    // Los tickets abiertos se actualizan con el stock/precio real
                    tickets.forEach(t => t.items.forEach(i => {
                        const p = PRODUCTS.find(x => keyDe(x) === i.key);
                        if (p) Object.assign(i, {
                            price: p.price,
                            priceMay: p.priceMay,
                            promoQty: p.promoQty,
                            promoPrice: p.promoPrice,
                            stock: p.stock,
                            isv: p.isv
                        });
                    }));
                    renderCats();
                    renderTiles();
                    renderAll();
                    cargarCotizacionPendiente();
                },
                error: function(xhr) {
                    console.error(xhr.status, xhr.responseText);
                    showToast('No se pudieron cargar los productos');
                }
            });
        }

        // Unidades base que consume un ticket de un producto (cajas x factor + sueltas)
        function consumoBase(t, idProducto, exceptoKey) {
            return t.items.filter(i => i.idProducto === idProducto && i.key !== exceptoKey)
                .reduce((s, i) => s + i.qty * i.factor, 0);
        }

        // Máximo vendible de esta línea según el stock compartido caja/unidad
        function maxQty(t, idProducto, idPresentacion, factor, exceptoKey) {
            const libre = (BASE_STOCK[idProducto] ?? 0) - consumoBase(t, idProducto, exceptoKey);
            const max = libre / factor;
            return idPresentacion ? Math.floor(max + 1e-9) : Math.floor(max * 1000 + 1e-9) / 1000;
        }

        let tickets = [{
            id: 1,
            label: "Ticket 1",
            items: [],
            cliente: null,
            usarMayorista: false
        }];
        let activeTicketId = 1;
        let nextTicketId = 2;
        // Los tickets se guardan en localStorage (ventas_persistencia.js) y se recuperan al volver
        VentasPersist.conectar({
            clave: <?= (int) ($_SESSION['IdUsuario'] ?? 0) ?>,
            vivo: () => !!document.getElementById('tabsHolder'),
            get: () => ({
                tickets,
                activeTicketId,
                nextTicketId
            }),
            set: s => {
                tickets = s.tickets;
                activeTicketId = s.activeTicketId;
                nextTicketId = s.nextTicketId;
            }
        });

        function activeTicket() {
            return tickets.find(t => t.id === activeTicketId);
        }

        function itemCount(t) {
            return t.items.reduce((a, i) => a + (i.bulk ? 1 : i.qty), 0);
        }

        // Antes: bootstrap.Toast. Se cierra el anterior para que no se apilen (igual que el toast único).
        function showToast(msg) {
            M.Toast.dismissAll();
            M.toast({
                html: esc(msg),
                displayLength: 1800,
                classes: 'toast-dark'
            });
        }

        function renderTabs() {
            const holder = document.getElementById('tabsHolder');
            holder.innerHTML = "";
            tickets.forEach(t => {
                const totalItems = itemCount(t);
                const totalMoney = ticketTotals(t).total;
                const a = document.createElement('a');
                a.href = '#';
                a.className = 'ticket-tab' + (t.id === activeTicketId ? ' active' : '');
                a.onclick = e => {
                    e.preventDefault();
                    switchTicket(t.id);
                };
                a.innerHTML =
                    `<span>${t.label} <small>${qtyTxt(totalItems)} art. · L ${totalMoney.toFixed(2)}</small></span>` +
                    (tickets.length > 1 ? `<span class="tab-close" onclick="closeTicket(event, ${t.id})" title="Cerrar ticket">&times;</span>` : '');
                holder.appendChild(a);
            });
            const add = document.createElement('button');
            add.type = 'button';
            add.className = 'btn-flat btn-sm btn-outline-blue tab-add';
            add.textContent = '+ Nuevo ticket';
            add.onclick = newTicket;
            holder.appendChild(add);
        }

        function newTicket() {
            const id = nextTicketId++;
            tickets.push({
                id,
                label: `Ticket ${id}`,
                items: [],
                cliente: null,
                usarMayorista: false
            });
            activeTicketId = id;
            renderAll();
            showToast('Nuevo ticket creado');
        }

        function switchTicket(id) {
            activeTicketId = id;
            renderAll();
        }

        function closeTicket(evt, id) {
            evt.preventDefault();
            evt.stopPropagation();
            if (tickets.length === 1) return;
            tickets = tickets.filter(t => t.id !== id);
            if (activeTicketId === id) {
                activeTicketId = tickets[0].id;
            }
            renderAll();
        }

        function renderTable() {
            const t = activeTicket();
            const body = document.getElementById('ticketBody');
            const empty = document.getElementById('emptyState');
            const table = document.getElementById('ticketTable');
            body.innerHTML = "";

            if (t.items.length === 0) {
                empty.classList.remove('hide');
                table.classList.add('hide');
                return;
            }
            empty.classList.add('hide');
            table.classList.remove('hide');

            t.items.forEach((item, idx) => {
                const tr = document.createElement('tr');
                if (item.qty <= 0) tr.className = 'row-warning';
                tr.innerHTML = `
                        <td>${idx + 1}</td>
                        <td class="font-mono text-muted">${esc(item.code)}</td>
                        <td>${esc(item.name)}${item.idPresentacion ? ` <small class="text-muted">(${qtyTxt(item.factor)} und)</small>` : ''}</td>
                        <td class="text-muted">${esc(item.category)}</td>
                        <td class="text-end">L ${pv(item, t).toFixed(2)}${pv(item, t) !== item.price ? ' <span class="chip chip-sm chip-warning" title="Precio mayorista">May.</span>' : ''}</td>
                        <td>
                            <div class="qty-box">
                                <input type="number" class="browser-default qty-input" min="0"
                                    step="${item.bulk ? '0.001' : '1'}" placeholder="0.00"
                                    value="${item.qty > 0 ? item.qty : ''}"
                                    onchange="setQty(${idx}, this.value)"
                                    onkeydown="if(event.key==='Enter'){this.blur();document.getElementById('barcode').focus();}">
                                <span class="qty-unit">${esc(item.unit)}</span>
                            </div>
                        </td>
                        <td class="text-end fw-semibold">L ${lineSub(item, t).toFixed(2)}${lineSub(item, t) < round2(item.qty * pv(item, t)) ? ' <span class="chip chip-sm chip-success" title="Promoción: ' + qtyTxt(item.promoQty) + ' por L ' + item.promoPrice.toFixed(2) + '">Promo</span>' : ''}</td>
                        <td class="text-end">
                            <button class="btn-flat btn-xs btn-outline-red" onclick="removeRow(${idx})" title="Quitar">&times;</button>
                        </td>`;
                body.appendChild(tr);
            });
        }

        function money(n) {
            return 'L ' + (n < 0 ? '-' : '') + Math.abs(n).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // El cliente es mayorista Y el cajero dejó activado el interruptor de este ticket.
        function aplicaMayorista(t) {
            return !!(t.cliente && t.cliente.mayorista && t.usarMayorista);
        }

        // Precio que se cobra: el mayorista si aplica en el ticket y el artículo lo tiene.
        // (El precio real lo decide la base al cobrar; esto es solo para mostrarlo.)
        function pv(x, t = activeTicket()) {
            return (aplicaMayorista(t) && x.priceMay > 0) ? x.priceMay : x.price;
        }

        // Subtotal de una línea con la promoción de paquete (ej. 3 por L 20): por cada grupo completo se cobra el
        // precio del paquete y lo que sobra a precio normal. Solo cuenta si resulta más barato (con precio
        // mayorista gana el menor). La base repite este mismo cálculo al cobrar.
        function lineSub(i, t = activeTicket()) {
            const u = pv(i, t);
            const base = round2(i.qty * u);
            if (i.promoQty > 0 && i.promoPrice > 0) {
                const paq = Math.floor(i.qty / i.promoQty + 1e-9);
                if (paq >= 1) {
                    const pr = round2(paq * i.promoPrice + (i.qty - paq * i.promoQty) * u);
                    if (pr < base) return pr;
                }
            }
            return base;
        }

        // Monto del descuento general (L) sobre un subtotal bruto; 0 si no aplica o no es válido
        function montoDesc(t, bruto) {
            const d = t.descuento;
            if (!d || !(d.valor > 0) || !(bruto > 0)) return 0;
            const m = d.tipo === 'P' ? round2(bruto * d.valor / 100) : round2(d.valor);
            return (m > 0 && m < bruto) ? m : 0;
        }

        // Mismo cálculo que hace la base: el descuento se reparte por línea (proporcional) y el ISV
        // se recalcula por línea; los centavos de redondeo van a la última línea.
        function ticketTotals(t) {
            const lineas = t.items.map(i => {
                const s = lineSub(i, t);
                return {
                    id: i.idProducto,
                    pr: i.idPresentacion || 0,
                    s,
                    i: i.isv ? round2(s * ISV_PCT / 100) : 0
                };
            }).sort((a, b) => (a.id - b.id) || (a.pr - b.pr));
            const bruto = round2(lineas.reduce((a, l) => a + l.s, 0));
            const desc = montoDesc(t, bruto);
            let isv = 0,
                neto = 0;
            if (desc > 0) {
                let rep = 0;
                lineas.forEach(l => {
                    l.d = round2(l.s * desc / bruto);
                    rep += l.d;
                });
                const resto = round2(desc - rep);
                if (resto !== 0) lineas[lineas.length - 1].d = round2(lineas[lineas.length - 1].d + resto);
                lineas.forEach(l => {
                    const ns = round2(l.s - l.d);
                    isv += round2(l.i * ns / l.s);
                    neto += ns;
                });
                neto = round2(neto);
            } else {
                neto = bruto;
                isv = lineas.reduce((a, l) => a + l.i, 0);
            }
            isv = round2(isv);
            return {
                sub: bruto,
                desc,
                isv,
                total: round2(neto + isv)
            };
        }

        function ticketTotal(t) {
            return ticketTotals(t).total;
        }

        function recalc() {
            const t = activeTicket();
            if (t.descuento && montoDesc(t, ticketTotals({
                    ...t,
                    descuento: null
                }).sub) === 0) {
                t.descuento = null; // el carrito cambió y el descuento ya no es válido
                showToast('Se quitó el descuento: ya no aplica al total actual');
            }
            const tt = ticketTotals(t);
            document.getElementById('subVal').textContent = money(tt.sub);
            document.getElementById('descBox').classList.toggle('hide', !(tt.desc > 0));
            document.getElementById('descVal').textContent = '-' + money(tt.desc);
            document.getElementById('isvVal').textContent = money(tt.isv);
            document.getElementById('totalVal').textContent = money(tt.total);
            document.getElementById('artVal').textContent = itemCount(t);
            document.getElementById('chargeBtn').disabled = cobrando || t.items.length === 0 || t.items.some(i => i.qty <= 0);
            renderTabs();
        }

        function addByBarcode() {
            const input = document.getElementById('barcode');
            const raw = input.value.trim();
            if (!raw) return;

            const product = PRODUCTS.find(p => p.code !== '' && p.code === raw) ||
                PRODUCTS.find(p => p.name.toLowerCase().includes(raw.toLowerCase()));

            input.value = "";
            if (!product) {
                showToast('Producto no encontrado: ' + raw);
                input.focus();
                return;
            }
            addProduct(product);
        }

        function nuevaLinea(p, qty) {
            return {
                key: keyDe(p),
                idProducto: p.idProducto,
                idPresentacion: p.idPresentacion,
                factor: p.factor,
                code: p.code,
                name: p.name,
                category: p.category,
                unit: p.unit,
                bulk: p.bulk,
                price: p.price,
                priceMay: p.priceMay,
                promoQty: p.promoQty,
                promoPrice: p.promoPrice,
                stock: p.stock,
                isv: p.isv,
                qty
            };
        }

        function addProduct(product) {
            const input = document.getElementById('barcode');
            if (product.bulk) {
                openQtyModal(product);
                return;
            }

            const t = activeTicket();
            const key = keyDe(product);
            const existing = t.items.find(i => i.key === key);
            const nueva = (existing ? existing.qty : 0) + 1;
            if (nueva > maxQty(t, product.idProducto, product.idPresentacion, product.factor, key)) {
                showToast('Stock insuficiente de ' + product.name);
                input.focus();
                return;
            }
            if (existing) existing.qty = nueva;
            else t.items.push(nuevaLinea(product, 1));
            input.focus();
            renderAll();
            showToast(product.name + ' agregado');
        }

        document.getElementById('barcode').addEventListener('keydown', e => {
            if (e.key === 'Enter') addByBarcode();
        });

        function setQty(idx, raw) {
            const t = activeTicket();
            const item = t.items[idx];
            const n = parseFloat(String(raw).replace(',', '.'));
            if (isNaN(n) || n <= 0) {
                showToast('Digite una cantidad mayor a 0');
                renderAll();
                return;
            }
            if (!item.bulk && !Number.isInteger(n)) {
                showToast('Este producto se vende por unidad entera');
                renderAll();
                return;
            }
            const q = item.bulk ? Math.round(n * 1000) / 1000 : n;
            const max = maxQty(t, item.idProducto, item.idPresentacion, item.factor, item.key);
            if (q > max) {
                showToast('Stock máximo disponible: ' + qtyTxt(max));
                renderAll();
                return;
            }
            item.qty = q;
            renderAll();
        }

        /* ---------------- Modal de cantidad ---------------- */
        let pendingProduct = null;
        const mQty = document.getElementById('mQty');
        const mAmount = document.getElementById('mAmount');
        // onOpenEnd / onCloseEnd reemplazan a shown.bs.modal / hidden.bs.modal
        const qtyModal = M.Modal.init(document.getElementById('qtyModal'), {
            onOpenEnd: () => {
                mQty.focus();
                mQty.select();
            },
            onCloseEnd: focusBarcode
        });

        function openQtyModal(product) {
            pendingProduct = product;
            document.getElementById('mName').textContent = product.name;
            document.getElementById('mCategory').textContent = product.category;
            document.getElementById('mStock').textContent = product.service ? 'Servicio' : qtyTxt(product.stock);
            document.getElementById('mUnit').textContent = product.unit;
            document.getElementById('mPrice').textContent = 'L ' + pv(product).toFixed(2);
            mQty.value = 1;
            mAmount.value = pv(product).toFixed(2);
            qtyModal.open();
        }

        function modalFromQty() {
            const q = parseFloat(mQty.value);
            mAmount.value = isNaN(q) ? '' : (q * pv(pendingProduct)).toFixed(2);
        }

        function modalFromAmount() {
            const a = parseFloat(mAmount.value);
            mQty.value = isNaN(a) ? '' : (a / pv(pendingProduct)).toFixed(3);
        }

        function acceptQtyModal() {
            const q = Math.round(parseFloat(mQty.value) * 1000) / 1000;
            if (isNaN(q) || q <= 0) {
                showToast('Digite una cantidad mayor a 0');
                mQty.focus();
                return;
            }
            const t = activeTicket();
            const p = pendingProduct;
            const key = keyDe(p);
            const existing = t.items.find(i => i.key === key);
            const total = Math.round(((existing ? existing.qty : 0) + q) * 1000) / 1000;
            if (total > maxQty(t, p.idProducto, p.idPresentacion, p.factor, key)) {
                showToast('Stock insuficiente de ' + p.name);
                return;
            }
            if (existing) existing.qty = total;
            else t.items.push(nuevaLinea(p, q));
            qtyModal.close();
            renderAll();
            showToast(p.name + ' agregado');
        }

        [mQty, mAmount].forEach(el => el.addEventListener('keydown', e => {
            if (e.key === 'Enter') acceptQtyModal();
        }));

        function removeRow(idx) {
            activeTicket().items.splice(idx, 1);
            renderAll();
        }

        function cancelTicket() {
            const t = activeTicket();
            if (t.items.length === 0) return;
            if (confirm('¿Cancelar todos los artículos de ' + t.label + '?')) {
                t.items = [];
                t.descuento = null;
                if (t.idCotizacion) {
                    t.idCotizacion = null;
                    t.label = 'Ticket ' + t.id;
                }
                renderAll();
                showToast('Ticket cancelado');
            }
        }

        /* ---------------- Modal de cobro ---------------- */
        const payModal = M.Modal.init(document.getElementById('payModal'), {
            onOpenEnd: focusPay,
            onCloseEnd: focusBarcode
        });
        const cashInput = document.getElementById('cashInput');
        const PAY_NAMES = {
            efectivo: 'Efectivo',
            tarjeta: 'Tarjeta',
            transferencia: 'Transferencia',
            credito: 'Crédito',
            mixto: 'Mixto'
        };
        let payMode = 'efectivo';
        let payTotal = 0;

        function openPay() {
            const t = activeTicket();
            if (t.items.length === 0 || t.items.some(i => i.qty <= 0)) {
                showToast('Agregue productos con cantidad válida');
                return;
            }
            payTotal = ticketTotal(t);
            document.getElementById('payTotal').textContent = money(payTotal);
            document.getElementById('payCliente').textContent = (t.cliente ? nombreCliente(t.cliente) : 'Consumidor Final') + (aplicaMayorista(t) ? ' · Precio mayorista' : '');
            document.getElementById('btnCredito').disabled = !t.cliente;
            document.getElementById('creditDue').value = '';
            cashInput.value = '';
            document.getElementById('chkImprimir').checked = false;
            mixReset();
            setPayMode('efectivo');
            payModal.open();
        }

        /* ---------------- Pago mixto (varias formas de pago en una venta) ---------------- */
        const MIX_MODOS = {
            efectivo: 'Efectivo',
            tarjeta: 'Tarjeta',
            transferencia: 'Transferencia'
        };
        let mixLineas = [];

        function mixReset() {
            mixLineas = [{
                modo: 'efectivo',
                monto: ''
            }, {
                modo: 'tarjeta',
                monto: ''
            }];
            mixRender();
        }

        function mixRender() {
            const cont = document.getElementById('mixLines');
            if (!cont) return;
            cont.innerHTML = mixLineas.map((l, i) => `
                <div style="display:flex;gap:6px;align-items:center;margin-bottom:8px;">
                    <select class="browser-default" style="flex:1;height:2.4rem;" onchange="mixModo(${i}, this.value)">
                        ${Object.keys(MIX_MODOS).map(k => `<option value="${k}" ${k === l.modo ? 'selected' : ''}>${MIX_MODOS[k]}</option>`).join('')}
                    </select>
                    <input type="number" min="0" step="0.01" placeholder="0.00" value="${l.monto === '' ? '' : l.monto}"
                        oninput="mixMonto(${i}, this.value)" style="width:110px;margin:0;">
                    <button type="button" class="btn-flat btn-sm" title="Poner lo que falta" onclick="mixResto(${i})">Resto</button>
                    ${mixLineas.length > 2 ? `<button type="button" class="btn-flat btn-sm" title="Quitar" onclick="mixQuitar(${i})">&times;</button>` : ''}
                </div>`).join('');
        }

        function mixModo(i, v) {
            mixLineas[i].modo = v;
            updatePay();
        }

        function mixMonto(i, v) {
            mixLineas[i].monto = v;
            updatePay();
        }

        function mixAgregar() {
            if (mixLineas.length >= 6) {
                showToast('Máximo 6 formas de pago');
                return;
            }
            mixLineas.push({
                modo: 'transferencia',
                monto: ''
            });
            mixRender();
            updatePay();
        }

        function mixQuitar(i) {
            mixLineas.splice(i, 1);
            mixRender();
            updatePay();
        }

        function mixResto(i) {
            const otros = mixLineas.reduce((s, l, k) => k === i ? s : s + (parseFloat(l.monto) || 0), 0);
            const falta = Math.round((payTotal - otros) * 100) / 100;
            mixLineas[i].monto = falta > 0 ? String(falta) : '';
            mixRender();
            updatePay();
        }

        // Lo que el cliente entrega en cada forma de pago (el cambio solo puede salir del efectivo)
        function mixResumen() {
            const r2 = x => Math.round(x * 100) / 100;
            const partes = mixLineas.map(l => ({
                modo: l.modo,
                monto: r2(parseFloat(l.monto) || 0)
            })).filter(p => p.monto > 0);
            const efec = r2(partes.filter(p => p.modo === 'efectivo').reduce((s, p) => s + p.monto, 0));
            const otros = r2(partes.filter(p => p.modo !== 'efectivo').reduce((s, p) => s + p.monto, 0));
            return {
                partes,
                efec,
                otros,
                pagado: r2(efec + otros)
            };
        }

        function setPayMode(mode) {
            payMode = mode;
            document.querySelectorAll('#payTabs [data-mode]').forEach(b => {
                b.classList.toggle('active', b.dataset.mode === mode);
            });
            Object.keys(PAY_NAMES).forEach(m => {
                document.getElementById('payPanel-' + m).classList.toggle('hide', m !== mode);
            });
            updatePay();
            if (payModal.isOpen) focusPay();
        }

        function focusPay() {
            const el = payMode === 'efectivo' ? cashInput : null;
            if (el) {
                el.focus();
                el.select();
            }
        }

        function quickCash(v) {
            cashInput.value = v === null ? '' : v;
            updatePay();
            cashInput.focus();
        }

        function computePay() {
            const num = el => parseFloat(el.value) || 0;
            const total = payTotal;
            if (payMode === 'mixto') {
                const m = mixResumen();
                const total = Math.round(payTotal * 100) / 100;
                const diff = Math.round((m.pagado - total) * 100) / 100;
                if (m.otros > total + 0.001) {
                    return {
                        valid: false,
                        change: 0,
                        show: true,
                        label: 'Tarjeta/transf. excede',
                        value: Math.round((m.otros - total) * 100) / 100
                    };
                }
                return {
                    valid: m.partes.length >= 2 && diff >= 0,
                    change: Math.max(0, diff),
                    show: true,
                    label: diff >= 0 ? 'Cambio' : 'Falta',
                    value: Math.abs(diff)
                };
            }
            if (payMode === 'efectivo') {
                const rec = cashInput.value === '' ? total : num(cashInput);
                const diff = Math.round((rec - total) * 100) / 100;
                return {
                    valid: diff >= 0,
                    change: Math.max(0, diff),
                    show: true,
                    label: diff >= 0 ? 'Cambio' : 'Falta',
                    value: Math.abs(diff)
                };
            }
            if (payMode === 'credito') {
                const c = activeTicket().cliente;
                const disp = c ? disponible(c) : 0;
                const ok = !!c && total <= disp + 0.001;
                document.getElementById('creditInfo').innerHTML = c ?
                    `<strong>${esc(nombreCliente(c))}</strong><br>Límite ${money(c.limite)} · Saldo pendiente ${money(c.saldo)} · Disponible ${money(disp)}` +
                    (ok ? '' : '<br><span class="text-danger fw-semibold">El total excede el crédito disponible.</span>') :
                    'Seleccione un cliente registrado para vender a crédito.';
                return {
                    valid: ok,
                    change: 0,
                    show: false
                };
            }
            return {
                valid: true,
                change: 0,
                show: false
            };
        }

        function updatePay() {
            const r = computePay();
            document.getElementById('payResult').classList.toggle('hide', !r.show);
            if (r.show) {
                document.getElementById('payResultLabel').textContent = r.label;
                const val = document.getElementById('payResultVal');
                val.textContent = money(r.value);
                val.classList.toggle('text-success', r.valid);
                val.classList.toggle('text-danger', !r.valid);
            }
            document.getElementById('payConfirmBtn').disabled = !r.valid;
        }

        function confirmPay() {
            if (cobrando) return;
            const r = computePay();
            if (!r.valid) return;
            const credito = payMode === 'credito';
            // En crédito aún no se cobra: el método solo queda como referencia (Efectivo)
            const idMetodoPago = credito ? (METODOS['efectivo'] || Object.values(METODOS)[0]) : METODOS[payMode];
            if (!idMetodoPago) {
                showToast('No existe el método de pago "' + PAY_NAMES[payMode] + '" en la base');
                return;
            }
            const t = activeTicket();
            const total = ticketTotal(t);
            const imprimir = document.getElementById('chkImprimir').checked;
            const mix = payMode === 'mixto' ? mixResumen() : null;
            const recibido = payMode === 'efectivo' ? (cashInput.value === '' ? total : parseFloat(cashInput.value) || 0) : (mix ? mix.pagado : 0);

            // Solo se envía QUÉ se vende y CUÁNTO: precios, ISV y totales los calcula la base
            const payload = {
                action: 'cobrar',
                idMetodoPago,
                tipoVenta: credito ? 'Credito' : 'Contado',
                idCliente: t.cliente ? t.cliente.id : '',
                usarMayorista: aplicaMayorista(t) ? 1 : 0,
                idCotizacion: t.idCotizacion || '',
                descTipo: t.descuento ? t.descuento.tipo : '',
                descValor: t.descuento ? t.descuento.valor : '',
                fechaVencimiento: credito ? document.getElementById('creditDue').value : '',
                montoRecibido: recibido,
                pagos: mix ? JSON.stringify(mix.partes.map(p => ({
                    idMetodoPago: METODOS[p.modo],
                    monto: p.monto
                }))) : '',
                items: JSON.stringify(t.items.map(i => ({
                    idProducto: i.idProducto,
                    idPresentacion: i.idPresentacion,
                    cantidad: i.qty
                })))
            };

            cobrando = true;
            document.getElementById('payConfirmBtn').disabled = true;
            $.ajax({
                url: API_VENTA,
                method: 'POST',
                dataType: 'json',
                data: payload,
                success: function(resp) {
                    if (!resp.success) {
                        if (t.idCotizacion && /cotizaci/i.test(resp.error || '')) {
                            // la cotización ya no está disponible: se suelta y la venta puede cobrarse normal
                            t.idCotizacion = null;
                            t.label = 'Ticket ' + t.id;
                            showToast(resp.error + ' Se desvinculó del ticket; puede cobrarlo como venta normal.');
                        } else {
                            showToast(resp.error || 'Error al cobrar');
                        }
                        loadProducts(); // el stock pudo cambiar en otra caja
                        return;
                    }
                    const v = resp.venta;
                    const cliente = t.cliente;
                    t.items = [];
                    t.cliente = null;
                    t.usarMayorista = false;
                    t.descuento = null;
                    if (t.idCotizacion) {
                        t.idCotizacion = null;
                        t.label = 'Ticket ' + t.id;
                    }
                    payModal.close();
                    renderAll();
                    loadProducts();
                    const cambio = parseFloat(v.Cambio) || 0;
                    // Pagó con: lo recibido en efectivo; tarjeta/transferencia = el total; crédito = 0
                    ultimoPago = {
                        pagoCon: credito ? 0 : ((payMode === 'efectivo' || payMode === 'mixto') ? recibido : (parseFloat(v.Total) || 0)),
                        cambio: credito ? 0 : cambio
                    };
                    try {
                        sessionStorage.setItem('pos_ultimo_pago', JSON.stringify(ultimoPago));
                    } catch (e) {}
                    pintarUltimoPago();
                    showToast('Venta ' + v.NoFactura + ' · ' + money(parseFloat(v.Total)) +
                        (credito ? ' · A crédito de ' + nombreCliente(cliente) : (cambio > 0 ? ' · Cambio ' + money(cambio) : '')));
                    if (imprimir) imprimirFactura(v.IdFactura);
                },
                error: function(xhr) {
                    console.error(xhr.status, xhr.responseText);
                    showToast((xhr.responseJSON && xhr.responseJSON.error) || 'Error de red al cobrar');
                },
                complete: function() {
                    cobrando = false;
                    updatePay();
                    recalc();
                }
            });
        }

        function handlePayKeys(e) {
            const modes = {
                F1: 'efectivo',
                F2: 'tarjeta',
                F3: 'transferencia'
            };
            if (modes[e.key]) {
                e.preventDefault();
                setPayMode(modes[e.key]);
            } else if (e.key === 'F4') {
                e.preventDefault();
                if (activeTicket().cliente) setPayMode('credito');
                else showToast('Seleccione un cliente registrado para vender a crédito');
            } else if (e.key === 'F6') {
                e.preventDefault();
                setPayMode('mixto');
            } else if (e.key === 'Enter') {
                e.preventDefault();
                confirmPay();
            }
            // Esc lo maneja Materialize (cierra el modal)
        }

        /* ---------------- Modal de búsqueda ---------------- */
        const searchInput = document.getElementById('searchInput');
        let searchResults = [];
        let searchActive = 0;
        let selectedFromSearch = null;

        const searchModal = M.Modal.init(document.getElementById('searchModal'), {
            onOpenEnd: () => searchInput.focus(),
            onCloseEnd: () => {
                const p = selectedFromSearch;
                selectedFromSearch = null;
                if (p) {
                    addProduct(p);
                } else {
                    focusBarcode();
                }
            }
        });

        function openSearch() {
            searchInput.value = "";
            renderSearch();
            searchModal.open();
        }

        function renderSearch() {
            const q = searchInput.value.trim().toLowerCase();
            searchResults = PRODUCTS.filter(p => !q ||
                p.name.toLowerCase().includes(q) ||
                p.code.toLowerCase().includes(q) ||
                p.category.toLowerCase().includes(q));
            searchActive = 0;
            drawSearch();
        }

        function drawSearch() {
            const body = document.getElementById('searchBody');
            body.innerHTML = "";
            document.getElementById('searchEmpty').classList.toggle('hide', searchResults.length > 0);
            searchResults.forEach((p, i) => {
                const tr = document.createElement('tr');
                if (i === searchActive) tr.className = 'row-active';
                tr.innerHTML = `
                    <td class="font-mono text-muted">${esc(p.code)}</td>
                    <td class="fw-semibold">${esc(p.name)}</td>
                    <td class="text-muted">${esc(p.category)}</td>
                    <td>${esc(p.unit)}</td>
                    <td class="text-end">L ${pv(p).toFixed(2)}</td>
                    <td class="text-end">${p.service ? 'Servicio' : qtyTxt(p.stock)}</td>`;
                tr.onclick = () => selectSearch(i);
                body.appendChild(tr);
            });
            const active = body.children[searchActive];
            if (active) active.scrollIntoView({
                block: 'nearest'
            });
        }

        function selectSearch(i) {
            selectedFromSearch = searchResults[i];
            searchModal.close();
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
                if (searchResults.length) selectSearch(searchActive);
            }
        });

        /* ---------------- Atajos globales ----------------
           Se guarda el handler en window para quitar el anterior si el módulo se vuelve a cargar
           (si no, cada visita al módulo agrega otro listener y los atajos se ejecutan varias veces). */
        if (window.__posKeydown) document.removeEventListener('keydown', window.__posKeydown);
        window.__posKeydown = function(e) {
            if (!document.getElementById('ticketBody')) return; // ya se navegó a otro módulo
            if (payModal.isOpen) {
                handlePayKeys(e);
                return;
            }
            if (document.querySelector('.modal.open')) return; // antes: .modal.show
            if (e.key === 'F5') {
                e.preventDefault();
                cancelTicket();
            }
            if (e.key === 'F10') {
                e.preventDefault();
                openSearch();
            }
            if (e.key === 'F7') {
                e.preventDefault();
                openDesc();
            }
            if (e.key === 'F8') {
                e.preventDefault();
                openCot();
            }
            if (e.key === 'F9') {
                e.preventDefault();
                openPay();
            }
        };
        document.addEventListener('keydown', window.__posKeydown);

        /* ---------------- Cliente del ticket ---------------- */
        const clientInput = document.getElementById('clientSearch');
        const clientList = document.getElementById('clientList');
        let clientTimer = null;
        let clientReq = 0;

        const nombreCliente = c => c.nombre;
        const disponible = c => Math.max(round2(c.limite - c.saldo), 0);

        function renderCliente() {
            const t = activeTicket();
            const cid = t.cliente ? String(t.cliente.id) : '0';
            // No pisar lo que se está escribiendo: solo se repone al cambiar de ticket o de cliente
            if (clientInput.dataset.tid !== String(t.id) || clientInput.dataset.cid !== cid) {
                clientInput.value = t.cliente ? t.cliente.nombre : '';
                clientInput.dataset.tid = String(t.id);
                clientInput.dataset.cid = cid;
                clientList.classList.add('hide');
            }
            const esMay = !!(t.cliente && t.cliente.mayorista);
            document.getElementById('mayRow').classList.toggle('hide', !esMay);
            document.getElementById('chkMayorista').checked = !!t.usarMayorista;
            document.getElementById('clientInfo').textContent = t.cliente ?
                (esMay ? 'CLIENTE MAYORISTA' + (t.usarMayorista ? ': se aplican precios mayoristas. ' : ': precios normales en esta venta. ') : '') +
                `Crédito disponible: ${money(disponible(t.cliente))} (límite ${money(t.cliente.limite)}, saldo ${money(t.cliente.saldo)})` :
                'Venta a Consumidor Final (sin crédito).';
        }

        function setCliente(c) {
            const t = activeTicket();
            t.cliente = c ? {
                id: parseInt(c.IdCliente),
                nombre: (c.Nombre + ' ' + (c.Apellido || '')).trim(),
                limite: parseFloat(c.LimiteCredito) || 0,
                saldo: parseFloat(c.SaldoPendiente) || 0,
                mayorista: parseInt(c.EsMayorista) === 1
            } : null;
            if (t.cliente && t.cliente.id === 1) t.cliente = null; // Consumidor Final
            t.usarMayorista = !!(t.cliente && t.cliente.mayorista); // por defecto activo; se puede apagar
            clientList.classList.add('hide');
            renderAll(); // los precios pueden cambiar a mayorista
            focusBarcode();
        }

        function clearCliente() {
            activeTicket().cliente = null;
            activeTicket().usarMayorista = false;
            clientInput.dataset.cid = 'x'; // fuerza a reponer el texto vacío
            renderAll();
            focusBarcode();
        }

        clientInput.addEventListener('input', () => {
            const t = activeTicket();
            if (t.cliente) { // al escribir otra cosa deja de ser ese cliente
                t.cliente = null;
                t.usarMayorista = false;
                document.getElementById('mayRow').classList.add('hide');
                clientInput.dataset.cid = '0';
                document.getElementById('clientInfo').textContent = 'Venta a Consumidor Final (sin crédito).';
                renderTable();
                recalc();
            }
            clearTimeout(clientTimer);
            const term = clientInput.value.trim();
            if (term.length < 2) {
                clientList.classList.add('hide');
                return;
            }
            clientTimer = setTimeout(() => {
                const req = ++clientReq;
                $.getJSON(API_CLIENTE, {
                    action: 'buscar',
                    term
                }, function(r) {
                    if (req !== clientReq) return; // llegó una respuesta vieja
                    if (!Array.isArray(r) || !r.length) {
                        clientList.innerHTML = '<div class="collection-item text-muted">Sin resultados</div>';
                    } else {
                        clientList.innerHTML = r.map((c, i) => {
                            const nom = (c.Nombre + ' ' + (c.Apellido || '')).trim();
                            const disp = Math.max((parseFloat(c.LimiteCredito) || 0) - (parseFloat(c.SaldoPendiente) || 0), 0);
                            return `<a href="#!" class="collection-item" data-i="${i}">
                                <span class="fw-semibold">${esc(nom)}</span>
                                <small class="text-muted">${esc(c.Identificacion || '')}</small>
                                <span class="disp">Disponible ${money(disp)}</span></a>`;
                        }).join('');
                        clientList.querySelectorAll('[data-i]').forEach(b => {
                            // mousedown: se ejecuta antes de que el input pierda el foco
                            b.addEventListener('mousedown', ev => {
                                ev.preventDefault();
                                setCliente(r[parseInt(b.dataset.i)]);
                            });
                        });
                    }
                    clientList.classList.remove('hide');
                }).fail(() => {
                    clientList.innerHTML = '<div class="collection-item text-danger">No se pudo buscar clientes</div>';
                    clientList.classList.remove('hide');
                });
            }, 250);
        });
        clientInput.addEventListener('blur', () => setTimeout(() => clientList.classList.add('hide'), 150));
        clientInput.addEventListener('keydown', e => {
            if (e.key === 'Escape') clientList.classList.add('hide');
        });

        // Interruptor "Precio mayorista": solo cambia este ticket
        document.getElementById('chkMayorista').addEventListener('change', function() {
            activeTicket().usarMayorista = this.checked;
            renderAll();
            focusBarcode();
        });

        function renderAll() {
            renderTable();
            recalc();
            renderCliente();
            updateBadges();
        }

        /* ---------------- Mosaicos de productos (Pantalla 2) ---------------- */
        const RUTA_IMG = '../../imagenes/productos/';
        let catSel = '';

        function renderCats() {
            const cats = [...new Set(PRODUCTS.map(p => p.category).filter(Boolean))].sort((a, b) => a.localeCompare(b, 'es'));
            const bar = document.getElementById('catBar');
            bar.innerHTML = ['<div class="v2-cat' + (catSel === '' ? ' active' : '') + '" data-cat="">Todas</div>']
                .concat(cats.map(c => `<div class="v2-cat${catSel === c ? ' active' : ''}" data-cat="${esc(c)}">${esc(c)}</div>`)).join('');
        }

        function inicial(p) {
            return esc((p.name || '?').charAt(0).toUpperCase());
        }

        function renderTiles() {
            const q = (document.getElementById('barcode').value || '').trim().toLowerCase();
            const lista = PRODUCTS.filter(p => (!catSel || p.category === catSel) &&
                (!q || p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q)));
            const grid = document.getElementById('tileGrid');
            document.getElementById('tileEmpty').classList.toggle('hide', lista.length > 0 || PUEDE_CREAR);
            const nuevo = PUEDE_CREAR ?
                `<div class="v2-new" id="tileNuevo" title="Crear un producto o servicio nuevo"><i class="bi bi-plus-circle"></i><span>Crear producto</span></div>` : '';
            grid.innerHTML = nuevo + lista.map(p => {
                const k = keyDe(p);
                const img = p.image ?
                    `<img src="${RUTA_IMG + encodeURIComponent(p.image)}" loading="lazy" alt="" data-l="${inicial(p)}" onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'v2-ph',textContent:this.dataset.l}))">` :
                    `<span class="v2-ph">${inicial(p)}</span>`;
                return `<div class="v2-tile${p.stock <= 0 ? ' agotado' : ''}" data-key="${esc(k)}" title="${esc(p.name)}">
                    ${p.promoQty > 1 ? `<span class="v2-promo">${qtyTxt(p.promoQty)} x L ${p.promoPrice.toFixed(2)}</span>` : ''}
                    <span class="v2-badge hide" data-b="${esc(k)}"></span>
                    <div class="v2-img">${img}</div>
                    <div class="v2-info">
                        <div class="v2-name">${esc(p.name)}</div>
                        <div class="v2-price">L ${pv(p).toFixed(2)}</div>
                        <div class="v2-meta"><span>${esc(p.code)}</span><span>${p.service ? 'Servicio' : qtyTxt(p.stock) + ' ' + (p.idPresentacion ? 'cajas' : esc(p.unit))}</span></div>
                    </div>
                </div>`;
            }).join('');
            updateBadges();
        }

        // Cantidad de cada producto en el carrito activo (círculo rojo) y precio según cliente mayorista
        function updateBadges() {
            const grid = document.getElementById('tileGrid');
            if (!grid) return;
            const cant = {};
            activeTicket().items.forEach(i => cant[i.key] = i.qty);
            grid.querySelectorAll('.v2-badge').forEach(b => {
                const n = cant[b.dataset.b] || 0;
                b.textContent = qtyTxt(n);
                b.classList.toggle('hide', n <= 0);
            });
            grid.querySelectorAll('.v2-tile').forEach(el => {
                const p = PRODUCTS.find(x => keyDe(x) === el.dataset.key);
                const pr = el.querySelector('.v2-price');
                if (p && pr) pr.textContent = 'L ' + pv(p).toFixed(2);
            });
        }

        document.getElementById('catBar').addEventListener('click', e => {
            const c = e.target.closest('.v2-cat');
            if (!c) return;
            catSel = c.dataset.cat;
            renderCats();
            renderTiles();
            focusBarcode();
        });
        document.getElementById('tileGrid').addEventListener('click', e => {
            if (e.target.closest('.v2-new')) return abrirNuevoProducto();
            const el = e.target.closest('.v2-tile');
            if (!el) return;
            const p = PRODUCTS.find(x => keyDe(x) === el.dataset.key);
            if (p) addProduct(p);
        });
        document.getElementById('barcode').addEventListener('input', renderTiles);
        document.getElementById('barcode').addEventListener('keydown', e => {
            if (e.key === 'Enter') setTimeout(renderTiles, 0); // addByBarcode limpia el campo
        });

        /* ---------------- Crear producto desde ventas ---------------- */
        const npModal = M.Modal.init(document.getElementById('newProdModal'), {
            onOpenEnd: () => document.getElementById('npNombre').focus(),
            onCloseEnd: focusBarcode
        });
        let npTipo = 'P';
        let npUnidad = 0;
        let npGuardando = false;

        function npError(m) {
            const b = document.getElementById('npError');
            b.textContent = m || '';
            b.classList.toggle('d-none', !m);
        }

        function npSetTipo(t) {
            npTipo = t;
            document.querySelectorAll('#npTipo .seg-btn').forEach(b => b.classList.toggle('active', b.dataset.tipo === t));
            ['npCostoBox', 'npStockBox', 'npAviso'].forEach(id => document.getElementById(id).style.display = t === 'S' ? 'none' : '');
            document.querySelector('#newProdModal .modal-title').textContent = t === 'S' ? 'Crear servicio' : 'Crear producto';
        }
        document.getElementById('npTipo').addEventListener('click', e => {
            const b = e.target.closest('.seg-btn');
            if (b) npSetTipo(b.dataset.tipo);
        });

        function abrirNuevoProducto() {
            npError('');
            ['npNombre', 'npPrecio', 'npCosto', 'npCodigo'].forEach(id => document.getElementById(id).value = '');
            document.getElementById('npStock').value = '0';
            document.getElementById('npExento').checked = false;
            npSetTipo('P');
            // Texto escrito en el buscador = nombre sugerido
            const q = (document.getElementById('barcode').value || '').trim();
            if (q && !/^\d{6,}$/.test(q)) document.getElementById('npNombre').value = q;
            $.when(
                $.getJSON(API_PRODUCTO, {
                    action: 'categorias'
                }),
                $.getJSON(API_PRODUCTO, {
                    action: 'unidades'
                })
            ).done(function(c, u) {
                const cats = c[0],
                    unis = u[0];
                document.getElementById('npCategoria').innerHTML = cats.map(x => `<option value="${x.IdCategoria}">${esc(x.Categoria)}</option>`).join('');
                const base = unis.find(x => String(x.Prefijo).toUpperCase() === 'UND') || unis[0];
                npUnidad = base ? parseInt(base.IdUnidad) : 0;
                // categoría activa en la barra, si coincide
                const sel = cats.find(x => x.Categoria === catSel);
                if (sel) document.getElementById('npCategoria').value = sel.IdCategoria;
                M.updateTextFields();
                npModal.open();
            }).fail(() => showToast('No se pudieron cargar las categorías'));
        }

        document.getElementById('npGuardar').addEventListener('click', function() {
            if (npGuardando) return;
            const v = id => document.getElementById(id).value.trim();
            const nombre = v('npNombre'),
                precio = parseFloat(v('npPrecio'));
            if (!nombre) return npError('Escriba el nombre.');
            if (!(precio > 0)) return npError('El precio de venta debe ser mayor a cero.');
            const exento = document.getElementById('npExento').checked;
            const cat = document.getElementById('npCategoria').value;
            let url, data;
            if (npTipo === 'S') {
                url = '../../controllers/ServicioController.php';
                data = {
                    action: 'guardar',
                    nombre,
                    codigo: v('npCodigo'),
                    idCategoria: cat,
                    precioVenta: precio,
                    aplicaISV: exento ? 0 : 1
                };
            } else {
                url = API_PRODUCTO;
                data = {
                    action: 'guardar',
                    nombre,
                    codigo: v('npCodigo'),
                    categoria: cat,
                    unidad: npUnidad,
                    precioCompra: v('npCosto') || 0,
                    precioVenta: precio,
                    stock: v('npStock') || 0,
                    stockMinimo: 0,
                    aplicaISV: exento ? '' : 1
                };
            }
            npGuardando = true;
            npError('');
            $.post(url, data, null, 'json')
                .done(r => {
                    if (!r.success) return npError(r.error);
                    npModal.close();
                    document.getElementById('barcode').value = '';
                    showToast((npTipo === 'S' ? 'Servicio' : 'Producto') + ' creado');
                    loadProducts();
                })
                .fail(xhr => npError((xhr.responseJSON && xhr.responseJSON.error) || 'No se pudo crear.'))
                .always(() => {
                    npGuardando = false;
                });
        });
        ['npNombre', 'npPrecio', 'npCosto', 'npStock', 'npCodigo'].forEach(id =>
            document.getElementById(id).addEventListener('keydown', e => {
                if (e.key === 'Enter') document.getElementById('npGuardar').click();
            }));

        /* ---------------- Descuento general ---------------- */
        const descValor = document.getElementById('descValor');
        let descTipo = 'P';
        const descModal = M.Modal.init(document.getElementById('descModal'), {
            onOpenEnd: () => {
                descValor.focus();
                descValor.select();
            },
            onCloseEnd: focusBarcode
        });

        function brutoActual() {
            return ticketTotals({
                ...activeTicket(),
                descuento: null
            }).sub;
        }

        function openDesc() {
            const t = activeTicket();
            if (t.items.length === 0 || t.items.some(i => i.qty <= 0)) {
                showToast('Agregue productos con cantidad válida para aplicar un descuento');
                return;
            }
            document.getElementById('descSubtotal').textContent = money(brutoActual());
            setDescTipo(t.descuento ? t.descuento.tipo : 'P');
            descValor.value = t.descuento ? t.descuento.valor : '';
            document.getElementById('descQuitarBtn').classList.toggle('hide', !t.descuento);
            previewDesc();
            descModal.open();
        }

        function setDescTipo(tipo) {
            descTipo = tipo;
            document.querySelectorAll('#descTabs [data-tipo]').forEach(b => b.classList.toggle('active', b.dataset.tipo === tipo));
            document.getElementById('descLabel').textContent = tipo === 'P' ? 'Porcentaje de descuento' : 'Monto de descuento (L)';
            descValor.max = tipo === 'P' ? 99.99 : '';
            previewDesc();
            descValor.focus();
        }

        // Calcula el resultado con el mismo método que el cobro
        function previewDesc() {
            const v = parseFloat(descValor.value);
            const prev = document.getElementById('descPrev');
            if (!(v > 0)) {
                prev.textContent = '';
                return true;
            }
            const t = {
                ...activeTicket(),
                descuento: {
                    tipo: descTipo,
                    valor: v
                }
            };
            const bruto = brutoActual();
            if (descTipo === 'P' && v >= 100) {
                prev.innerHTML = '<span class="text-danger">El porcentaje debe ser menor a 100.</span>';
                return false;
            }
            if (montoDesc(t, bruto) === 0) {
                prev.innerHTML = '<span class="text-danger">El descuento debe ser menor al subtotal.</span>';
                return false;
            }
            const tt = ticketTotals(t);
            prev.innerHTML = `Descuento <strong>${money(tt.desc)}</strong> · Nuevo total <strong>${money(tt.total)}</strong>`;
            return true;
        }

        function aplicarDesc() {
            const v = parseFloat(descValor.value);
            if (!(v > 0)) {
                showToast('Digite un descuento mayor a 0, o use "Quitar descuento"');
                descValor.focus();
                return;
            }
            if (!previewDesc()) return;
            activeTicket().descuento = {
                tipo: descTipo,
                valor: round2(v)
            };
            descModal.close();
            renderAll();
            showToast('Descuento aplicado');
        }

        function quitarDesc() {
            activeTicket().descuento = null;
            descModal.close();
            renderAll();
            showToast('Descuento quitado');
        }
        descValor.addEventListener('keydown', e => {
            if (e.key === 'Enter') {
                e.preventDefault();
                aplicarDesc();
            }
        });

        /* ---------------- Imprimir factura (ticket 80 mm) ----------------
           El ticket se arma en /reports/factura.php; aquí solo se abre en un marco oculto que imprime. */
        function imprimirFactura(idFactura) {
            let fr = document.getElementById('facPrintFrame');
            if (fr) fr.remove();
            fr = document.createElement('iframe');
            fr.id = 'facPrintFrame';
            fr.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
            fr.src = '../../reports/factura.php?auto=1&id=' + encodeURIComponent(idFactura);
            document.body.appendChild(fr);
        }

        /* ---------------- Cotizaciones ---------------- */
        const cotModal = M.Modal.init(document.getElementById('cotModal'), {
            onOpenEnd: () => {
                const n = document.getElementById('cotNombreBox');
                (n.classList.contains('hide') ? document.getElementById('cotDias') : document.getElementById('cotNombre')).focus();
            },
            onCloseEnd: focusBarcode
        });
        let guardandoCot = false;

        function openCot() {
            const t = activeTicket();
            if (t.items.length === 0 || t.items.some(i => i.qty <= 0)) {
                showToast('Agregue productos con cantidad válida para cotizar');
                return;
            }
            document.getElementById('cotResumen').textContent = qtyTxt(itemCount(t)) + ' artículos · Total ' + money(ticketTotals({
                    ...t,
                    descuento: null
                }).total) +
                (aplicaMayorista(t) ? ' · Precio mayorista' : '') + ' (precios de hoy)' +
                (t.descuento ? ' · La cotización se guarda sin el descuento general' : '');
            document.getElementById('cotNombreBox').classList.toggle('hide', !!t.cliente);
            document.getElementById('cotNombre').value = '';
            document.getElementById('cotDias').value = 15;
            document.getElementById('cotObs').value = '';
            M.updateTextFields();
            cotModal.open();
        }

        function guardarCot() {
            if (guardandoCot) return;
            const t = activeTicket();
            const dias = parseInt(document.getElementById('cotDias').value, 10);
            if (isNaN(dias) || dias < 1 || dias > 365) {
                showToast('La validez debe estar entre 1 y 365 días');
                return;
            }
            guardandoCot = true;
            document.getElementById('cotGuardarBtn').disabled = true;
            $.ajax({
                url: API_COT,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'crear',
                    idCliente: t.cliente ? t.cliente.id : '',
                    clienteNombre: t.cliente ? '' : document.getElementById('cotNombre').value.trim(),
                    usarMayorista: aplicaMayorista(t) ? 1 : 0,
                    diasValidez: dias,
                    observacion: document.getElementById('cotObs').value.trim(),
                    // solo QUÉ y CUÁNTO: precios, ISV y totales los calcula la base
                    items: JSON.stringify(t.items.map(i => ({
                        idProducto: i.idProducto,
                        idPresentacion: i.idPresentacion,
                        cantidad: i.qty
                    })))
                },
                success: function(r) {
                    if (!r.success) {
                        showToast(r.error || 'No se pudo guardar la cotización');
                        return;
                    }
                    const c = r.cotizacion;
                    t.items = [];
                    t.cliente = null;
                    t.usarMayorista = false;
                    t.descuento = null;
                    t.idCotizacion = null;
                    t.label = 'Ticket ' + t.id;
                    cotModal.close();
                    renderAll();
                    showToast('Cotización ' + c.NoCotizacion + ' guardada · ' + money(parseFloat(c.Total)));
                    if (confirm('Cotización ' + c.NoCotizacion + ' guardada.\n¿Imprimirla ahora?')) {
                        $.getJSON(API_COT, {
                            action: 'obtener',
                            id: c.IdCotizacion
                        }, d => d.success && imprimirCotizacionDoc(d));
                    }
                },
                error: function(xhr) {
                    console.error(xhr.status, xhr.responseText);
                    showToast((xhr.responseJSON && xhr.responseJSON.error) || 'Error de red al guardar la cotización');
                },
                complete: function() {
                    guardandoCot = false;
                    document.getElementById('cotGuardarBtn').disabled = false;
                }
            });
        }
        document.getElementById('cotModal').addEventListener('keydown', e => {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT') {
                e.preventDefault();
                guardarCot();
            }
        });

        // Viene de "Convertir en venta" en el módulo de Cotizaciones: se carga en un ticket
        function cargarCotizacionPendiente() {
            let id = 0;
            try {
                id = parseInt(sessionStorage.getItem('pos_cotizacion_cargar') || '0', 10) || 0;
                sessionStorage.removeItem('pos_cotizacion_cargar');
            } catch (e) {}
            if (!id) return;
            $.getJSON(API_COT, {
                action: 'obtener',
                id
            }, function(r) {
                if (!r.success) return showToast(r.error || 'No se pudo cargar la cotización');
                const c = r.cotizacion;
                if (c.Estado === 'Facturada' || c.Estado === 'Anulada') {
                    return showToast('La cotización ' + c.NoCotizacion + ' ya está ' + (c.Estado === 'Facturada' ? 'facturada' : 'anulada'));
                }
                let t = activeTicket();
                if (t.items.length || t.cliente || t.idCotizacion) {
                    newTicket();
                    t = activeTicket();
                }
                const avisos = [];
                r.detalle.forEach(l => {
                    const pidPres = l.IdPresentacion ? parseInt(l.IdPresentacion) : null;
                    const p = PRODUCTS.find(x => keyDe(x) === parseInt(l.IdProducto) + '-' + (pidPres || 0));
                    if (!p) {
                        avisos.push(l.Nombre + ' ya no está disponible');
                        return;
                    }
                    let q = parseFloat(l.Cantidad);
                    const max = maxQty(t, p.idProducto, p.idPresentacion, p.factor, p.idProducto + '-' + (p.idPresentacion || 0));
                    if (max <= 0) {
                        avisos.push(p.name + ': sin existencias');
                        return;
                    }
                    if (q > max) {
                        avisos.push(p.name + ': solo hay ' + qtyTxt(max));
                        q = max;
                    }
                    const ex = t.items.find(i => i.key === keyDe(p));
                    if (ex) ex.qty = Math.round((ex.qty + q) * 1000) / 1000;
                    else t.items.push(nuevaLinea(p, q));
                });
                if (!t.items.length) return showToast('Ningún producto de la cotización tiene existencias');
                if (parseInt(c.IdCliente) !== 1) {
                    t.cliente = {
                        id: parseInt(c.IdCliente),
                        nombre: c.ClienteNombre,
                        limite: parseFloat(c.LimiteCredito) || 0,
                        saldo: parseFloat(c.SaldoPendiente) || 0,
                        mayorista: parseInt(c.ClienteEsMayorista) === 1
                    };
                    t.usarMayorista = !!(t.cliente.mayorista && parseInt(c.EsMayorista) === 1);
                }
                t.idCotizacion = id;
                t.label = c.NoCotizacion;
                activeTicketId = t.id;
                renderAll();
                const ahora = ticketTotal(t);
                let msg = 'Cotización ' + c.NoCotizacion + ' cargada.';
                if (c.Estado === 'Vencida') msg += ' Está vencida.';
                if (Math.abs(ahora - parseFloat(c.Total)) > 0.009) msg += ' Total cotizado ' + money(parseFloat(c.Total)) + ', hoy ' + money(ahora) + '.';
                if (avisos.length) msg += ' Aviso: ' + avisos.join('; ') + '.';
                M.toast({
                    html: esc(msg),
                    displayLength: 7000,
                    classes: 'toast-dark'
                });
            }).fail(xhr => showToast((xhr.responseJSON && xhr.responseJSON.error) || 'Error al cargar la cotización'));
        }

        function imprimirCotizacionDoc(r) {
            // El documento se arma en /reports/cotizacion.php; aquí solo se abre en un marco oculto que imprime.
            let fr = document.getElementById('cotPrintFrame');
            if (fr) fr.remove();
            fr = document.createElement('iframe');
            fr.id = 'cotPrintFrame';
            fr.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
            fr.src = '../../reports/cotizacion.php?auto=1&id=' + encodeURIComponent(r.cotizacion.IdCotizacion);
            document.body.appendChild(fr);
        }

        Object.assign(window, {
            mixModo,
            mixMonto,
            mixAgregar,
            mixQuitar,
            mixResto,
            addByBarcode,
            clearCliente,
            openSearch,
            cancelTicket,
            openPay,
            newTicket,
            switchTicket,
            closeTicket,
            setQty,
            removeRow,
            modalFromQty,
            modalFromAmount,
            acceptQtyModal,
            renderSearch,
            setPayMode,
            updatePay,
            quickCash,
            confirmPay,
            openCot,
            guardarCot,
            openDesc,
            setDescTipo,
            previewDesc,
            aplicarDesc,
            quitarDesc
        });

        renderAll();
        pintarUltimoPago();
        focusBarcode();
        loadInicio();
        loadProducts();
    }
</script>