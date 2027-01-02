<?php
/*
 * Galería de imágenes de un producto (modal compartido).
 * Se incluye desde inventario.php y productos.php con:
 *      <?php include __DIR__ . '/galeria.php'; ?>
 * y se usa así:   GaleriaProducto.abrir(idProducto, nombre, function (principal) { ... });
 * Subir / eliminar / cambiar la principal: solo Administrador y Jefe (lo valida el servidor).
 */
$galeriaPuedeEditar = in_array($_SESSION['rol'] ?? '', ['Administrador', 'Jefe'], true);
?>
<style>
    #galeriaModal {
        max-width: 760px;
        width: 94%;
    }

    #galeriaModal .gal-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 12px;
    }

    #galeriaModal .gal-item {
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        overflow: hidden;
        background: #fafafa;
        position: relative;
    }

    #galeriaModal .gal-item.gal-principal {
        border-color: #26a69a;
        box-shadow: 0 0 0 2px #26a69a33;
    }

    #galeriaModal .gal-img {
        width: 100%;
        height: 140px;
        object-fit: contain;
        background: #fff;
        display: block;
        cursor: zoom-in;
    }

    #galeriaModal .gal-badge {
        position: absolute;
        top: 6px;
        left: 6px;
        background: #26a69a;
        color: #fff;
        font-size: 11px;
        padding: 1px 8px;
        border-radius: 10px;
    }

    #galeriaModal .gal-acc {
        display: flex;
        justify-content: space-around;
        padding: 4px 2px;
        border-top: 1px solid #eee;
    }

    #galeriaModal .gal-acc button {
        background: none;
        border: 0;
        cursor: pointer;
        padding: 6px 8px;
        font-size: 16px;
        color: #455a64;
        border-radius: 4px;
    }

    #galeriaModal .gal-acc button:hover {
        background: #eceff1;
    }

    #galeriaModal .gal-acc button.gal-del {
        color: #e53935;
    }

    #galeriaVista {
        position: fixed;
        inset: 0;
        background: #000c;
        z-index: 100000;
        display: none;
        align-items: center;
        justify-content: center;
        cursor: zoom-out;
    }

    #galeriaVista img {
        max-width: 94%;
        max-height: 94%;
    }
</style>

<!-- Modal: galería de imágenes del producto -->
<div id="galeriaModal" class="modal">
    <div class="modal-content">
        <h5 class="modal-title"><i class="bi bi-images"></i> Imágenes del producto</h5>
        <div class="fw-bold mb-2" id="galNombre"></div>
        <div class="text-sm text-muted mb-2" id="galEstado"></div>
        <div class="gal-grid" id="galGrid"></div>
        <input type="file" id="galArchivos" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="d-none">
    </div>
    <div class="modal-footer">
        <?php if ($galeriaPuedeEditar): ?>
            <button type="button" class="btn waves-effect waves-light" id="galAgregar"><i class="bi bi-upload"></i> Agregar imágenes</button>
        <?php endif; ?>
        <button type="button" class="btn-flat waves-effect modal-close">Cerrar</button>
    </div>
</div>
<div id="galeriaVista"><img alt=""></div>

