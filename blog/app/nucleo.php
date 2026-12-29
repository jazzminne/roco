<?php
// Base del blog: datos, seguridad y fotos. No imprime nada por sí solo.
declare(strict_types=1);
date_default_timezone_set('America/Mazatlan');
ini_set('display_errors', '0');

const DOMINIO = 'https://www.rocomuebleria.com';
const WHATSAPP = '523241063196';

/** Carpeta privada, fuera de public_html: las actualizaciones del sitio no la tocan. */
function carpeta(string $sub = ''): string {
    static $base = null;
    $base ??= getenv('ROCO_DATOS') ?: dirname(__DIR__, 3) . '/roco-datos';
    $ruta = $base . ($sub === '' ? '' : '/' . $sub);
    if (!is_dir($ruta) && !@mkdir($ruta, 0700, true) && !is_dir($ruta)) {
        throw new RuntimeException('No se pudo crear la carpeta privada del blog.');
    }
    return $ruta;
}

function db(): PDO {
    static $db = null;
    if ($db) return $db;
    $db = new PDO('sqlite:' . carpeta() . '/blog.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $db->exec('PRAGMA busy_timeout = 5000; PRAGMA foreign_keys = ON;');
    $db->exec("CREATE TABLE IF NOT EXISTS articulos (
        id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT NOT NULL DEFAULT '', titulo TEXT NOT NULL DEFAULT '', resumen TEXT NOT NULL DEFAULT '',
        foto TEXT NOT NULL DEFAULT '', alt TEXT NOT NULL DEFAULT '', encuadre INTEGER NOT NULL DEFAULT 50,
        gtitulo TEXT NOT NULL DEFAULT '', gdesc TEXT NOT NULL DEFAULT '', cuerpo TEXT NOT NULL DEFAULT '',
        creado TEXT NOT NULL, publicado TEXT, actualizado TEXT, vivo TEXT, slug_vivo TEXT UNIQUE, version INTEGER NOT NULL DEFAULT 1);
      CREATE TABLE IF NOT EXISTS fotos (nombre TEXT PRIMARY KEY, ancho INTEGER NOT NULL, alto INTEGER NOT NULL, subida TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS usuarios (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, correo TEXT NOT NULL UNIQUE COLLATE NOCASE,
        clave TEXT NOT NULL DEFAULT '', admin INTEGER NOT NULL DEFAULT 0, sello TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS invitaciones (huella TEXT PRIMARY KEY, usuario INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE, expira INTEGER NOT NULL);
      CREATE TABLE IF NOT EXISTS intentos (quien TEXT NOT NULL, cuando INTEGER NOT NULL);");
    return $db;
}
function q(string $sql, array $v = []): PDOStatement { $s = db()->prepare($sql); $s->execute($v); return $s; }
function fila(string $sql, array $v = []): ?array { return q($sql, $v)->fetch() ?: null; }

function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function hoy(): string { return date('Y-m-d H:i:s'); }
function es_local(): bool { return (bool) preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? ''); }
function v(string $archivo): string { return $archivo . '?v=' . (@filemtime(dirname(__DIR__, 2) . $archivo) ?: 1); }

const CAMPOS = ['slug', 'titulo', 'resumen', 'foto', 'alt', 'encuadre', 'gtitulo', 'gdesc', 'cuerpo'];
function contenido(array $a): array { return array_intersect_key($a, array_flip(CAMPOS)); }
function slug_valido(string $s): bool { return (bool) preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $s) && strlen($s) <= 80 && !in_array($s, ['app', 'fotos', 'sitemap'], true); }
function fecha_larga(string $f): string {
    $m = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($f);
    return date('j', $t) . ' de ' . $m[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
}

/* ---------- fotos ---------- */
/** Fotos que ya están en el sitio y se pueden usar en los artículos. */
const FOTOS_SITIO = [
    '/img/hero-sofa-1207.webp' => [1207, 1561], '/img/sala-u.webp' => [864, 1152], '/img/sala-modular-gris-ixtlan-del-rio.webp' => [1152, 864],
    '/img/sala-reclinable-ixtlan-del-rio.webp' => [1344, 720], '/img/recamara.webp' => [864, 1152], '/img/terraza.webp' => [1000, 1000],
    '/img/nosotros-sala.webp' => [1200, 900], '/img/nosotros-mueble-tv.webp' => [640, 640],
];
/** Medidas de una foto permitida, o null si no existe. */
function foto(string $src): ?array {
    if (isset(FOTOS_SITIO[$src])) return ['src' => $src, 'ancho' => FOTOS_SITIO[$src][0], 'alto' => FOTOS_SITIO[$src][1], 'propia' => false];
    if (!preg_match('~^/blog/fotos/([a-z0-9-]+)\.webp$~D', $src, $m)) return null;
    $f = fila('SELECT * FROM fotos WHERE nombre = ?', [$m[1]]);
    return $f ? ['src' => $src, 'ancho' => $f['ancho'], 'alto' => $f['alto'], 'propia' => true] : null;
}
function img(string $src, string $alt, string $sizes, bool $primera = false, ?int $encuadre = null): string {
    if (!$f = foto($src)) return '';
    $set = $f['propia'] && $f['ancho'] > 800 ? ' srcset="' . e(str_replace('.webp', '-800.webp', $src)) . ' 800w, ' . e($src) . ' ' . $f['ancho'] . 'w" sizes="' . e($sizes) . '"' : '';
    return '<img src="' . e($src) . '"' . $set . ' width="' . $f['ancho'] . '" height="' . $f['alto'] . '" alt="' . e($alt) . '"'
        . ($encuadre === null ? '' : ' style="object-position:50% ' . $encuadre . '%"') . ($primera ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
}
/** Recibe una foto subida y guarda versiones ligeras y sin datos ocultos. */
function guardar_foto(string $tmp, string $original): array {
    $i = @getimagesize($tmp);
    if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) throw new DomainException('Esa foto no se puede usar. Prueba con una JPG o PNG.');
    if ($i[0] * $i[1] > 26_000_000) throw new DomainException('La foto es demasiado grande. Usa una más pequeña.');
    if ($i[0] < 400 || $i[1] < 250) throw new DomainException('La foto es muy pequeña y se vería borrosa. Usa una de 800 puntos de ancho o más.');
    $im = match ($i[2]) { IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp), IMAGETYPE_PNG => @imagecreatefrompng($tmp), default => @imagecreatefromwebp($tmp) };
    if (!$im) throw new DomainException('No se pudo abrir esa foto. Prueba con otra.');
    [$w, $h] = [$i[0], $i[1]];
    $copia = function (int $nw, int $nh, int $x = 0, int $y = 0, ?int $sw = null, ?int $sh = null) use ($im, $w, $h) {
        $d = imagecreatetruecolor($nw, $nh);
        imagefill($d, 0, 0, imagecolorallocate($d, 255, 255, 255));
        imagecopyresampled($d, $im, 0, 0, $x, $y, $nw, $nh, $sw ?? $w, $sh ?? $h);
        return $d;
    };
    $base = trim(substr(preg_replace('/[^a-z0-9]+/', '-', strtolower(pathinfo($original, PATHINFO_FILENAME))), 0, 60), '-') ?: 'foto';
    $nombre = $base . '-' . bin2hex(random_bytes(4));
    $dir = carpeta('fotos');
    $k = min(1, 1600 / max($w, $h));
    [$nw, $nh] = [(int) round($w * $k), (int) round($h * $k)];
    $ok = imagewebp($copia($nw, $nh), "$dir/$nombre.webp", 80);
    if ($nw > 800) $ok = imagewebp($copia(800, (int) round($nh * 800 / $nw)), "$dir/$nombre-800.webp", 78) && $ok;
    // imagen para compartir por WhatsApp y Facebook: 1200 x 630
    $r = 1200 / 630;
    [$sw, $sh] = $w / $h > $r ? [(int) ($h * $r), $h] : [$w, (int) ($w / $r)];
    $ok = imagejpeg($copia(1200, 630, intdiv($w - $sw, 2), intdiv($h - $sh, 2), $sw, $sh), "$dir/$nombre-og.jpg", 82) && $ok;
    if (!$ok) throw new RuntimeException('No se pudo guardar la foto.');
    q('INSERT INTO fotos VALUES (?, ?, ?, ?)', [$nombre, $nw, $nh, hoy()]);
    return ['src' => "/blog/fotos/$nombre.webp"];
}

/* ---------- texto del artículo: solo se guarda lo permitido ---------- */
function limpiar(string $html): string {
    if (trim($html) === '') return '';
    $d = new DOMDocument();
    $d->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
    $body = $d->getElementsByTagName('body')->item(0);
    if (!$body) return '';
    $fuera = ''; $suelto = '';
    $cerrar = function () use (&$fuera, &$suelto) { if (trim(strip_tags($suelto)) !== '') $fuera .= "<p>$suelto</p>"; $suelto = ''; };
    foreach ($body->childNodes as $n) {
        $x = limpiar_nodo($n);
        if (preg_match('~^\s*<(p|h2|h3|ul|ol|div|img)\b~', $x)) { $cerrar(); $fuera .= $x; } else $suelto .= $x;
    }
    $cerrar();
    return trim($fuera);
}
function limpiar_nodo(DOMNode $n): string {
    if ($n instanceof DOMText) return htmlspecialchars($n->data, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
    if (!$n instanceof DOMElement) return '';
    $t = strtolower($n->tagName);
    if (in_array($t, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'title', 'head', 'textarea', 'select', 'form', 'button'], true)) return '';
    if ($t === 'br') return '<br>';
    if ($t === 'img') return foto($n->getAttribute('src')) ? '<img src="' . e($n->getAttribute('src')) . '" alt="' . e(mb_substr(trim($n->getAttribute('alt')), 0, 200)) . '">' : '';
    $dentro = '';
    foreach ($n->childNodes as $h) $dentro .= limpiar_nodo($h);
    $t = ['b' => 'strong', 'i' => 'em', 'h1' => 'h2', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3'][$t] ?? $t;
    $vacio = trim(str_replace("\u{A0}", ' ', html_entity_decode(strip_tags($dentro, '<img>')))) === '';
    if ($t === 'div') {
        if ($n->getAttribute('class') === 'tabla' && str_contains($dentro, '<table>')) return '<div class="tabla">' . $dentro . '</div>';
        if (preg_match('~<(p|h2|h3|ul|ol|div|img)\b~', $dentro)) return $dentro;
        $t = 'p';
    }
    if (in_array($t, ['td', 'th'], true)) return "<$t>$dentro</$t>";
    if ($vacio && $t !== 'table') return '';
    if ($t === 'p' && preg_match('~^\s*<img [^>]*>\s*$~', $dentro)) return trim($dentro);
    if ($t === 'a') {
        $u = trim($n->getAttribute('href'));
        return preg_match('~^(https?://[^\s]+|/(?!/)[^\s]*|mailto:[^\s]+|tel:[+\d\s]+)$~iD', $u) ? '<a href="' . e($u) . '">' . $dentro . '</a>' : $dentro;
    }
    return in_array($t, ['p', 'h2', 'h3', 'strong', 'em', 'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tr'], true) ? "<$t>$dentro</$t>" : $dentro;
}
function palabras(string $html): int { return count(preg_split('/\s+/u', trim(html_entity_decode(strip_tags(str_replace('<', ' <', $html)))), -1, PREG_SPLIT_NO_EMPTY)); }

/* ---------- sesión del panel ---------- */
function sesion(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.gc_maxlifetime', '28800'); ini_set('session.gc_probability', '1'); ini_set('session.gc_divisor', '100'); ini_set('session.use_strict_mode', '1');
    session_save_path(carpeta('sesiones'));
    session_name('roco_panel');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/panel-blog/', 'secure' => !es_local(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    $_SESSION['ficha'] ??= bin2hex(random_bytes(32));
}
function yo(): ?array {
    if (empty($_SESSION['uid']) || ($_SESSION['vista'] ?? 0) < time() - 28800) return null;
    $u = fila('SELECT * FROM usuarios WHERE id = ?', [$_SESSION['uid']]);
    if (!$u || !hash_equals($u['sello'], (string) ($_SESSION['sello'] ?? ''))) return null;
    $_SESSION['vista'] = time();
    return $u;
}
function iniciar(array $u): void {
    session_regenerate_id(true);
    $_SESSION = ['ficha' => bin2hex(random_bytes(32)), 'uid' => $u['id'], 'sello' => $u['sello'], 'vista' => time()];
}
function cabeceras_panel(): void {
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; frame-ancestors 'self'; base-uri 'none'; form-action 'self'; object-src 'none'");
}
/** Se pide la clave de instalación la primera vez, o si alguien crea el archivo "recuperar" en la carpeta privada. */
function toca_instalar(): bool {
    $toca = !fila("SELECT id FROM usuarios WHERE admin = 1 AND clave <> ''") || is_file(carpeta() . '/recuperar') || is_file(carpeta() . '/recuperar.txt');
    $f = carpeta() . '/clave-de-instalacion.txt';
    if ($toca && !is_file($f)) file_put_contents($f, implode('-', str_split(bin2hex(random_bytes(10)), 5)));
    return $toca;
}
