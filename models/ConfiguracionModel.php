<?php
require_once __DIR__ . '/../config/conexion.php';

/** Configuración general del negocio: datos, impresión, ISV y numeración autorizada (CAI). Una sola fila. */
class ConfiguracionModel
{
    private const MAX_LOGO = 1048576; // 1 MB

    private static function pdo(): PDO
    {
        $pdo = Conexion::conectar();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    private static function largo(string $s): int
    {
        return preg_match_all('/./us', $s);
    }

    /** true = el módulo de ventas se abre en la Pantalla 2 (mosaicos). Si algo falla devuelve false (pantalla clásica). */
    public static function pantallaVentas2(): bool
    {
        try {
            return (int) self::pdo()->query('SELECT PantallaVentas2 FROM Configuracion ORDER BY IdConfiguracion LIMIT 1')->fetchColumn() === 1;
        } catch (Throwable $e) {
            return false;
        }
    }

    /** Datos actuales (el logo va como data-URI para mostrarlo directo). Si no hay fila devuelve valores por defecto. */
    public static function obtener(): array
    {
        $r = self::pdo()->query('SELECT * FROM Configuracion ORDER BY IdConfiguracion LIMIT 1')->fetch();
        if (!$r) {
            return [
                'IdConfiguracion' => 0,
                'Nombre' => '',
                'Telefono' => '',
                'Direccion' => '',
                'Correo' => '',
                'RTN' => '',
                'Logo' => null,
                'Impresora' => '',
                'Puerto' => '',
                'OpenCashDrawer' => 0,
                'PantallaVentas2' => 0,
                'PorcentajeISV' => '15.00',
                'CAI' => '',
                'PrefijoFactura' => '',
                'RangoInicial' => null,
                'RangoFinal' => null,
                'FechaLimiteEmision' => null,
                'SiguienteNumero' => 1,
                'PrefijoNotaCredito' => '',
                'SiguienteNotaCredito' => 1,
                'PrefijoCotizacion' => 'COT-',
                'SiguienteCotizacion' => 1
            ];
        }
        $logo = $r['Logo'] ?? null;
        if ($logo !== null && $logo !== '') {
            $info = @getimagesizefromstring($logo);
            $r['Logo'] = 'data:' . ($info['mime'] ?? 'image/png') . ';base64,' . base64_encode($logo);
        } else {
            $r['Logo'] = null;
        }
        return $r;
    }

    private static function texto(array $d, string $k, int $max, string $nombre, bool $obligatorio = false): ?string
    {
        $v = trim((string) ($d[$k] ?? ''));
        if ($v === '') {
            if ($obligatorio) {
                throw new InvalidArgumentException($nombre . ' es obligatorio.');
            }
            return null;
        }
        if (self::largo($v) > $max) {
            throw new InvalidArgumentException($nombre . ' no puede pasar de ' . $max . ' caracteres.');
        }
        return $v;
    }

    private static function entero(array $d, string $k, string $nombre, bool $obligatorio, int $min = 1): ?int
    {
        $v = trim((string) ($d[$k] ?? ''));
        if ($v === '') {
            if ($obligatorio) {
                throw new InvalidArgumentException($nombre . ' es obligatorio.');
            }
            return null;
        }
        if (!preg_match('/^\d{1,9}$/', $v) || (int) $v < $min) {
            throw new InvalidArgumentException($nombre . ' debe ser un número entero de ' . $min . ' en adelante.');
        }
        return (int) $v;
    }

    /** Valida y devuelve el contenido de la imagen subida (o null si no se subió). */
    public static function leerLogo(?array $archivo): ?string
    {
        if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('No se pudo subir el logo (código ' . (int) $archivo['error'] . ').');
        }
        if ($archivo['size'] > self::MAX_LOGO) {
            throw new InvalidArgumentException('El logo no puede pesar más de 1 MB.');
        }
        $bin  = (string) file_get_contents($archivo['tmp_name']);
        $info = @getimagesizefromstring($bin);
        if (!$info || !in_array($info['mime'], ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) {
            throw new InvalidArgumentException('El logo debe ser una imagen PNG, JPG, GIF o WEBP.');
        }
        return $bin;
    }

    /** $logo: contenido nuevo; $quitarLogo: borrar el actual; si ambos son nulos/falsos el logo no cambia. */
    public static function guardar(array $d, ?string $logo, bool $quitarLogo, int $idUsuario): void
    {
        $nombre = self::texto($d, 'Nombre', 100, 'El nombre del negocio', true);
        $correo = self::texto($d, 'Correo', 100, 'El correo');
        if ($correo !== null && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('El correo no es válido.');
        }
        $rtn = self::texto($d, 'RTN', 20, 'El RTN');
        if ($rtn !== null && !preg_match('/^[0-9-]{1,20}$/', $rtn)) {
            throw new InvalidArgumentException('El RTN solo puede llevar números y guiones.');
        }
        $isv = trim((string) ($d['PorcentajeISV'] ?? ''));
        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $isv) || (float) $isv > 100) {
            throw new InvalidArgumentException('El ISV debe estar entre 0 y 100.');
        }
        $ri = self::entero($d, 'RangoInicial', 'El rango inicial', false);
        $rf = self::entero($d, 'RangoFinal', 'El rango final', false);
        if ($ri !== null && $rf !== null && $rf < $ri) {
            throw new InvalidArgumentException('El rango final no puede ser menor que el inicial.');
        }
        $limite = trim((string) ($d['FechaLimiteEmision'] ?? ''));
        if ($limite !== '') {
            $f = DateTimeImmutable::createFromFormat('!Y-m-d', $limite);
            if (!$f || $f->format('Y-m-d') !== $limite) {
                throw new InvalidArgumentException('La fecha límite de emisión no es válida.');
            }
        }
        $sigNum = self::entero($d, 'SiguienteNumero', 'El siguiente número de factura', true);
        if ($ri !== null && $rf !== null && ($sigNum < $ri || $sigNum > $rf + 1)) {
            throw new InvalidArgumentException('El siguiente número de factura debe estar dentro del rango autorizado (' . $ri . ' a ' . $rf . ').');
        }
        $datos = [
            ':nom'  => $nombre,
            ':tel'  => self::texto($d, 'Telefono', 50, 'El teléfono'),
            ':dir'  => self::texto($d, 'Direccion', 255, 'La dirección'),
            ':cor'  => $correo,
            ':rtn'  => $rtn,
            ':imp'  => self::texto($d, 'Impresora', 100, 'La impresora'),
            ':pue'  => self::texto($d, 'Puerto', 50, 'El puerto de la impresora'),
            ':cash' => !empty($d['OpenCashDrawer']) && $d['OpenCashDrawer'] !== '0' ? 1 : 0,
            ':pv2'  => !empty($d['PantallaVentas2']) && $d['PantallaVentas2'] !== '0' ? 1 : 0,
            ':isv'  => $isv,
            ':cai'  => self::texto($d, 'CAI', 50, 'El CAI'),
            ':pf'   => self::texto($d, 'PrefijoFactura', 20, 'El prefijo de factura'),
            ':ri'   => $ri,
            ':rf'   => $rf,
            ':lim'  => $limite !== '' ? $limite : null,
            ':sn'   => $sigNum,
            ':pnc'  => self::texto($d, 'PrefijoNotaCredito', 20, 'El prefijo de nota de crédito'),
            ':snc'  => self::entero($d, 'SiguienteNotaCredito', 'El siguiente número de nota de crédito', true),
            ':pco'  => self::texto($d, 'PrefijoCotizacion', 20, 'El prefijo de cotización', true),
            ':sco'  => self::entero($d, 'SiguienteCotizacion', 'El siguiente número de cotización', true),
        ];

        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $id = $pdo->query('SELECT IdConfiguracion FROM Configuracion ORDER BY IdConfiguracion LIMIT 1 FOR UPDATE')->fetchColumn();
            $cols = 'Nombre=:nom, Telefono=:tel, Direccion=:dir, Correo=:cor, RTN=:rtn, Impresora=:imp, Puerto=:pue,
                     OpenCashDrawer=:cash, PantallaVentas2=:pv2, PorcentajeISV=:isv, CAI=:cai, PrefijoFactura=:pf, RangoInicial=:ri, RangoFinal=:rf,
                     FechaLimiteEmision=:lim, SiguienteNumero=:sn, PrefijoNotaCredito=:pnc, SiguienteNotaCredito=:snc,
                     PrefijoCotizacion=:pco, SiguienteCotizacion=:sco';
            if ($logo !== null) {
                $cols .= ', Logo=:logo';
            } elseif ($quitarLogo) {
                $cols .= ', Logo=NULL';
            }
            if ($id) {
                $stmt = $pdo->prepare("UPDATE Configuracion SET $cols, user_modify=:u WHERE IdConfiguracion=:id");
                $datos[':id'] = (int) $id;
            } else {
                $stmt = $pdo->prepare("INSERT INTO Configuracion SET $cols, user_create=:u");
            }
            $datos[':u'] = $idUsuario;
            if ($logo !== null) {
                $stmt->bindValue(':logo', $logo, PDO::PARAM_LOB);
                unset($datos[':logo']);
            }
            foreach ($datos as $k => $v) {
                $stmt->bindValue($k, $v, $v === null ? PDO::PARAM_NULL : (is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR));
            }
            $stmt->execute();
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
