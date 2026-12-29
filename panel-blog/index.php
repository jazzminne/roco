<?php
declare(strict_types=1);
require dirname(__DIR__) . '/blog/app/nucleo.php';
$falta = array_filter(['pdo_sqlite', 'gd', 'dom', 'mbstring'], fn($x) => !extension_loaded($x));
if (!$falta && empty(gd_info()['WebP Support'])) $falta[] = 'gd con WebP';
$error = ''; $modo = 'entrar'; $yo = null;
try {
    if ($falta) throw new RuntimeException('Falta activar en Hostinger, en Extensiones PHP: ' . implode(', ', $falta) . '.');
    db(); sesion(); cabeceras_panel();
    $modo = toca_instalar() ? 'instalar' : 'entrar';
    $yo = $modo === 'entrar' ? yo() : null;
} catch (Throwable $x) {
    error_log('Panel ROCO: ' . $x->getMessage());
    http_response_code(503);
    $error = $falta ? $x->getMessage() : 'No se pudo abrir la carpeta privada del blog en el servidor.';
}
$datos = ['modo' => $modo, 'ficha' => $_SESSION['ficha'] ?? '', 'yo' => $yo ? ['nombre' => $yo['nombre'], 'admin' => (bool) $yo['admin']] : null];
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Panel del blog | Mueblería Roco</title><link rel="icon" href="/img/favicon-192.png"><link rel="stylesheet" href="<?= v('/panel-blog/panel.css') ?>"></head>
<body data-inicio="<?= e(json_encode($datos)) ?>">
<section class="entrar" id="vEntrar">
<?php if ($error): ?><form><img src="/img/logo-roco.png" alt="ROCO mueblería &amp; interiorismo"><h1>Panel del blog</h1><p class="error"><?= e($error) ?></p></form>
<?php else: ?>
  <form id="fEntrar" method="post"><img src="/img/logo-roco.png" alt="ROCO mueblería &amp; interiorismo"><h1 id="eTit">Panel del blog</h1><p id="eTxt" hidden></p>
    <label class="campo" id="cClaveI" hidden><span>Clave de instalación</span><input id="eInst" autocomplete="off" spellcheck="false"></label>
    <label class="campo" id="cNombre" hidden><span>Tu nombre</span><input id="eNombre" autocomplete="name"></label>
    <label class="campo" id="cCorreo"><span>Correo</span><input id="eCorreo" type="email" autocomplete="username"></label>
    <label class="campo"><span id="eRot">Contraseña</span><input id="eClave" type="password" autocomplete="current-password"><p class="ayuda" id="eAyuda" hidden>Usa 10 letras o más. Una frase corta funciona muy bien.</p></label>
    <p class="error" id="eErr" role="alert" hidden></p>
    <button class="b b--p" id="eBtn">Entrar</button></form>
<?php endif; ?>
  <img src="/img/terraza.webp" alt="">
</section>

<section id="vLista" hidden>
  <header class="barra"><div><img class="marca" src="/img/logo-roco.png" alt="ROCO"><button class="b b--t" id="accesos" hidden>Accesos</button><a class="b b--t" href="/blog/" target="_blank">Ver el blog</a><button class="b b--t" id="salir">Salir</button></div></header>
  <main class="pag"><div class="pag__h"><h1>Artículos</h1><button class="b b--p" id="nuevo">Escribir artículo</button></div>
    <div class="filtros" role="group" aria-label="Filtrar artículos"><button class="b b--t" data-f="todos" aria-pressed="true">Todos</button><button class="b b--t" data-f="pub" aria-pressed="false">Publicados</button><button class="b b--t" data-f="bor" aria-pressed="false">Borradores</button></div>
    <div id="filas"></div></main>
</section>

<section id="vAccesos" hidden>
  <header class="barra"><div><button class="b b--t" id="aVolver">Artículos</button></div></header>
  <main class="pag"><div class="pag__h"><h1>Accesos</h1></div><div id="personas"></div>
    <form class="invita" id="fInvita"><h2>Dar acceso a alguien</h2><label class="campo"><span>Nombre</span><input id="iNombre" autocomplete="off"></label><label class="campo"><span>Correo</span><input id="iCorreo" type="email" autocomplete="off"></label><button class="b b--p">Crear enlace</button></form></main>
</section>

