<?php

/**
 * Ayuda / Preguntas frecuentes.
 * Para agregar o cambiar una pregunta, edite el arreglo $faq de abajo:
 *   [categoría, pregunta, respuesta (HTML permitido), roles que la ven (omitir = todos)]
 * Roles: 'Administrador', 'Jefe', 'Cajero'.
 */
$rol = $_SESSION['rol'] ?? 'Cajero';
$AJ  = ['Administrador', 'Jefe'];

$faq = [
    // ───────────────────────── Primeros pasos
    [
        'Primeros pasos',
        '¿Cómo empiezo a vender?',
        '<ol><li>Si es cajero, el sistema le pide <strong>abrir caja</strong>: escriba con cuánto efectivo empieza el turno.</li>
         <li>Entre a <strong>Ventas</strong>, busque el producto por nombre, código o con el lector de código de barras y agréguelo.</li>
         <li>Elija el método de pago y presione <strong>Cobrar</strong>. Se imprime la factura.</li></ol>'
    ],
    [
        'Primeros pasos',
        '¿Qué puede hacer cada tipo de usuario?',
        '<ul><li><strong>Cajero:</strong> vende, factura, cotiza, ve clientes y maneja su caja.</li>
         <li><strong>Jefe:</strong> además administra productos, compras, proveedores, reportes y usuarios.</li>
         <li><strong>Administrador:</strong> todo lo anterior más la configuración del sistema. <em>No abre caja</em>: es quien registra productos y compras.</li></ul>'
    ],
    [
        'Primeros pasos',
        'Olvidé mi contraseña, ¿qué hago?',
        'Pida a un <strong>Administrador</strong> o <strong>Jefe</strong> que entre a <em>Usuarios</em>. Allí puede ver la contraseña con el botón del ojo o cambiarla editando el usuario.'
    ],
    [
        'Primeros pasos',
        '¿Cómo cambio mi nombre o mi contraseña?',
        'Abra el menú de su usuario (arriba a la derecha) y elija <strong>Editar perfil</strong>.'
    ],

    // ───────────────────────── Ventas
    [
        'Ventas',
        '¿Puedo atender a varios clientes a la vez?',
        'Sí. En Ventas puede abrir <strong>varios tickets</strong> (pestañas): deje uno en espera mientras atiende otro y vuelva cuando quiera. Cada ticket se cobra por separado.'
    ],
    [
        'Ventas',
        '¿Cómo vendo a crédito?',
        'Antes de cobrar elija el tipo de venta <strong>Crédito</strong> y seleccione el cliente. La venta queda como cuenta por cobrar y el cliente la paga con abonos en <em>Clientes → Cuentas por cobrar</em>.'
    ],
    [
        'Ventas',
        '¿Cómo aplico un descuento?',
        'Al cobrar puede poner un <strong>descuento general</strong> en porcentaje o en monto. Si el producto tiene una <em>promoción de paquete</em> vigente (por ejemplo 3 por L 20), se aplica sola al llegar a la cantidad.'
    ],
    [
        'Ventas',
        '¿Cómo cobro precio mayorista?',
        'Marque al cliente como <strong>mayorista</strong> en su ficha y selecciónelo en la venta. En el ticket aparece el interruptor <strong>Precio mayorista</strong> (activado por defecto; puede apagarlo en esa venta). A los productos que tengan precio mayorista se les cobra ese precio; a los demás, el normal.'
    ],
    [
        'Ventas',
        'El sistema dice «Stock insuficiente», ¿por qué?',
        'El producto tiene menos existencia que la cantidad pedida. Revise el inventario; si la existencia real es otra, un Jefe o Administrador puede <strong>ajustarla</strong> en Inventario. Los <em>servicios</em> nunca dan este mensaje porque no llevan stock.'
    ],
    [
        'Ventas',
        'Escribí mal una venta y ya la cobré, ¿cómo la corrijo?',
        'En <strong>Facturas</strong> abra la factura y use <strong>Anular</strong> (pide el motivo). La existencia vuelve al inventario y el dinero sale de la caja. Después haga la venta correcta. Solo se puede anular si la caja de esa venta sigue abierta, si no tiene notas de crédito y si el crédito no tiene abonos.'
    ],
    [
        'Ventas',
        '¿Cómo cambio la pantalla de ventas a mosaicos con imágenes?',
        'Un Administrador debe marcar <strong>Pantalla 2 de ventas</strong> en <em>Administración → Configuración</em>. Cada usuario verá los productos como mosaicos con su foto y el carrito a la derecha.',
        ['Administrador']
    ],
    [
        'Ventas',
        '¿Cómo vendo un servicio (mano de obra, reparación)?',
        'Igual que un producto: búsquelo en Ventas por su nombre o código. Los servicios se facturan pero <strong>no descuentan inventario</strong>. Se crean en <em>Productos → Servicios</em>.'
    ],

    // ───────────────────────── Caja
    [
        'Caja',
        '¿Cómo abro y cierro mi caja?',
        'Al entrar el sistema le pide abrir caja con el efectivo inicial. Para terminar el turno presione <strong>Cerrar Caja</strong> (barra superior), cuente el efectivo y escríbalo. El sistema compara con lo esperado y muestra si <em>cuadra</em>, <em>faltan</em> o <em>sobran</em>. Luego puede imprimir el reporte de cierre.'
    ],
    [
        'Caja',
        '¿Por qué el Administrador no tiene que abrir caja?',
        'El Administrador se encarga de productos y compras, no de cobrar. Por eso el módulo de Ventas aparece bloqueado para él y no se le pide caja.',
        $AJ
    ],
    [
        'Caja',
        '¿Cómo registro un gasto o un ingreso de efectivo?',
        'En <strong>Cajas → Movimientos de caja</strong> registre el ingreso o gasto con su descripción. Se incluye en el efectivo esperado del cierre.'
    ],
    [
        'Caja',
        'Al cerrar la caja hay diferencia, ¿qué reviso?',
        'Revise que no falte registrar algún <strong>gasto</strong> o <strong>compra pagada de caja</strong>, que las <em>devoluciones</em> en efectivo estén anotadas y que el efectivo se contó completo. Lo cobrado con tarjeta o transferencia no se cuenta en la gaveta; aparece aparte en el reporte.'
    ],
    [
        'Caja',
        '¿Dónde veo los cierres de días anteriores?',
        'En <strong>Reportes → Cierres de caja</strong> elija el rango de fechas y verá el arqueo de cada caja: esperado, contado y diferencia.'
    ],

    // ───────────────────────── Facturas, devoluciones y cotizaciones
    [
        'Facturas y devoluciones',
        '¿Cómo reimprimo una factura?',
        'Entre a <strong>Facturas</strong>, abra la factura y presione <strong>Imprimir</strong>. Las reimpresiones salen marcadas como <em>copia</em>.'
    ],
    [
        'Facturas y devoluciones',
        '¿Cómo hago una devolución?',
        'En <strong>Devoluciones</strong> busque la factura, indique cuánto devuelve de cada producto y el motivo. Elija si el producto <strong>vuelve al inventario</strong> o no (por ejemplo, si está dañado). Se genera una <em>nota de crédito</em>: en ventas de contado se devuelve el dinero; en crédito primero baja el saldo del cliente.',
        $AJ
    ],
    [
        'Facturas y devoluciones',
        '¿Cuál es la diferencia entre anular una factura y hacer una devolución?',
        '<strong>Anular</strong> cancela toda la factura (error de digitación, venta que no se concretó). La <strong>devolución</strong> es para cuando el cliente regresa parte o todo lo comprado y la venta ya se cerró.',
        $AJ
    ],
    [
        'Facturas y devoluciones',
        '¿Cómo hago una cotización?',
        'En Ventas arme el pedido y presione <strong>Cotizar (F8)</strong> en lugar de cobrar. La cotización no mueve inventario ni caja. Se administra en <em>Cotizaciones</em>, donde puede imprimirla o presionar <strong>Convertir en venta</strong> mientras esté vigente.'
    ],

    // ───────────────────────── Productos e inventario
    [
        'Productos e inventario',
        '¿Cómo creo un producto?',
        'En <strong>Productos → Lista de productos</strong> presione <em>Nuevo</em>. Los datos principales son código, nombre, categoría, unidad, precio de compra y de venta. Si falta una categoría o unidad, use el botón <strong>+</strong> al lado de la lista para crearla sin salir del formulario.',
        $AJ
    ],
    [
        'Productos e inventario',
        '¿Qué significa «Exento de ISV»?',
        'Marque la casilla en los productos que no pagan impuesto. Si no la marca, el producto cobra el ISV configurado en el sistema.',
        $AJ
    ],
    [
        'Productos e inventario',
        '¿Cómo vendo por caja o por docena?',
        'En el producto agregue una <strong>presentación</strong> (por ejemplo «Caja», que contiene 24 unidades) con su propio precio. El inventario siempre se lleva en unidades; el sistema calcula cuántas cajas completas hay.',
        $AJ
    ],
    [
        'Productos e inventario',
        '¿Cómo pongo la foto de un producto?',
        'En Productos o en Inventario use el botón de la <strong>cámara</strong> del producto. La imagen se reduce automáticamente. Se ve en la pantalla de ventas con mosaicos.',
        $AJ
    ],
    [
        'Productos e inventario',
        '¿Cómo cargo muchos productos de una vez?',
        'Use <strong>Productos → Importar productos</strong> con su archivo de Excel y siga las columnas que indica la pantalla. Si alguna fila tiene problemas, el sistema se lo indica.',
        $AJ
    ],
    [
        'Productos e inventario',
        '¿Cómo creo una promoción tipo «3 por L 20»?',
        'En <strong>Promociones de paquete</strong> elija el producto, la cantidad del paquete, el precio del paquete y, si quiere, las fechas de vigencia. Se aplica automáticamente en Ventas.',
        $AJ
    ],
    [
        'Productos e inventario',
        '¿Cómo corrijo la existencia de un producto?',
        'En <strong>Inventario</strong> use el ajuste del producto e indique la cantidad real y el motivo. Todo ajuste queda registrado en el <em>kardex</em> (historial de movimientos).',
        $AJ
    ],
    [
        'Productos e inventario',
        '¿Cómo sé qué productos están por vencer o se están agotando?',
        'En <strong>Inventario</strong> filtre por estado: <em>Agotado</em>, <em>Bajo mínimo</em> o <em>Por vencer</em>. Defina el stock mínimo y la fecha de vencimiento en cada producto.',
        $AJ
    ],
    [
        'Productos e inventario',
        '¿Qué es un servicio y en qué se diferencia de un producto?',
        'Un servicio (instalación, reparación, consulta) se factura y cotiza como un producto pero <strong>no lleva stock</strong>: no se compra, no aparece en Inventario y no se agota. Se administra en <em>Productos → Servicios</em>.',
        $AJ
    ],
    [
        'Productos e inventario',
        '¿Puedo cambiar o agregar categorías?',
        'Sí, en <strong>Productos → Categorías</strong>: crear, renombrar, desactivar y pasar todos los productos de una categoría a otra.',
        $AJ
    ],

    // ───────────────────────── Compras y proveedores
    [
        'Compras y proveedores',
        '¿Cómo registro una compra?',
        'En <strong>Compras → Órdenes de compra</strong> elija el proveedor, agregue los productos con su cantidad y costo, y guarde. La existencia sube y el último costo del producto se actualiza. Puede ser de <em>contado</em> (opcionalmente pagada de caja) o a <em>crédito</em>.',
        $AJ
    ],
    [
        'Compras y proveedores',
        '¿Cómo pago a un proveedor a crédito?',
        'Entre a <strong>Compras → Cuentas por pagar</strong>, busque la compra y registre el pago (puede ser parcial).',
        $AJ
    ],
    [
        'Compras y proveedores',
        'Registré una compra con error, ¿se puede anular?',
        'Sí, desde <strong>Historial de compras</strong>. Al anularla se descuenta la existencia que había entrado; si ya se vendió parte, el sistema no la deja anular.',
        $AJ
    ],

    // ───────────────────────── Clientes
    [
        'Clientes y crédito',
        '¿Cómo registro un cliente?',
        'En <strong>Clientes → Lista de clientes</strong> presione el botón para agregar un cliente nuevo. Regístrelo antes de venderle a crédito o con precio mayorista.'
    ],
    [
        'Clientes y crédito',
        '¿Cómo recibo un abono de un cliente a crédito?',
        'En <strong>Clientes → Cuentas por cobrar</strong> abra la cuenta del cliente y registre el abono con su método de pago. Si es en efectivo, entra a la caja abierta.'
    ],

    // ───────────────────────── Reportes
    [
        'Reportes',
        '¿Qué reportes tiene el sistema?',
        'En <strong>Reportes</strong> hay: resumen ejecutivo; ventas (por factura, por día, por producto, por cliente y por cajero); devoluciones; compras (y por proveedor); cuentas por cobrar y por pagar; cobros y pagos a proveedores; inventario valorizado y kardex; cierres de caja e ingresos y gastos de caja. Elija el rango de fechas, genere y luego <strong>imprima</strong>. En <strong>Gráficas</strong> verá las tendencias. Algunos reportes los ve solo el Jefe o el Administrador.'
    ],
    [
        'Reportes',
        'Filtré el reporte en pantalla, ¿se imprime filtrado?',
        'Sí. Lo que escriba en el cuadro de búsqueda de la tabla y el orden elegido se respetan al imprimir, y los totales se recalculan con lo visible.'
    ],
    [
        'Reportes',
        '¿Dónde veo cómo va el negocio hoy?',
        'En el <strong>Dashboard</strong>: ventas del período (contado y crédito, por método de pago), compras y devoluciones. Para más detalle use el resumen ejecutivo en Reportes.',
        $AJ
    ],

    // ───────────────────────── Administración
    [
        'Administración',
        '¿Cómo creo un usuario?',
        'En <strong>Usuarios</strong> presione <em>Nuevo usuario</em>, escriba nombre, usuario, contraseña y elija el rol (Cajero, Jefe o Administrador).',
        $AJ
    ],
    [
        'Administración',
        '¿Cómo cambio el nombre del negocio, el ISV o el logo?',
        'En <strong>Administración → Configuración</strong>. Los datos del negocio salen en las facturas y reportes.',
        ['Administrador']
    ],
    [
        'Administración',
        '¿Para qué sirve Multicaja?',
        'Para que varios cajeros vendan al mismo tiempo, cada uno con su propia caja y su propio cierre.',
        ['Administrador']
    ],
    [
        'Administración',
        '¿Para qué sirve la App móvil?',
        'Permite consultar y vender desde un teléfono conectado a la misma red del sistema. Se activa y configura en <strong>Administración → App móvil</strong>.',
        $AJ
    ],

    // ───────────────────────── Problemas comunes
    [
        'Problemas comunes',
        'Presiono Imprimir y no sale nada',
        'Verifique que la impresora esté encendida y sea la <strong>predeterminada</strong> del equipo. Si el diálogo de impresión no aparece, revise que el sistema no tenga bloqueadas las ventanas emergentes. Para facturas en ticket, configure el tamaño de papel de 80 mm en la impresora.'
    ],
    [
        'Problemas comunes',
        'No puedo vender: dice que no hay caja abierta',
        'Cada cajero debe abrir su caja antes de vender. Cierre sesión y vuelva a entrar, o use el aviso de apertura. Si es Administrador, el módulo de ventas está bloqueado por diseño: entre con un usuario Cajero.'
    ],
    [
        'Problemas comunes',
        'Escaneo un código de barras y no encuentra el producto',
        'Revise que el código del producto esté registrado exactamente igual (también los códigos de las cajas o presentaciones). Si el lector agrega un salto de línea, el sistema lo toma como Enter y busca solo.'
    ],
    [
        'Problemas comunes',
        'Me aparece un error «interno» al guardar',
        'Anote el mensaje completo y avise a su soporte. Mientras tanto verifique que los datos obligatorios estén completos y que el código no esté repetido.',
        $AJ
    ],
];

