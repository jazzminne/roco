<?php
declare(strict_types=1);
require dirname(__DIR__) . '/blog/app/nucleo.php';

function salida(array $d, int $c = 200): never { http_response_code($c); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function mal(string $m, int $c = 422, array $mas = []): never { salida(['error' => $m] + $mas, $c); }
function texto(array $d, string $k, int $max): string { $x = $d[$k] ?? ''; return is_string($x) ? mb_substr(trim(preg_replace('/\s+/u', ' ', $x) ?? ''), 0, $max) : ''; }
function correo(array $d): string { $c = strtolower(texto($d, 'correo', 190)); if (!filter_var($c, FILTER_VALIDATE_EMAIL)) mal('Revisa el correo.'); return $c; }
function clave(array $d): string { $c = $d['clave'] ?? ''; if (!is_string($c) || mb_strlen($c) < 10) mal('La contraseña necesita 10 letras o más.'); if (strlen($c) > 72) mal('La contraseña es demasiado larga.'); return password_hash($c, PASSWORD_DEFAULT); }
function yo_corto(array $u): array { return ['yo' => ['nombre' => $u['nombre'], 'admin' => (bool) $u['admin']], 'ficha' => $_SESSION['ficha']]; }
function resumen_art(array $a): array {
    return ['id' => $a['id'], 'titulo' => $a['titulo'], 'foto' => $a['foto'], 'slug' => $a['slug'], 'slugVivo' => $a['slug_vivo'], 'publicado' => $a['vivo'] !== null, 'fecha' => fecha_larga($a['publicado'] ?? $a['creado']),
        'cambios' => $a['vivo'] !== null && json_decode($a['vivo'], true) != contenido($a), 'version' => $a['version'], 'fijo' => $a['publicado'] !== null];
}
/** Limita los intentos fallidos: 6 por correo y conexión, 40 por conexión, cada 15 minutos. */
function frenar(string $c, bool $fallo = false): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? ''; $llaves = [hash('sha256', "$ip|$c") => 6, hash('sha256', $ip) => 40];
    if ($fallo) { foreach ($llaves as $k => $_) q('INSERT INTO intentos VALUES (?, ?)', [$k, time()]); return; }
    q('DELETE FROM intentos WHERE cuando < ?', [time() - 900]);
    foreach ($llaves as $k => $n) if (fila('SELECT COUNT(*) n FROM intentos WHERE quien = ?', [$k])['n'] >= $n) mal('Demasiados intentos. Espera 15 minutos y prueba otra vez.', 429);
}
function enlace(int $id): string {
    q('DELETE FROM invitaciones WHERE usuario = ? OR expira < ?', [$id, time()]);
    $t = bin2hex(random_bytes(32));
    q('INSERT INTO invitaciones VALUES (?, ?, ?)', [hash('sha256', $t), $id, time() + 3 * 86400]);
    return (es_local() ? 'http://' . $_SERVER['HTTP_HOST'] : DOMINIO) . '/panel-blog/#acceso=' . $t;
}
function articulo(array $d): array { return fila('SELECT * FROM articulos WHERE id = ?', [(int) ($d['id'] ?? 0)]) ?? mal('Ese artículo ya no existe.', 404); }