<section id="vEditor" hidden>
  <header class="barra"><div><button class="b b--t" id="volver">Artículos</button><span class="estado" id="estado" role="status"></span><button class="b" id="vista">Vista previa</button><button class="b b--p" id="publicar">Publicar</button></div></header>
  <div class="pestanas"><button class="b b--t" data-tab="escribir" aria-pressed="true">Escribir</button><button class="b b--t" data-tab="google" aria-pressed="false">Google y revisión</button></div>
  <div class="editor" data-tab="escribir">
    <main class="hoja">
      <textarea id="titulo" rows="1" maxlength="160" aria-label="Título del artículo" placeholder="Título del artículo"></textarea>
      <textarea id="resumen" rows="1" maxlength="400" aria-label="Resumen" placeholder="Resumen de una o dos frases"></textarea>
      <div class="portada" id="portada"></div>
      <label class="encuadre" id="cEnc"><span>Mover la foto</span><input type="range" id="encuadre" min="0" max="100"></label>
      <div class="herr" role="toolbar" aria-label="Formato del texto">
        <button type="button" data-c="p">Texto</button><button type="button" data-c="h2">Título</button><button type="button" data-c="h3">Subtítulo</button><button type="button" data-c="bold" aria-label="Negrita"><b>N</b></button><button type="button" data-c="italic" aria-label="Cursiva"><i>C</i></button><button type="button" data-c="insertUnorderedList">Lista</button><button type="button" data-c="insertOrderedList">1, 2, 3</button><button type="button" data-c="link">Enlace</button><button type="button" data-c="foto">Foto</button><button type="button" data-c="tabla">Tabla</button><button type="button" data-c="undo">Deshacer</button>
      </div>
      <div id="cuerpo" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Contenido del artículo"></div>
    </main>
    <aside class="lado">
      <div><h2>Antes de publicar</h2><ul class="lista" id="rev"></ul></div>
      <div><p class="rot">Así se vería en Google</p><div class="google"><small id="gU"></small><strong id="gT"></strong><p id="gD"></p></div></div>
      <label class="campo"><span>Título para Google</span><input id="gtitulo" maxlength="160"><p class="ayuda" id="cT"></p></label>
      <label class="campo"><span>Descripción para Google</span><textarea id="gdesc" maxlength="400"></textarea><p class="ayuda" id="cD"></p></label>
      <label class="campo"><span>Dirección del artículo</span><input id="slug" maxlength="80" autocapitalize="off" spellcheck="false"><p class="ayuda" id="cS"></p></label>
    </aside>
  </div>
</section>

<dialog class="modal" id="mFoto" aria-labelledby="hFoto"><form><h2 id="hFoto">Elegir foto</h2><div class="fotos" id="fotos"></div>
  <div><input class="sr" type="file" id="archivo" accept="image/*"><label class="b" for="archivo" id="lArchivo">Subir desde mi equipo</label></div>
  <label class="campo"><span>¿Qué se ve en la foto?</span><input id="fAlt" maxlength="200" placeholder="Ej. Sala gris con mesa de madera"><p class="ayuda">Google lee este texto, y también quienes no pueden ver la imagen.</p></label>
  <p class="error" id="fErr" role="alert" hidden></p><div class="pie"><button type="button" class="b b--t b--r" id="fQuitar" hidden>Quitar foto</button><button type="button" class="b b--t" data-cerrar>Cancelar</button><button class="b b--p">Usar foto</button></div></form></dialog>
<dialog class="modal" id="mLink" aria-labelledby="hLink"><form><h2 id="hLink">Poner enlace</h2><label class="campo"><span>Dirección</span><input id="lUrl" placeholder="https://"></label><p class="error" id="lErr" role="alert" hidden></p><div class="pie"><button type="button" class="b b--t" data-cerrar>Cancelar</button><button class="b b--p">Poner enlace</button></div></form></dialog>
<dialog class="modal" id="mConf" aria-labelledby="cfT"><form><h2 id="cfT"></h2><div id="cfC"></div><div class="pie"><button type="button" class="b b--t" data-cerrar id="cfN">Cancelar</button><button class="b b--p" id="cfB"></button></div></form></dialog>
<dialog class="modal" id="mVista" aria-label="Vista previa"><div><div class="vbar"><button class="b b--t" data-v="" aria-pressed="true">Computadora</button><button class="b b--t" data-v="cel" aria-pressed="false">Celular</button><button class="b" data-cerrar>Cerrar</button></div><iframe id="marco" title="Vista previa del artículo"></iframe></div></dialog>
<div class="aviso" id="aviso" role="status"></div>
<?php if (!$error): ?><script src="<?= v('/panel-blog/panel.js') ?>"></script><?php endif; ?>
</body></html>