// Solo las preguntas que corresponden al rol
$faq = array_values(array_filter($faq, fn($f) => !isset($f[3]) || in_array($rol, $f[3], true)));
$cats = array_values(array_unique(array_column($faq, 0)));
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>
<style>
    .faq-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin: 10px 0 14px
    }

    .faq-chip {
        border: 1px solid #cfd8dc;
        background: #fff;
        border-radius: 16px;
        padding: 4px 12px;
        font-size: 13px;
        cursor: pointer
    }

    .faq-chip.on {
        background: #1565c0;
        border-color: #1565c0;
        color: #fff
    }

    .faq-cat {
        margin: 18px 0 6px;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #607d8b
    }

    .faq-item {
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        margin-bottom: 6px;
        background: #fff
    }

    .faq-item summary {
        cursor: pointer;
        padding: 10px 14px;
        font-weight: 600;
        list-style: none;
        display: flex;
        justify-content: space-between;
        gap: 10px
    }

    .faq-item summary::-webkit-details-marker {
        display: none
    }

    .faq-item summary::after {
        content: '+';
        font-weight: 400;
        font-size: 18px;
        line-height: 1;
        color: #90a4ae
    }

    .faq-item[open] summary::after {
        content: '–'
    }

    .faq-item[open] summary {
        border-bottom: 1px solid #eee
    }

    .faq-body {
        padding: 10px 14px 12px;
        line-height: 1.5
    }

    .faq-body ul,
    .faq-body ol {
        margin: 6px 0 0 18px
    }

    .faq-body ul {
        list-style: disc
    }

    .faq-body ol {
        list-style: decimal
    }

    .faq-body li {
        margin-bottom: 3px
    }

    .faq-item mark {
        background: #fff59d
    }
