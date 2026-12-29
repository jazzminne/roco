<?php
declare(strict_types=1);
require __DIR__ . '/app/nucleo.php';
require __DIR__ . '/app/vistas.php';

header('X-Content-Type-Options: nosniff');
$ruta = rawurldecode(substr((string) parse_url($_SERVER['REQUEST_URI'] ?? '/blog/', PHP_URL_PATH), strlen('/blog')));
try {
    if ($ruta === '' ) { header('Location: /blog/', true, 301); exit; }
    if ($ruta === '/' || $ruta === '/index.php') { ver_portada(max(1, (int) ($_GET['p'] ?? 1))); exit; }
    if ($ruta === '/sitemap.xml') { ver_sitemap(); exit; }
    if (preg_match('~^/fotos/([a-z0-9-]+\.(webp|jpg))$~D', $ruta, $m)) {
        $f = carpeta('fotos') . '/' . $m[1];
        if (!is_file($f)) { http_response_code(404); exit; }
        header('Content-Type: image/' . ($m[2] === 'jpg' ? 'jpeg' : 'webp'));
        header('Content-Length: ' . filesize($f));
        header('Cache-Control: public, max-age=31536000, immutable');
        readfile($f);
        exit;
    }
    if (preg_match('~^/([a-z0-9-]+)(/?)$~D', $ruta, $m) && $r = fila('SELECT vivo, publicado, actualizado FROM articulos WHERE slug_vivo = ? AND vivo IS NOT NULL', [$m[1]])) {
        if ($m[2] === '/') { header('Location: /blog/' . $m[1], true, 301); exit; }
        ver_articulo(json_decode($r['vivo'], true) + ['fecha' => $r['publicado'], 'modificado' => $r['actualizado']]);
        exit;
    }
    ver_no_esta();
} catch (Throwable $x) {
    error_log('Blog ROCO: ' . $x->getMessage());
    http_response_code(503);
    header('Retry-After: 300');
    echo '<!DOCTYPE html><html lang="es"><meta charset="utf-8"><title>Volvemos pronto | Mueblería Roco</title><p>El blog no está disponible en este momento. <a href="/">Ir a Mueblería Roco</a></p>';
}
