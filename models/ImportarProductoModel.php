<?php
require_once __DIR__ . '/../config/conexion.php';

/**
 * Modelo de importación masiva de productos (POS_SMARTVENTA).
 *
 * El navegador lee el Excel y manda las filas como TEXTO; aquí se valida TODO de nuevo
 * (nunca se confía en lo que llega) y se guarda igual que ProductoModel::guardar():
 *  - mismas reglas (precios >= 0, mayorista <= venta, códigos únicos)
 *  - auditoría user_create
 *  - el stock inicial queda en el kardex (MovimientoInventario)
 *
 * Códigos repetidos: nunca se duplican ni se pisan. Si el código ya existe en la base
 * (aunque el producto esté dado de baja) o se repite dentro del archivo, esa fila se OMITE
 * y se informa. Importar dos veces el mismo archivo es seguro.
 */
class ImportarProductoModel
{
    public const MAX_VALIDAR  = 5000;   // filas por archivo
    public const MAX_IMPORTAR = 500;    // filas por envío (el navegador manda de a 200)

    private const MAX_PRECIO   = 9999999999.99;  // DECIMAL(12,2)
    private const MAX_CANTIDAD = 999999999.999;  // DECIMAL(12,3)

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    /** Cantidad de caracteres UTF-8 (no depende de mbstring). */
    public static function largo(string $s): int
    {
        return (int) preg_match_all('/./us', $s);
    }

    /**
     * Clave de comparación: minúsculas, sin tildes y con espacios simples.
     * Es el mismo criterio de la base (collation sin distinción de mayúsculas ni tildes).
     */
    public static function clave(string $s): string
    {
        $s = preg_replace('/\s+/u', ' ', trim($s));
        return strtolower(strtr($s, [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
            'ñ' => 'n',
            'Á' => 'a',
            'É' => 'e',
            'Í' => 'i',
            'Ó' => 'o',
            'Ú' => 'u',
            'Ü' => 'u',
            'Ñ' => 'n',
        ]));
    }

    /** Texto limpio: sin caracteres de control y con espacios simples. */
    private static function texto($v): string
    {
        if (!is_scalar($v)) {
            return '';
        }
        $s = preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $v);
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    /* =====================================================================
     *  DATOS PARA ARMAR LA PLANTILLA (hoja "Listas")
     * ===================================================================== */
    public static function plantilla(): array
    {
        $pdo = self::pdo();
        return [
            'categorias' => $pdo->query('SELECT Descripcion FROM Categoria WHERE Estado = 1 ORDER BY Descripcion')->fetchAll(PDO::FETCH_COLUMN),
            'unidades'   => $pdo->query('SELECT Prefijo, Nombre FROM Unidad WHERE Estado = 1 ORDER BY Nombre')->fetchAll(),
        ];
    }

    /* =====================================================================
     *  VALIDAR (no guarda nada)
     *  $filas: [{fila, codigo, nombre, categoria, unidad, precioCompra, precioVenta,
     *            precioMayorista, aplicaISV, stock, stockMinimo}]  (todo texto)
     * ===================================================================== */
    public static function validar(array $filas, bool $crearCategorias): array
    {
        [$res] = self::analizar(self::pdo(), $filas, $crearCategorias);
        $out = array_map([self::class, 'salida'], $res);
        return ['filas' => $out, 'resumen' => self::resumen($out)];
    }

    /* =====================================================================
     *  IMPORTAR (guarda las filas que pasan la validación)
     *  Un envío = UNA transacción. Si algo inesperado falla, no se guarda nada de ese envío
     *  y sus filas se informan con error; los demás envíos no se afectan.
     * ===================================================================== */
    public static function importar(array $filas, bool $crearCategorias, int $idUsuario): array
    {
        $pdo = self::pdo();
        [$res, $cats] = self::analizar($pdo, $filas, $crearCategorias);

        $pendientes = array_keys(array_filter($res, fn($r) => $r['estado'] === 'ok'));
        if ($pendientes) {
            try {
                $pdo->beginTransaction();
                self::guardarFilas($pdo, $res, $pendientes, $cats, $idUsuario);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('[ImportarProducto] ' . $e->getMessage());
                foreach ($pendientes as $i) {
                    $res[$i]['estado']  = 'error';
                    $res[$i]['mensaje'] = 'No se guardó este grupo de filas: ' . $e->getMessage();
                }
            }
        }

        $out = array_map(fn($r) => [
            'fila' => $r['fila'],
            'estado' => $r['estado'],
            'mensaje' => $r['mensaje'],
        ], $res);
        return ['filas' => $out, 'resumen' => self::resumen($out)];
    }