</style>

<div class="row">
    <div class="col s12">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-question-circle me-2"></i>Ayuda y preguntas frecuentes</h3>
                <div>
                    <button type="button" class="btn-flat btn-sm" id="faqAbrir">Abrir todas</button>
                    <button type="button" class="btn-flat btn-sm" id="faqCerrar">Cerrar todas</button>
                </div>
            </div>
            <div class="card-content">
                <div class="input-field" style="margin:0">
                    <input type="text" id="faqBuscar" placeholder="Escriba lo que busca: caja, devolución, imprimir, crédito..." autocomplete="off">
                </div>
                <div class="faq-chips" id="faqChips">
                    <button type="button" class="faq-chip on" data-cat="">Todas</button>
                    <?php foreach ($cats as $c): ?>
                        <button type="button" class="faq-chip" data-cat="<?= $e($c) ?>"><?= $e($c) ?></button>
                    <?php endforeach; ?>
                </div>

                <div id="faqLista">
                    <?php $ult = null;
                    foreach ($faq as $f):
                        if ($f[0] !== $ult): $ult = $f[0]; ?>
                            <div class="faq-cat" data-cat="<?= $e($f[0]) ?>"><?= $e($f[0]) ?></div>
                        <?php endif; ?>
                        <details class="faq-item" data-cat="<?= $e($f[0]) ?>">
                            <summary><?= $e($f[1]) ?></summary>
                            <div class="faq-body"><?= $f[2] /* HTML propio, definido arriba */ ?></div>
                        </details>
                    <?php endforeach; ?>
                </div>
                <p id="faqVacio" class="text-muted" style="display:none;text-align:center;margin:24px 0">
                    No encontramos preguntas con ese texto. Pruebe con otra palabra, por ejemplo «caja», «factura» o «inventario».
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    window.__moduleInit = function() {
        const q = document.getElementById('faqBuscar');
        const items = [...document.querySelectorAll('#faqLista .faq-item')];
        const cabs = [...document.querySelectorAll('#faqLista .faq-cat')];
        let cat = '';
        // sin acentos y en minúsculas, para que «devolucion» encuentre «devolución»
        const norm = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const textos = items.map(d => norm(d.textContent));

        function filtrar() {
            const palabras = norm(q.value.trim()).split(/\s+/).filter(Boolean);
            let visibles = 0;
            const conItems = new Set();
            items.forEach((d, i) => {
                const ok = (!cat || d.dataset.cat === cat) && palabras.every(p => textos[i].includes(p));
                d.style.display = ok ? '' : 'none';
                if (ok) {
                    visibles++;
                    conItems.add(d.dataset.cat);
                    if (palabras.length) d.open = true;
                } else d.open = false;
            });
            if (!palabras.length) items.forEach(d => d.open = false);
            cabs.forEach(c => c.style.display = conItems.has(c.dataset.cat) ? '' : 'none');
            document.getElementById('faqVacio').style.display = visibles ? 'none' : 'block';
        }

        q.addEventListener('input', filtrar);
        document.getElementById('faqChips').addEventListener('click', e => {
            const b = e.target.closest('.faq-chip');
            if (!b) return;
            cat = b.dataset.cat;
            document.querySelectorAll('.faq-chip').forEach(x => x.classList.toggle('on', x === b));
            filtrar();
        });
        document.getElementById('faqAbrir').addEventListener('click', () => items.forEach(d => {
            if (d.style.display !== 'none') d.open = true;
        }));
        document.getElementById('faqCerrar').addEventListener('click', () => items.forEach(d => d.open = false));
        filtrar();
    };
</script>