try {
    sesion(); cabeceras_panel();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') mal('Solicitud no válida.', 405);
    $a = (string) ($_GET['a'] ?? '');
    if ($a === 'ficha') { $u = yo(); salida(['ficha' => $_SESSION['ficha'], 'yo' => $u ? ['nombre' => $u['nombre'], 'admin' => (bool) $u['admin']] : null]); }
    if (!hash_equals($_SESSION['ficha'], (string) ($_SERVER['HTTP_X_FICHA'] ?? ''))) mal('Recarga la página e intenta otra vez.', 419);
    $d = $a === 'subir' ? $_POST : json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($d)) mal('Solicitud no válida.', 400);

    if ($a === 'instalar') {
        if (!toca_instalar()) mal('El panel ya está instalado.', 403);
        frenar('instalar');
        $f = carpeta() . '/clave-de-instalacion.txt';
        if (!hash_equals(trim((string) file_get_contents($f)), texto($d, 'instalacion', 60))) { frenar('instalar', true); mal('La clave de instalación no coincide.'); }
        $n = texto($d, 'nombre', 80); $c = correo($d); $h = clave($d);
        if ($n === '') mal('Escribe tu nombre.');
        q('INSERT INTO usuarios (nombre, correo, clave, admin, sello) VALUES (?, ?, ?, 1, ?) ON CONFLICT(correo) DO UPDATE SET nombre = excluded.nombre, clave = excluded.clave, admin = 1, sello = excluded.sello', [$n, $c, $h, bin2hex(random_bytes(16))]);
        foreach (['clave-de-instalacion.txt', 'recuperar', 'recuperar.txt'] as $x) if (is_file(carpeta() . '/' . $x)) unlink(carpeta() . '/' . $x);
        $u = fila('SELECT * FROM usuarios WHERE correo = ?', [$c]); iniciar($u); salida(yo_corto($u));
    }
    if ($a === 'entrar') {
        $c = strtolower(texto($d, 'correo', 190)); frenar($c);
        $u = fila('SELECT * FROM usuarios WHERE correo = ?', [$c]);
        $bien = password_verify(is_string($d['clave'] ?? null) ? $d['clave'] : '', $u && $u['clave'] !== '' ? $u['clave'] : '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        if (!$bien || !$u || $u['clave'] === '') { frenar($c, true); mal('El correo o la contraseña no coinciden.', 401); }
        iniciar($u); salida(yo_corto($u));
    }
    if ($a === 'aceptar') {
        frenar('aceptar');
        $i = fila('SELECT * FROM invitaciones WHERE huella = ? AND expira > ?', [hash('sha256', texto($d, 'acceso', 100)), time()]);
        if (!$i) { frenar('aceptar', true); mal('Este enlace ya se usó o venció. Pide uno nuevo.'); }
        q('UPDATE usuarios SET clave = ?, sello = ? WHERE id = ?', [clave($d), bin2hex(random_bytes(16)), $i['usuario']]);
        q('DELETE FROM invitaciones WHERE usuario = ?', [$i['usuario']]);
        $u = fila('SELECT * FROM usuarios WHERE id = ?', [$i['usuario']]); iniciar($u); salida(yo_corto($u));
    }

    $yo = yo() ?? mal('Tu sesión terminó.', 401);
    switch ($a) {
        case 'salir': $_SESSION = []; session_regenerate_id(true); $_SESSION['ficha'] = bin2hex(random_bytes(32)); salida(['ficha' => $_SESSION['ficha']]);
        case 'lista': salida(['lista' => array_map('resumen_art', q('SELECT * FROM articulos ORDER BY COALESCE(publicado, creado) DESC, id DESC')->fetchAll())]);
        case 'crear': q('INSERT INTO articulos (creado) VALUES (?)', [hoy()]); $d['id'] = (int) db()->lastInsertId(); // sigue en "leer"
        case 'leer': $x = articulo($d); salida(['articulo' => contenido($x) + resumen_art($x)]);
        case 'guardar':
            $x = articulo($d);
            $slug = $x['publicado'] !== null ? $x['slug'] : texto($d, 'slug', 80);
            if ($slug !== '' && !slug_valido($slug)) mal('La dirección solo puede llevar letras sin acento, números y guiones.');
            $f = texto($d, 'foto', 200); if ($f !== '' && !foto($f)) mal('Esa foto ya no existe.');
            $html = is_string($d['cuerpo'] ?? null) ? $d['cuerpo'] : ''; if (strlen($html) > 500000) mal('El artículo es demasiado largo.');
            $n = q('UPDATE articulos SET slug = ?, titulo = ?, resumen = ?, foto = ?, alt = ?, encuadre = ?, gtitulo = ?, gdesc = ?, cuerpo = ?, version = version + 1 WHERE id = ? AND version = ?',
                [$slug, texto($d, 'titulo', 160), texto($d, 'resumen', 400), $f, texto($d, 'alt', 200), max(0, min(100, (int) ($d['encuadre'] ?? 50))), texto($d, 'gtitulo', 160), texto($d, 'gdesc', 400), limpiar($html), $x['id'], (int) ($d['version'] ?? 0)])->rowCount();
            if (!$n) mal('Este artículo se cambió en otra ventana.', 409);
            salida(['articulo' => resumen_art(articulo($d))]);
        case 'publicar':
            $x = articulo($d);
            if ($x['version'] !== (int) ($d['version'] ?? 0)) mal('Este artículo se cambió en otra ventana.', 409);
            $falta = array_keys(array_filter(['título' => $x['titulo'] === '', 'resumen' => $x['resumen'] === '', 'foto principal con su texto' => !foto($x['foto']) || $x['alt'] === '',
                'contenido' => palabras($x['cuerpo']) < 30, 'descripción para Google' => mb_strlen($x['gdesc']) < 70, 'dirección' => !slug_valido($x['slug'])]));
            if ($falta) mal('Falta: ' . implode(', ', $falta) . '.');
            if (fila('SELECT id FROM articulos WHERE slug_vivo = ? AND id <> ?', [$x['slug'], $x['id']])) mal('Ya hay otro artículo con esa dirección. Cámbiala un poco.');
            $c = json_encode(contenido($x), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            q('UPDATE articulos SET vivo = ?, slug_vivo = slug, publicado = COALESCE(publicado, ?), actualizado = ? WHERE id = ?', [$c, hoy(), hoy(), $x['id']]);
            salida(['articulo' => resumen_art(articulo($d))]);
        case 'quitar': $x = articulo($d); q('UPDATE articulos SET vivo = NULL WHERE id = ?', [$x['id']]); salida(['articulo' => resumen_art(articulo($d))]);
        case 'borrar': $x = articulo($d); if ($x['vivo'] !== null) mal('Primero quítalo del blog.'); q('DELETE FROM articulos WHERE id = ?', [$x['id']]); salida(['ok' => true]);
        case 'fotos': salida(['fotos' => array_merge(array_map(fn($f) => ['src' => "/blog/fotos/{$f['nombre']}.webp", 'mini' => '/blog/fotos/' . $f['nombre'] . ($f['ancho'] > 800 ? '-800' : '') . '.webp'], q('SELECT * FROM fotos ORDER BY subida DESC, rowid DESC LIMIT 200')->fetchAll()),
            array_map(fn($s) => ['src' => $s, 'mini' => $s], array_keys(FOTOS_SITIO)))]);
        case 'subir':
            $f = $_FILES['foto'] ?? null;
            if (!$f || !is_int($f['error']) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) mal('No se pudo subir la foto. Prueba con una más ligera.');
            $r = guardar_foto($f['tmp_name'], (string) $f['name']);
            salida(['foto' => $r]);
    }

    if (!$yo['admin']) mal('No tienes permiso para hacer esto.', 403);
    switch ($a) {
        case 'accesos': salida(['personas' => array_map(fn($u) => ['id' => $u['id'], 'nombre' => $u['nombre'], 'correo' => $u['correo'], 'admin' => (bool) $u['admin'], 'activo' => $u['clave'] !== '', 'yo' => $u['id'] === $yo['id']], q('SELECT * FROM usuarios ORDER BY admin DESC, nombre')->fetchAll())]);
        case 'invitar':
            $n = texto($d, 'nombre', 80); $c = correo($d); if ($n === '') mal('Escribe el nombre.');
            if (fila('SELECT id FROM usuarios WHERE correo = ?', [$c])) mal('Ese correo ya tiene acceso.');
            q('INSERT INTO usuarios (nombre, correo, sello) VALUES (?, ?, ?)', [$n, $c, bin2hex(random_bytes(16))]);
            salida(['enlace' => enlace((int) db()->lastInsertId())]);
        case 'enlace': $u = fila('SELECT id FROM usuarios WHERE id = ?', [(int) ($d['id'] ?? 0)]) ?? mal('Esa persona ya no tiene acceso.', 404); salida(['enlace' => enlace($u['id'])]);
        case 'retirar': if ((int) ($d['id'] ?? 0) === $yo['id']) mal('No puedes quitar tu propio acceso.'); q('DELETE FROM usuarios WHERE id = ?', [(int) ($d['id'] ?? 0)]); salida(['ok' => true]);
    }
    mal('Solicitud no válida.', 404);
} catch (DomainException $x) { mal($x->getMessage());
} catch (Throwable $x) { error_log('Panel ROCO: ' . $x->getMessage() . ' en ' . $x->getFile() . ':' . $x->getLine()); mal('Algo falló en el servidor. Intenta otra vez.', 500); }
