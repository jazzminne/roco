<?php
declare(strict_types=1);
require dirname(__DIR__) . '/blog/app/nucleo.php';
require dirname(__DIR__) . '/blog/app/vistas.php';
sesion(); cabeceras_panel();
if (!yo()) { http_response_code(403); exit('Tu sesión terminó. Entra otra vez al panel.'); }
$a = fila('SELECT * FROM articulos WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
if (!$a) { ver_no_esta(); exit; }
ver_articulo(contenido($a) + ['fecha' => $a['publicado'] ?? hoy(), 'modificado' => hoy()], true);
