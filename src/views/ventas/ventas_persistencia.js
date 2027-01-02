/*
 * Persistencia de los tickets de venta (ventas.php y ventasv2.php).
 *
 * Guarda en localStorage TODOS los tickets abiertos (productos, cantidades, cliente,
 * descuento, cotización ligada, precio mayorista y cuál ticket estaba activo) para que no
 * se pierdan al cambiar de módulo, recargar o cerrar la aplicación.
 *
 * Uso (una sola línea en cada vista, donde se declaran los tickets):
 *     VentasPersist.conectar({ clave, vivo, get, set });
 *   clave : id del usuario (cada cajero tiene sus propios tickets)
 *   vivo  : () => true mientras la pantalla de ventas sigue en el DOM
 *   get   : () => ({tickets, activeTicketId, nextTicketId})
 *   set   : (estado) => { ...asigna las tres variables... }
 */
(function () {
    'use strict';

    const PREFIJO = 'pos_ventas_estado_v1_';
    const CADA_MS = 700;

    // Si la vista se carga otra vez (cambio de módulo), se apaga la conexión anterior
    if (window.VentasPersist && window.VentasPersist.detener) {
        try { window.VentasPersist.detener(); } catch (e) { }
    }

    let timer = null;
    let cfg = null;
    let ultimo = '';
    let escuchas = [];

    function clave() { return PREFIJO + String(cfg.clave); }

    function leer() {
        try {
            const crudo = localStorage.getItem(clave());
            return crudo ? JSON.parse(crudo) : null;
        } catch (e) {
            return null;
        }
    }

    // Un estado guardado solo sirve si tiene la forma esperada
    function valido(s) {
        if (!s || !Array.isArray(s.tickets) || !s.tickets.length) return false;
        const ids = new Set();
        for (const t of s.tickets) {
            if (!t || typeof t.id !== 'number' || !Array.isArray(t.items) || ids.has(t.id)) return false;
            ids.add(t.id);
            for (const i of t.items) {
                if (!i || typeof i.key !== 'string' || !(Number(i.qty) > 0) || !isFinite(Number(i.price))) return false;
            }
        }
        return ids.has(s.activeTicketId) && Number.isInteger(s.nextTicketId) && s.nextTicketId > Math.max(...ids);
    }

    // ¿Hay algo que valga la pena guardar? (varios tickets, o alguno con productos, cliente o descuento)
    function conContenido(s) {
        return s.tickets.length > 1 || s.tickets.some(t => t.items.length || t.cliente || t.descuento || t.idCotizacion);
    }

    function guardar() {
        if (!cfg) return;
        try {
            const e = cfg.get();
            if (!e || !Array.isArray(e.tickets)) return;
            if (!conContenido(e)) {
                if (ultimo !== 'vacio') {
                    localStorage.removeItem(clave());
                    ultimo = 'vacio';
                }
                return;
            }
            const json = JSON.stringify({
                v: 1,
                guardado: Date.now(),
                tickets: e.tickets,
                activeTicketId: e.activeTicketId,
                nextTicketId: e.nextTicketId
            });
            // Se compara sin la marca de tiempo para escribir solo cuando algo cambió
            const huella = JSON.stringify([e.tickets, e.activeTicketId, e.nextTicketId]);
            if (huella === ultimo) return;
            localStorage.setItem(clave(), json);
            ultimo = huella;
        } catch (err) {
            // almacenamiento lleno o bloqueado: la venta sigue funcionando igual
        }
    }

    function tick() {
        if (!cfg) return;
        if (cfg.vivo && !cfg.vivo()) {   // la pantalla ya no está: se guarda por última vez y se apaga
            guardar();
            detener();
            return;
        }
        guardar();
    }

    function detener() {
        if (timer) clearInterval(timer);
        timer = null;
        escuchas.forEach(([t, ev, fn]) => t.removeEventListener(ev, fn));
        escuchas = [];
        cfg = null;
    }

    function conectar(c) {
        detener();
        cfg = c;
        ultimo = '';

        // 1) Recuperar lo que había
        const s = leer();
        if (valido(s) && conContenido(s)) {
            try {
                cfg.set({
                    tickets: s.tickets,
                    activeTicketId: s.activeTicketId,
                    nextTicketId: s.nextTicketId
                });
                ultimo = JSON.stringify([s.tickets, s.activeTicketId, s.nextTicketId]);
                const conProductos = s.tickets.filter(t => t.items.length).length;
                setTimeout(function () {
                    if (window.M && M.toast) {
                        M.toast({
                            html: 'Se recuperaron ' + s.tickets.length + ' ticket(s) guardados' +
                                (conProductos ? ' (' + conProductos + ' con productos)' : '') + '.',
                            displayLength: 4000,
                            classes: 'toast-dark'
                        });
                    }
                }, 1500);
            } catch (e) {
                // si algo falla, se descarta lo guardado para no dejar la pantalla rota
                try { localStorage.removeItem(clave()); } catch (x) { }
            }
        } else if (s) {
            try { localStorage.removeItem(clave()); } catch (x) { }
        }

        // 2) Guardar cada cambio y al cerrar / ocultar la aplicación
        timer = setInterval(tick, CADA_MS);
        const al = (t, ev) => { t.addEventListener(ev, guardar); escuchas.push([t, ev, guardar]); };
        al(window, 'beforeunload');
        al(window, 'pagehide');
        al(document, 'visibilitychange');
    }

    window.VentasPersist = {
        conectar: conectar,
        detener: detener,
        guardarAhora: guardar
    };
})();