<script>
    window.GaleriaProducto = (function() {
        const API = '../../controllers/ProductoController.php';
        const EDITAR = <?= $galeriaPuedeEditar ? 'true' : 'false' ?>;
        const MAX_PX = 1000;
        const MAX_BYTES = 1500000;
        const MAX_IMGS = 8;
        let idProd = 0;
        let nombre = '';
        let imgs = [];
        let alCambiar = null;
        let modal = null;
        let ocupado = false;

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const url = a => '../../imagenes/productos/' + encodeURIComponent(a);
        const aviso = m => M.toast({
            html: esc(m),
            classes: 'toast-dark',
            displayLength: 3000
        });
        const errorDe = (xhr, d) => (xhr.responseJSON && xhr.responseJSON.error) || d;
        const estado = t => $('#galEstado').text(t || '');

        function pintar() {
            if (!imgs.length) {
                $('#galGrid').html('<div class="text-muted" style="grid-column:1/-1;">Este producto aún no tiene imágenes.' + (EDITAR ? ' Use «Agregar imágenes» (puede elegir varias a la vez).' : '') + '</div>');
                return;
            }
            $('#galGrid').html(imgs.map((g, i) => `
                <div class="gal-item ${g.Principal ? 'gal-principal' : ''}">
                    ${g.Principal ? '<span class="gal-badge">Principal</span>' : ''}
                    <img class="gal-img" src="${url(g.Archivo)}" alt="" data-i="${i}">
                    <div class="gal-acc">
                        <button type="button" class="gal-copiar" data-i="${i}" title="Copiar imagen (para pegar en WhatsApp)"><i class="bi bi-clipboard"></i></button>
                        <button type="button" class="gal-bajar" data-i="${i}" title="Descargar"><i class="bi bi-download"></i></button>
                        ${EDITAR && !g.Principal ? `<button type="button" class="gal-princ" data-i="${i}" title="Usar como principal"><i class="bi bi-star"></i></button>` : ''}
                        ${EDITAR ? `<button type="button" class="gal-del" data-i="${i}" title="Eliminar"><i class="bi bi-trash"></i></button>` : ''}
                    </div>
                </div>`).join(''));
        }

        function avisarCambio() {
            const p = imgs.find(g => g.Principal);
            if (alCambiar) alCambiar(p ? p.Archivo : null, imgs.length);
        }

        function cargar() {
            estado('Cargando...');
            $.getJSON(API, {
                action: 'imagenes',
                id: idProd
            }).done(function(r) {
                imgs = r.data || [];
                estado('');
                pintar();
            }).fail(function(xhr) {
                estado('');
                alert(errorDe(xhr, 'No se pudieron cargar las imágenes'));
            });
        }

        function reducir(file, ok, fallo) {
            const u = URL.createObjectURL(file);
            const im = new Image();
            im.onload = function() {
                const e = Math.min(1, MAX_PX / Math.max(im.width, im.height));
                const c = document.createElement('canvas');
                c.width = Math.max(1, Math.round(im.width * e));
                c.height = Math.max(1, Math.round(im.height * e));
                const x = c.getContext('2d');
                const alfa = file.type !== 'image/jpeg';
                if (!alfa) {
                    x.fillStyle = '#fff';
                    x.fillRect(0, 0, c.width, c.height);
                }
                x.drawImage(im, 0, 0, c.width, c.height);
                c.toBlob(b => {
                    URL.revokeObjectURL(u);
                    b ? ok(b) : fallo();
                }, alfa ? 'image/png' : 'image/jpeg', 0.88);
            };
            im.onerror = function() {
                URL.revokeObjectURL(u);
                fallo();
            };
            im.src = u;
        }

        function subirUna(file, fin) {
            if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) {
                fin('«' + file.name + '» no es JPG, PNG, WEBP ni GIF.');
                return;
            }
            reducir(file, function(b) {
                if (b.size > MAX_BYTES) {
                    fin('«' + file.name + '» pesa más de 1.5 MB incluso reducida.');
                    return;
                }
                const fd = new FormData();
                fd.append('action', 'imagen_agregar');
                fd.append('id', idProd);
                fd.append('imagen', b, 'producto.' + (b.type === 'image/png' ? 'png' : 'jpg'));
                $.ajax({
                        url: API,
                        method: 'POST',
                        data: fd,
                        processData: false,
                        contentType: false,
                        dataType: 'json'
                    })
                    .done(r => fin(r.success ? null : (r.error || 'No se pudo guardar.')))
                    .fail(xhr => fin(errorDe(xhr, 'Error al guardar la imagen')));
            }, () => fin('No se pudo leer «' + file.name + '».'));
        }

        function subirVarias(files) {
            const cupo = MAX_IMGS - imgs.length;
            let cola = Array.from(files);
            const errores = [];
            if (cupo <= 0) {
                alert('Cada producto admite hasta ' + MAX_IMGS + ' imágenes. Elimine alguna para agregar otra.');
                return;
            }
            if (cola.length > cupo) {
                errores.push('Solo caben ' + cupo + ' imagen(es) más; se ignoraron ' + (cola.length - cupo) + '.');
                cola = cola.slice(0, cupo);
            }
            ocupado = true;
            $('#galAgregar').prop('disabled', true);
            const total = cola.length;
            (function sig() {
                if (!cola.length) {
                    ocupado = false;
                    $('#galAgregar').prop('disabled', false);
                    estado('');
                    $.getJSON(API, {
                        action: 'imagenes',
                        id: idProd
                    }).done(function(r) {
                        imgs = r.data || [];
                        pintar();
                        avisarCambio();
                    });
                    if (errores.length) alert(errores.join('\n'));
                    return;
                }
                estado('Subiendo ' + (total - cola.length + 1) + ' de ' + total + '...');
                subirUna(cola.shift(), function(err) {
                    if (err) errores.push(err);
                    sig();
                });
            })();
        }

        function enPost(datos, ok) {
            $.post(API, datos, null, 'json').done(function(r) {
                if (!r.success) {
                    alert(r.error || 'No se pudo completar la acción');
                    return;
                }
                $.getJSON(API, {
                    action: 'imagenes',
                    id: idProd
                }).done(function(l) {
                    imgs = l.data || [];
                    pintar();
                    avisarCambio();
                    if (ok) ok();
                });
            }).fail(xhr => alert(errorDe(xhr, 'Error en la operación')));
        }

        // Copia la imagen al portapapeles (como PNG) para pegarla directo en WhatsApp u otro chat
        function copiar(g) {
            const im = new Image();
            im.onload = function() {
                const c = document.createElement('canvas');
                c.width = im.naturalWidth;
                c.height = im.naturalHeight;
                c.getContext('2d').drawImage(im, 0, 0);
                c.toBlob(function(b) {
                    if (!b || !navigator.clipboard || !window.ClipboardItem) {
                        aviso('Su equipo no permite copiar imágenes. Use «Descargar».');
                        return;
                    }
                    navigator.clipboard.write([new ClipboardItem({
                            'image/png': b
                        })])
                        .then(() => aviso('Imagen copiada. Péguela en el chat (Ctrl+V).'))
                        .catch(() => aviso('No se pudo copiar. Use «Descargar».'));
                }, 'image/png');
            };
            im.onerror = () => aviso('No se pudo leer la imagen.');
            im.src = url(g.Archivo);
        }

        function descargar(g) {
            const a = document.createElement('a');
            a.href = url(g.Archivo);
            const ext = (g.Archivo.split('.').pop() || 'jpg');
            a.download = (nombre || 'producto').replace(/[\\/:*?"<>|]+/g, ' ').trim() + '.' + ext;
            document.body.appendChild(a);
            a.click();
            a.remove();
        }

        $(document).off('click.galeria', '#galAgregar').on('click.galeria', '#galAgregar', () => {
            if (!ocupado) $('#galArchivos').trigger('click');
        });
        $(document).off('change.galeria', '#galArchivos').on('change.galeria', '#galArchivos', function() {
            const fs = this.files;
            if (fs && fs.length) subirVarias(fs);
            this.value = '';
        });
        $(document).off('click.galeria', '#galGrid .gal-img').on('click.galeria', '#galGrid .gal-img', function() {
            $('#galeriaVista img').attr('src', $(this).attr('src'));
            $('#galeriaVista').css('display', 'flex');
        });
        $(document).off('click.galeria', '#galeriaVista').on('click.galeria', '#galeriaVista', function() {
            $(this).hide();
        });
        $(document).off('click.galeria', '#galGrid .gal-copiar').on('click.galeria', '#galGrid .gal-copiar', function() {
            copiar(imgs[$(this).data('i')]);
        });
        $(document).off('click.galeria', '#galGrid .gal-bajar').on('click.galeria', '#galGrid .gal-bajar', function() {
            descargar(imgs[$(this).data('i')]);
        });
        $(document).off('click.galeria', '#galGrid .gal-princ').on('click.galeria', '#galGrid .gal-princ', function() {
            enPost({
                action: 'imagen_principal',
                idImagen: imgs[$(this).data('i')].IdProductoGaleria
            }, () => aviso('Imagen principal actualizada.'));
        });
        $(document).off('click.galeria', '#galGrid .gal-del').on('click.galeria', '#galGrid .gal-del', function() {
            if (!confirm('¿Eliminar esta imagen?')) return;
            enPost({
                action: 'imagen_eliminar',
                idImagen: imgs[$(this).data('i')].IdProductoGaleria
            });
        });

        return {
            abrir: function(id, nom, cb) {
                idProd = id;
                nombre = nom || '';
                alCambiar = cb || null;
                imgs = [];
                $('#galNombre').text(nombre);
                $('#galGrid').empty();
                if (!modal || !document.body.contains(modal.el)) modal = M.Modal.init(document.getElementById('galeriaModal'));
                modal.open();
                cargar();
            }
        };
    })();
</script>