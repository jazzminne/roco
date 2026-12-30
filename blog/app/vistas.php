<?php
// Páginas públicas del blog. Usan los estilos del sitio.
declare(strict_types=1);

const FLECHA = '<span class="btn__chip" aria-hidden="true"><svg class="arrow" viewBox="0 0 24 24"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';

function pagina(array $o, string $main): void {
    $o += ['desc' => '', 'url' => '', 'og' => '/img/compartir-sala-gris.jpg', 'tipo' => 'website', 'indexar' => true, 'ld' => null, 'vista' => false];
    header('Content-Type: text/html; charset=utf-8');
    if (!$o['vista']) header('Cache-Control: no-cache');
    $ligas = '<a href="/#nosotros">Nosotros</a><a href="/#colecciones">Colecciones</a><a href="/#cotizar">Cotización</a>';
    $wa = 'https://wa.me/' . WHATSAPP . '?text=' . rawurlencode('Hola ROCO DESIGN, me interesa conocer sus muebles y decoración.');
    ?><!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($o['titulo']) ?></title>
<?php if ($o['desc'] !== ''): ?>  <meta name="description" content="<?= e($o['desc']) ?>">
<?php endif; if (!$o['indexar']): ?>  <meta name="robots" content="noindex">
<?php endif; if ($o['url'] !== ''): ?>  <link rel="canonical" href="<?= e(DOMINIO . $o['url']) ?>">
  <meta property="og:url" content="<?= e(DOMINIO . $o['url']) ?>">
<?php endif; ?>
  <meta name="theme-color" content="#1f2123">
  <meta property="og:site_name" content="Mueblería Roco">
  <meta property="og:locale" content="es_MX">
  <meta property="og:type" content="<?= e($o['tipo']) ?>">
  <meta property="og:title" content="<?= e($o['titulo']) ?>">
  <meta property="og:description" content="<?= e($o['desc']) ?>">
  <meta property="og:image" content="<?= e(DOMINIO . $o['og']) ?>">
  <link rel="icon" href="/favicon.ico" sizes="16x16 32x32 48x48">
  <link rel="icon" type="image/png" href="/img/favicon-192.png" sizes="192x192">
  <link rel="apple-touch-icon" href="/img/apple-touch-icon.png">
  <link rel="preload" href="/fonts/libre-caslon-display.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= v('/styles.css') ?>">
  <link rel="stylesheet" href="<?= v('/blog/blog.css') ?>">
<?php if ($o['ld']): ?>  <script type="application/ld+json"><?= json_encode($o['ld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>
</head>
<body class="con-riel<?= $o['vista'] ? ' es-vista' : '' ?>">
  <a class="skip" href="#main">Saltar al contenido</a>
  <header class="header"><div class="header__bar">
    <nav class="header__side" aria-label="Secciones"><?= $ligas ?></nav>
    <a class="logo" href="/"><img src="/img/logo-roco.png" alt="ROCO mueblería &amp; interiorismo, ir al inicio" width="819" height="288"></a>
    <nav class="header__side header__side--right" aria-label="Blog y contacto"><a href="/blog/" aria-current="page">Blog</a><a href="/#contacto">Contacto</a><a class="header__phone" href="tel:+523241063196">324 106 3196</a></nav>
    <button class="menu-btn" aria-expanded="false" aria-controls="menu" aria-label="Abrir menú"><span></span><span></span></button>
  </div>
  <div class="menu" id="menu"><?= $ligas ?><a href="/blog/">Blog</a><a href="/#contacto">Contacto</a></div></header>
  <main id="main"><?= $main ?></main>
  <footer class="footer"><div class="wrap footer__grid">
    <a class="logo logo--footer" href="/"><img src="/img/logo-roco.png" alt="ROCO mueblería &amp; interiorismo" width="819" height="288" loading="lazy"></a>
    <nav class="footer__nav" aria-label="Pie de página"><?= $ligas ?><a href="/blog/">Blog</a><a href="/#contacto">Contacto</a></nav>
    <div class="footer__social">
      <p>Síguenos en redes</p>
      <a href="https://www.facebook.com/muebleriaROCOIxtlan" target="_blank" rel="noopener" aria-label="Facebook de Mueblería Roco"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.6 21v-8h2.7l.4-3.1h-3.1V7.9c0-.9.25-1.5 1.55-1.5h1.65V3.6c-.3 0-1.25-.1-2.4-.1-2.4 0-4 1.45-4 4.1v2.3H7.7V13h2.7v8z"/></svg></a>
      <a href="https://www.instagram.com/muebleriaroco/" target="_blank" rel="noopener" aria-label="Instagram de Mueblería Roco"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3.8" y="3.8" width="16.4" height="16.4" rx="4.6"/><circle cx="12" cy="12" r="3.9"/><circle cx="16.7" cy="7.3" r="1.05" fill="currentColor" stroke="none"/></svg></a>
    </div>
    <p class="footer__copy">© <?= date('Y') ?> ROCO DESIGN · Ixtlán del Río, Nayarit</p>
  </div></footer>
  <a class="wa-float" href="<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp">
    <span class="wa-float__label">¿Platicamos tu idea?</span>
    <span class="wa-float__icon"><svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16.04 3C9.03 3 3.33 8.7 3.33 15.71c0 2.24.59 4.43 1.7 6.36L3.23 28.6l6.69-1.75a12.67 12.67 0 0 0 6.12 1.56h.01c7 0 12.7-5.7 12.7-12.71C28.75 8.7 23.05 3 16.04 3Zm0 23.27h-.01a10.55 10.55 0 0 1-5.38-1.47l-.39-.23-3.97 1.04 1.06-3.87-.25-.4a10.5 10.5 0 0 1-1.62-5.63c0-5.83 4.74-10.57 10.57-10.57 2.82 0 5.48 1.1 7.47 3.1a10.5 10.5 0 0 1 3.09 7.48c0 5.83-4.74 10.55-10.57 10.55Zm5.8-7.9c-.32-.16-1.88-.93-2.17-1.03-.29-.11-.5-.16-.71.16-.21.32-.82 1.03-1 1.24-.19.21-.37.24-.69.08-.32-.16-1.34-.49-2.55-1.57-.94-.84-1.58-1.88-1.77-2.2-.18-.32-.02-.49.14-.65.14-.14.32-.37.48-.56.16-.19.21-.32.32-.53.1-.21.05-.4-.03-.56-.08-.16-.71-1.71-.98-2.34-.26-.62-.52-.53-.71-.54h-.61c-.21 0-.56.08-.85.4-.29.32-1.11 1.09-1.11 2.65s1.14 3.08 1.3 3.29c.16.21 2.24 3.42 5.43 4.8.76.33 1.35.52 1.81.67.76.24 1.45.21 2 .13.61-.09 1.88-.77 2.14-1.51.27-.74.27-1.38.19-1.51-.08-.13-.29-.21-.61-.37Z"/></svg></span>
  </a>
  <script src="<?= v('/blog/blog.js') ?>"></script>
</body>
</html>
<?php }

function nota(array $a, string $tag, bool $grande = false): string {
    return '<a class="nota' . ($grande ? ' nota--grande' : '') . '" href="/blog/' . e($a['slug']) . '"><figure class="photo">'
        . img($a['foto'], $a['alt'], $grande ? '(max-width: 960px) 92vw, 58vw' : '(max-width: 600px) 92vw, 46vw', $grande, (int) $a['encuadre'])
        . "</figure><div><$tag>" . e($a['titulo']) . "</$tag><p>" . e($a['resumen']) . '</p><time datetime="' . e(substr($a['fecha'], 0, 10)) . '">' . fecha_larga($a['fecha']) . '</time></div></a>';
}

/** Artículos publicados, del más nuevo al más viejo. */
function publicados(int $cuantos, int $desde = 0, string $menos = ''): array {
    return array_map(fn($r) => json_decode($r['vivo'], true) + ['fecha' => $r['publicado']],
        q('SELECT vivo, publicado FROM articulos WHERE vivo IS NOT NULL AND slug_vivo <> ? ORDER BY publicado DESC, id DESC LIMIT ? OFFSET ?', [$menos, $cuantos, $desde])->fetchAll());
}

function ver_portada(int $p): void {
    $por = 11;
    $total = (int) fila('SELECT COUNT(*) n FROM articulos WHERE vivo IS NOT NULL')['n'];
    if ($p > 1 && ($p - 1) * $por >= $total) { ver_no_esta(); return; }
    $l = publicados($por, ($p - 1) * $por);
    $h = '<div class="wrap"><div class="blog-head"><h1 class="title">Ideas para decorar <em>y amueblar tu casa</em></h1><p>Consejos sencillos de Mueblería Roco para elegir telas, muebles y decoración con calma.</p></div>';
    if (!$l) $h .= '<p class="vacio">Muy pronto publicaremos nuestro primer artículo.</p>';
    else {
        $h .= nota($l[0], 'h2', true) . '<div class="notas">' . implode('', array_map(fn($a) => nota($a, 'h2'), array_slice($l, 1))) . '</div>';
        if ($total > $por) $h .= '<nav class="paginas" aria-label="Más artículos">' . ($p > 1 ? '<a class="cota-link" href="/blog/' . ($p > 2 ? '?p=' . ($p - 1) : '') . '">Más recientes</a>' : '<span></span>')
            . ($p * $por < $total ? '<a class="cota-link" href="/blog/?p=' . ($p + 1) . '">Más antiguos</a>' : '') . '</nav>';
    }
    pagina(['titulo' => 'Blog de decoración y muebles' . ($p > 1 ? ", página $p" : '') . ' | Mueblería Roco', 'desc' => 'Ideas y consejos para elegir muebles, telas y decoración para tu hogar. Blog de Mueblería Roco en Ixtlán del Río, Nayarit.',
        'url' => '/blog/' . ($p > 1 ? "?p=$p" : ''), 'indexar' => (bool) $l], $h . '</div>');
}

function ver_articulo(array $a, bool $vista = false): void {
    $partes = [];
    $cuerpo = preg_replace_callback('~<h2>(.*?)</h2>~s', function ($m) use (&$partes) { $partes[] = strip_tags($m[1]); return '<h2 id="parte-' . count($partes) . '">' . $m[1] . '</h2>'; }, $a['cuerpo']);
    $cuerpo = preg_replace_callback('~<img src="([^"]*)" alt="([^"]*)">~', fn($m) => img(html_entity_decode($m[1]), html_entity_decode($m[2], ENT_QUOTES), '(max-width: 720px) 92vw, 680px'), $cuerpo);
    $indice = '';
    if (count($partes) > 1) { $indice = '<strong>En este artículo</strong>'; foreach ($partes as $i => $t) $indice .= '<a href="#parte-' . ($i + 1) . '">' . $t . '</a>'; }
    $wa = 'https://wa.me/' . WHATSAPP . '?text=' . rawurlencode('Hola ROCO DESIGN, leí "' . $a['titulo'] . '" en su blog y quiero cotizar un mueble.');
    $foto = $a['foto'] !== '' ? img($a['foto'], $a['alt'], '(max-width: 1280px) 92vw, 1170px', true, (int) $a['encuadre']) : '';
    $h = '<article><div class="wrap"><header class="art-head"><a class="volver" href="/blog/">Todos los artículos</a><h1>' . e($a['titulo'] ?: 'Sin título') . '</h1>'
        . ($a['resumen'] !== '' ? '<p class="lead">' . e($a['resumen']) . '</p>' : '') . '<time datetime="' . e(substr($a['fecha'], 0, 10)) . '">' . fecha_larga($a['fecha']) . '</time></header>'
        . ($foto ? '<figure class="photo art-foto">' . $foto . '</figure>' : '')
        . '<div class="art-cuerpo"><nav class="indice" aria-label="En este artículo"' . ($indice ? '' : ' hidden') . '>' . $indice . '</nav><div class="texto">' . $cuerpo . '</div></div></div></article>'
        . '<section class="art-cta"><div class="wrap"><div><h2>¿Ya tienes una idea?</h2><p>Cuéntanos qué mueble buscas y te ayudamos a elegir telas y colores.</p></div><div class="hero__actions"><a class="btn btn--primary" href="' . e($wa) . '" target="_blank" rel="noopener">Cotizar por WhatsApp' . FLECHA . '</a><a class="btn btn--glass" href="/#contacto">Ver tiendas</a></div></div></section>';
    if (!$vista && $mas = publicados(2, 0, $a['slug'])) $h .= '<section class="wrap mas"><h2>Sigue leyendo</h2><div class="notas">' . implode('', array_map(fn($x) => nota($x, 'h3'), $mas)) . '</div></section>';
    $url = '/blog/' . $a['slug'];
    $og = str_starts_with($a['foto'], '/blog/fotos/') ? str_replace('.webp', '-og.jpg', $a['foto']) : '/img/compartir-sala-gris.jpg';
    $negocio = ['@type' => 'Organization', 'name' => 'Mueblería Roco', 'url' => DOMINIO . '/', 'logo' => ['@type' => 'ImageObject', 'url' => DOMINIO . '/img/logo-roco.png']];
    pagina(['titulo' => ($a['gtitulo'] ?: $a['titulo']) . ' | Mueblería Roco', 'desc' => $a['gdesc'], 'url' => $vista ? '' : $url, 'og' => $og, 'tipo' => 'article', 'indexar' => !$vista, 'vista' => $vista,
        'ld' => $vista ? null : ['@context' => 'https://schema.org', '@graph' => [
            ['@type' => 'BlogPosting', 'headline' => $a['titulo'], 'description' => $a['gdesc'], 'image' => [DOMINIO . $a['foto']], 'datePublished' => date('c', strtotime($a['fecha'])), 'dateModified' => date('c', strtotime($a['modificado'])),
             'inLanguage' => 'es-MX', 'mainEntityOfPage' => DOMINIO . $url, 'author' => $negocio, 'publisher' => $negocio],
            ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => DOMINIO . '/'], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => DOMINIO . '/blog/'], ['@type' => 'ListItem', 'position' => 3, 'name' => $a['titulo']]]],
        ]]], $h);
}

function ver_no_esta(): void {
    http_response_code(404);
    pagina(['titulo' => 'Página no encontrada | Mueblería Roco', 'indexar' => false], '<div class="wrap no-esta"><h1 class="title">Esta página <em>ya no está aquí</em></h1><p>Puede que el artículo haya cambiado o se haya retirado.</p><a class="cota-link" href="/blog/">Ver el blog</a></div>');
}

function ver_sitemap(): void {
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: no-cache');
    $l = q('SELECT slug_vivo, actualizado FROM articulos WHERE vivo IS NOT NULL ORDER BY publicado DESC')->fetchAll();
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    echo '  <url><loc>' . DOMINIO . "/blog/</loc></url>\n";
    foreach ($l as $a) echo '  <url><loc>' . DOMINIO . '/blog/' . e($a['slug_vivo']) . '</loc><lastmod>' . substr($a['actualizado'], 0, 10) . "</lastmod></url>\n";
    echo '</urlset>';
}