    /* =====================================================================
     *  INTERNOS
     * ===================================================================== */

    private static function guardarFilas(PDO $pdo, array &$res, array $indices, array $cats, int $idUsuario): void
    {
        $insProd = $pdo->prepare(
            'INSERT INTO Producto
                (IdCategoria, IdUnidad, Codigo, Nombre, PrecioCompra, PrecioVenta, PrecioMayorista,
                 AplicaISV, Stock, StockMinimo, user_create)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insKardex = $pdo->prepare(
            "INSERT INTO MovimientoInventario
                (IdProducto, TipoMovimiento, Cantidad, StockResultante, Observacion, user_create)
             VALUES (?, 'Ajuste', ?, ?, 'Stock inicial (importación Excel)', ?)"
        );
        $insCat = $pdo->prepare('INSERT INTO Categoria (Descripcion, user_create) VALUES (?, ?)');

        $nuevas = []; // categorías creadas en este envío: clave => IdCategoria

        foreach ($indices as $i) {
            $v = $res[$i]['v'];
            $claveCat = self::clave($v['categoria']);
            $pdo->exec('SAVEPOINT fila_imp');
            try {
                // Categoría: la existente, la creada hace un momento o una nueva
                $idCat = $res[$i]['idCategoria'] ?? ($nuevas[$claveCat] ?? null);
                $creada = false;
                if ($idCat === null) {
                    try {
                        $insCat->execute([$v['categoria'], $idUsuario]);
                        $idCat = (int) $pdo->lastInsertId();
                        $creada = true;
                    } catch (PDOException $e) {
                        if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                            throw $e;
                        }
                        // Otra persona la creó justo ahora: se usa esa
                        $q = $pdo->prepare('SELECT IdCategoria, Estado FROM Categoria WHERE Descripcion = ?');
                        $q->execute([$v['categoria']]);
                        $c = $q->fetch();
                        if (!$c || (int) $c['Estado'] !== 1) {
                            throw new InvalidArgumentException('La categoría "' . $v['categoria'] . '" no está disponible.');
                        }
                        $idCat = (int) $c['IdCategoria'];
                    }
                }

                $insProd->execute([
                    $idCat,
                    $res[$i]['idUnidad'],
                    $v['codigo'],
                    $v['nombre'],
                    $v['precioCompra'],
                    $v['precioVenta'],
                    $v['precioMayorista'],
                    $v['aplicaISV'],
                    $v['stock'],
                    $v['stockMinimo'],
                    $idUsuario,
                ]);
                $idProducto = (int) $pdo->lastInsertId();

                if ($v['stock'] > 0) {
                    $insKardex->execute([$idProducto, $v['stock'], $v['stock'], $idUsuario]);
                }

                $pdo->exec('RELEASE SAVEPOINT fila_imp');
                if ($creada) {
                    $nuevas[$claveCat] = $idCat;   // solo se recuerda si la fila quedó guardada
                }
                $res[$i]['estado']  = 'importado';
                $res[$i]['mensaje'] = '';
            } catch (PDOException $e) {
                $pdo->exec('ROLLBACK TO SAVEPOINT fila_imp');
                if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                    // Alguien lo creó entre la validación y el guardado: se omite, no se duplica
                    $res[$i]['estado']  = 'existe';
                    $res[$i]['mensaje'] = 'Ya existe un producto con ese código.';
                } else {
                    throw $e;
                }
            } catch (InvalidArgumentException $e) {
                $pdo->exec('ROLLBACK TO SAVEPOINT fila_imp');
                $res[$i]['estado']  = 'error';
                $res[$i]['mensaje'] = $e->getMessage();
            }
        }
    }

    /**
     * Revisa todas las filas. Estados: ok | error | existe | duplicado.
     * @return array{0: array, 1: array}  [filas analizadas, categorías existentes (clave => fila)]
     */
    private static function analizar(PDO $pdo, array $filas, bool $crear): array
    {
        // Catálogos (una sola consulta cada uno)
        $cats = [];
        foreach ($pdo->query('SELECT IdCategoria, Descripcion, Estado FROM Categoria') as $r) {
            $cats[self::clave($r['Descripcion'])] = $r;
        }
        $unis = [];
        $listaUnis = $pdo->query('SELECT IdUnidad, Prefijo, Nombre, Estado FROM Unidad')->fetchAll();
        foreach ($listaUnis as $r) {            // primero por nombre ...
            $unis[self::clave($r['Nombre'])] = $r;
        }
        foreach ($listaUnis as $r) {            // ... y el prefijo manda si coincide con otro nombre
            $unis[self::clave($r['Prefijo'])] = $r;
        }

        $res = [];
        $vistos = [];   // clave de código => fila donde apareció primero
        foreach ($filas as $f) {
            [$v, $err, $raw] = self::normalizar($f);
            $r = [
                'fila' => (int) $f['fila'],
                'estado' => 'ok',
                'mensaje' => '',
                'aviso' => '',
                'v' => $v,
                'raw' => $raw,
                'idCategoria' => null,
                'idUnidad' => null,
                'categoriaNueva' => false,
                'unidadTxt' => $raw['unidad'],
            ];

            // Categoría y unidad
            if ($raw['categoria'] !== '' && self::largo($raw['categoria']) <= 100) {
                $c = $cats[self::clave($raw['categoria'])] ?? null;
                if ($c && (int) $c['Estado'] === 1) {
                    $r['idCategoria'] = (int) $c['IdCategoria'];
                    $r['v']['categoria'] = $c['Descripcion'];
                } elseif ($c) {
                    $err[] = 'La categoría "' . $raw['categoria'] . '" está dada de baja';
                } elseif ($crear) {
                    $r['categoriaNueva'] = true;
                } else {
                    $err[] = 'La categoría "' . $raw['categoria'] . '" no existe';
                }
            }
            if ($raw['unidad'] !== '') {
                $u = $unis[self::clave($raw['unidad'])] ?? null;
                if ($u && (int) $u['Estado'] === 1) {
                    $r['idUnidad']  = (int) $u['IdUnidad'];
                    $r['unidadTxt'] = $u['Nombre'];
                } elseif ($u) {
                    $err[] = 'La unidad "' . $raw['unidad'] . '" está dada de baja';
                } else {
                    $err[] = 'La unidad "' . $raw['unidad'] . '" no existe (use el prefijo o el nombre de la hoja Listas)';
                }
            }

            // Código repetido dentro del mismo archivo: queda la primera aparición
            $dup = false;
            if ($raw['codigo'] !== '' && self::largo($raw['codigo']) <= 50) {
                $k = self::clave($raw['codigo']);
                if (isset($vistos[$k])) {
                    $dup = true;
                    $r['estado']  = 'duplicado';
                    $r['mensaje'] = 'Código repetido: ya aparece en la fila ' . $vistos[$k];
                } else {
                    $vistos[$k] = $r['fila'];
                }
            }

            if (!$dup) {
                if ($err) {
                    $r['estado']  = 'error';
                    $r['mensaje'] = implode('; ', $err);
                } elseif ($r['v']['precioVenta'] !== null) {
                    if ($r['v']['precioVenta'] == 0) {
                        $r['aviso'] = 'Precio de venta en 0';
                    } elseif ($r['v']['precioVenta'] < $r['v']['precioCompra']) {
                        $r['aviso'] = 'El precio de venta es menor al de compra';
                    }
                }
            }
            $res[] = $r;
        }

        // ¿El código ya existe en la base? (cualquier estado: el código es único aunque esté de baja)
        $porCodigo = [];   // clave => índice de $res
        foreach ($res as $i => $r) {
            if ($r['estado'] !== 'duplicado' && $r['raw']['codigo'] !== '' && self::largo($r['raw']['codigo']) <= 50) {
                $porCodigo[self::clave($r['raw']['codigo'])] = $i;
            }
        }
        foreach (array_chunk(array_keys($porCodigo), 500) as $grupo) {
            $codigos = array_map(fn($k) => $res[$porCodigo[$k]]['raw']['codigo'], $grupo);
            $in = implode(',', array_fill(0, count($codigos), '?'));

            $q = $pdo->prepare("SELECT Codigo, Nombre, Estado FROM Producto WHERE Codigo IN ($in)");
            $q->execute($codigos);
            foreach ($q->fetchAll() as $p) {
                $i = $porCodigo[self::clave($p['Codigo'])] ?? null;
                if ($i !== null) {
                    $res[$i]['estado']  = 'existe';
                    $res[$i]['mensaje'] = 'Ya existe: ' . $p['Nombre'] . ((int) $p['Estado'] === 0 ? ' (dado de baja)' : '');
                    $res[$i]['aviso']   = '';
                }
            }

            // El código tampoco puede ser el código de barras de una presentación (caja)
            $q = $pdo->prepare("SELECT Codigo FROM ProductoPresentacion WHERE Codigo IN ($in)");
            $q->execute($codigos);
            foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $cod) {
                $i = $porCodigo[self::clave($cod)] ?? null;
                if ($i !== null && $res[$i]['estado'] !== 'existe') {
                    $msg = 'Ese código ya es el código de barras de una presentación';
                    $res[$i]['estado']  = 'error';
                    $res[$i]['mensaje'] = $res[$i]['mensaje'] === '' ? $msg : $res[$i]['mensaje'] . '; ' . $msg;
                    $res[$i]['aviso']   = '';
                }
            }
        }

        return [$res, $cats];
    }

    /**
     * Valida el formato de UNA fila (sin tocar la base).
     * @return array{0: array, 1: string[], 2: array}  [valores normalizados, errores, textos limpios]
     */
    private static function normalizar(array $f): array
    {
        $raw = [];
        foreach (['codigo', 'nombre', 'categoria', 'unidad', 'precioCompra', 'precioVenta', 'precioMayorista', 'aplicaISV', 'stock', 'stockMinimo'] as $k) {
            $raw[$k] = self::texto($f[$k] ?? '');
        }
        $err = [];

        if ($raw['codigo'] === '') {
            $err[] = 'Falta el código';
        } elseif (self::largo($raw['codigo']) > 50) {
            $err[] = 'El código supera los 50 caracteres';
        }
        if ($raw['nombre'] === '') {
            $err[] = 'Falta el nombre';
        } elseif (self::largo($raw['nombre']) > 150) {
            $err[] = 'El nombre supera los 150 caracteres';
        }
        if ($raw['categoria'] === '') {
            $err[] = 'Falta la categoría';
        } elseif (self::largo($raw['categoria']) > 100) {
            $err[] = 'La categoría supera los 100 caracteres';
        }
        if ($raw['unidad'] === '') {
            $err[] = 'Falta la unidad';
        }

        $v = [
            'codigo' => $raw['codigo'],
            'nombre' => $raw['nombre'],
            'categoria' => $raw['categoria'],
            'precioCompra' => 0.0,
            'precioVenta' => null,
            'precioMayorista' => null,
            'aplicaISV' => 1,
            'stock' => 0.0,
            'stockMinimo' => 0.0,
        ];

        // Campos numéricos que no se pudieron leer: se muestran con el texto original
        $fallo = [];
        $num = function (string $campo, string $etiqueta, float $max, int $dec) use (&$err, &$fallo, $raw) {
            try {
                return self::numero($raw[$campo], $etiqueta, $max, $dec);
            } catch (InvalidArgumentException $e) {
                $err[] = $e->getMessage();
                $fallo[$campo] = true;
                return false;
            }
        };

        $pc = $num('precioCompra', 'El precio de compra', self::MAX_PRECIO, 2);
        if ($pc !== false) {
            $v['precioCompra'] = $pc ?? 0.0;
        }

        $pv = $num('precioVenta', 'El precio de venta', self::MAX_PRECIO, 2);
        if ($pv === null) {
            $err[] = 'Falta el precio de venta';
        } elseif ($pv !== false) {
            $v['precioVenta'] = $pv;
        }

        $pm = $num('precioMayorista', 'El precio mayorista', self::MAX_PRECIO, 2);
        if ($pm !== false && $pm !== null && $pm > 0) {
            if ($v['precioVenta'] !== null && $pm > $v['precioVenta']) {
                $err[] = 'El precio mayorista no puede ser mayor al precio de venta';
                $fallo['precioMayorista'] = true;
            } else {
                $v['precioMayorista'] = $pm;
            }
        }

        $st = $num('stock', 'El stock inicial', self::MAX_CANTIDAD, 3);
        if ($st !== false) {
            $v['stock'] = $st ?? 0.0;
        }
        $sm = $num('stockMinimo', 'El stock mínimo', self::MAX_CANTIDAD, 3);
        if ($sm !== false) {
            $v['stockMinimo'] = $sm ?? 0.0;
        }

        $k = self::clave($raw['aplicaISV']);
        if ($k === '' || in_array($k, ['si', 's', '1', 'x', 'true', 'yes', 'y', 'verdadero', 'aplica', 'gravado'], true)) {
            $v['aplicaISV'] = 1;
        } elseif (in_array($k, ['no', 'n', '0', 'false', 'falso', 'exento', 'exenta'], true)) {
            $v['aplicaISV'] = 0;
        } else {
            $err[] = 'Aplica ISV debe ser SI o NO';
            $fallo['aplicaISV'] = true;
        }

        $v['_fallo'] = $fallo;
        return [$v, $err, $raw];
    }

    /**
     * Número en texto: 500, 500.5, 1,500.50. La coma decimal (450,50) se rechaza
     * para no guardar un monto equivocado. Vacío = null.
     */
    private static function numero(string $txt, string $etiqueta, float $max, int $dec): ?float
    {
        $t = preg_replace('/^(?:lps?\.?|l\.?|\$)\s*/iu', '', trim($txt));
        $t = str_replace(' ', '', $t);
        if ($t === '') {
            return null;
        }
        if ($t[0] === '-') {
            throw new InvalidArgumentException("$etiqueta no puede ser negativo");
        }
        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $t)) {
            $t = str_replace(',', '', $t);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $t)) {
            throw new InvalidArgumentException("$etiqueta: use punto para los decimales (1500.50)");
        } elseif (!preg_match('/^\d+(\.\d+)?$/', $t)) {
            throw new InvalidArgumentException("$etiqueta no es un número válido");
        }
        $v = round((float) $t, $dec);
        if ($v > $max) {
            throw new InvalidArgumentException("$etiqueta es demasiado grande");
        }
        return $v;
    }

    /** Fila lista para mandar al navegador (valores normalizados; lo que no se pudo leer, con su texto original). */
    private static function salida(array $r): array
    {
        $v = $r['v'];
        $raw = $r['raw'];
        $num = fn(string $k) => isset($v['_fallo'][$k]) ? $raw[$k] : ($v[$k] ?? '');
        return [
            'fila'            => $r['fila'],
            'estado'          => $r['estado'],
            'mensaje'         => $r['mensaje'],
            'aviso'           => $r['aviso'],
            'codigo'          => $v['codigo'],
            'nombre'          => $v['nombre'],
            'categoria'       => $v['categoria'],
            'categoriaNueva'  => $r['categoriaNueva'],
            'unidad'          => $r['unidadTxt'],
            'precioCompra'    => $num('precioCompra'),
            'precioVenta'     => $num('precioVenta'),
            'precioMayorista' => $num('precioMayorista'),
            'aplicaISV'       => $num('aplicaISV'),
            'stock'           => $num('stock'),
            'stockMinimo'     => $num('stockMinimo'),
        ];
    }

    private static function resumen(array $filas): array
    {
        $r = ['total' => count($filas), 'ok' => 0, 'existe' => 0, 'error' => 0, 'duplicado' => 0, 'importado' => 0, 'categoriasNuevas' => 0];
        $cats = [];
        foreach ($filas as $f) {
            $r[$f['estado']] = ($r[$f['estado']] ?? 0) + 1;
            if (!empty($f['categoriaNueva']) && $f['estado'] === 'ok') {
                $cats[self::clave($f['categoria'])] = true;
            }
        }
        $r['categoriasNuevas'] = count($cats);
        return $r;
    }
}
