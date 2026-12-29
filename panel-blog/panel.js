(() => {
"use strict";
const $ = (id) => document.getElementById(id);
const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const ini = JSON.parse(document.body.dataset.inicio);
let ficha = ini.ficha, yo = ini.yo, lista = [], act = null, filtro = "todos", rango = null, acceso = "";

async function api(a, d = {}, form = null) {
  let r;
  try { r = await fetch("api.php?a=" + a, { method: "POST", headers: { "X-Ficha": ficha, ...(form ? {} : { "Content-Type": "application/json" }) }, body: form || JSON.stringify(d) }); }
  catch { throw Object.assign(new Error("No hay conexión. Revisa tu internet."), { red: true }); }
  const j = await r.json().catch(() => ({ error: r.status === 413 ? "La foto pesa demasiado." : "El servidor no respondió bien. Intenta otra vez." }));
  if (j.ficha) ficha = j.ficha;
  if (!r.ok) throw Object.assign(new Error(j.error || "Algo falló."), { estado: r.status });
  return j;
}
const ver = (v) => { for (const x of ["vEntrar", "vLista", "vAccesos", "vEditor"]) $(x).hidden = x !== v; scrollTo(0, 0); };
const avisar = (m) => { $("aviso").textContent = m; $("aviso").classList.add("on"); clearTimeout(avisar.t); avisar.t = setTimeout(() => $("aviso").classList.remove("on"), 4000); };
const falla = (e) => { if (e.estado === 401) { yo = null; ver("vEntrar"); error("eErr", "Tu sesión terminó. Entra otra vez."); } else avisar(e.message); };
const error = (id, m) => { $(id).textContent = m; $(id).hidden = !m; };
const slugDe = (s) => s.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/[^a-z0-9]+/g, "-").slice(0, 70).replace(/^-+|-+$/g, "");
document.querySelectorAll("[data-cerrar]").forEach((b) => (b.onclick = () => b.closest("dialog").close()));
function confirmar(tit, html, boton, fn, no = "Cancelar") { $("cfT").textContent = tit; $("cfC").innerHTML = html; $("cfB").textContent = boton; $("cfN").textContent = no; $("mConf").querySelector("form").onsubmit = (e) => { e.preventDefault(); $("mConf").close(); fn(); }; $("mConf").showModal(); }

/* ---------- entrar, instalar o aceptar un acceso ---------- */
function modoEntrar() {
  const m = location.hash.match(/^#acceso=([0-9a-f]{64})$/); acceso = m ? m[1] : "";
  if (acceso) history.replaceState(null, "", location.pathname);
  const modo = acceso ? "aceptar" : ini.modo, nueva = modo !== "entrar";
  $("fEntrar").dataset.modo = modo;
  $("cClaveI").hidden = $("cNombre").hidden = modo !== "instalar"; $("cCorreo").hidden = modo === "aceptar"; $("eAyuda").hidden = !nueva;
  $("eRot").textContent = nueva ? "Crea tu contraseña" : "Contraseña"; $("eClave").autocomplete = nueva ? "new-password" : "current-password"; $("eBtn").textContent = nueva ? "Guardar y entrar" : "Entrar";
  $("eTit").textContent = modo === "instalar" ? "Preparar el panel" : modo === "aceptar" ? "Tu acceso al blog" : "Panel del blog";
  $("eTxt").hidden = modo !== "instalar"; $("eTxt").innerHTML = "La clave está en Hostinger, en el Administrador de archivos: <code>roco-datos/clave-de-instalacion.txt</code>";
  ver("vEntrar");
}
$("fEntrar").onsubmit = async (e) => {
  e.preventDefault(); error("eErr", ""); $("eBtn").disabled = true;
  try {
    const modo = $("fEntrar").dataset.modo, enviar = () => api(modo, { correo: $("eCorreo").value, clave: $("eClave").value, nombre: $("eNombre").value, instalacion: $("eInst").value, acceso });
    let r; try { r = await enviar(); } catch (x) { if (x.estado !== 419) throw x; await api("ficha"); r = await enviar(); }
    yo = r.yo; ini.modo = "entrar"; $("eClave").value = ""; await abrirLista(); modoListo();
  } catch (x) { error("eErr", x.message); }
  $("eBtn").disabled = false;
};
const modoListo = () => { $("fEntrar").dataset.modo = "entrar"; $("cClaveI").hidden = $("cNombre").hidden = $("eTxt").hidden = $("eAyuda").hidden = true; $("cCorreo").hidden = false; $("eRot").textContent = "Contraseña"; $("eBtn").textContent = "Entrar"; $("eTit").textContent = "Panel del blog"; error("eErr", ""); };
$("salir").onclick = async () => { try { await api("salir"); } catch {} yo = null; ver("vEntrar"); };

/* ---------- lista ---------- */
async function abrirLista() { lista = (await api("lista")).lista; $("accesos").hidden = !yo.admin; pintar(); ver("vLista"); }
function pintar() {
  const xs = lista.filter((a) => filtro === "todos" || (filtro === "pub") === a.publicado);
  $("filas").innerHTML = xs.map((a) => `<article class="fila" data-id="${a.id}"><div class="fila__f">${a.foto ? `<img src="${esc(a.foto)}" alt="" loading="lazy">` : ""}</div>
    <div><button class="fila__t" data-a="editar">${esc(a.titulo || "Sin título")}</button><p><b class="${a.publicado ? "" : "bo"}">${a.publicado ? "Publicado" : "Borrador"}</b> · ${esc(a.fecha)}${a.cambios ? " · Tiene cambios sin publicar" : ""}</p></div>
    <div class="fila__a"><button class="b b--t" data-a="editar">Editar</button>${a.publicado ? `<a class="b b--t" href="/blog/${esc(a.slugVivo)}" target="_blank">Ver</a><button class="b b--t" data-a="quitar">Quitar del blog</button>` : `<button class="b b--t b--r" data-a="borrar">Eliminar</button>`}</div></article>`).join("")
    || `<p class="ayuda">No hay artículos aquí. Presiona "Escribir artículo" para empezar uno.</p>`;
}
$("filas").onclick = async (e) => {
  const b = e.target.closest("[data-a]"); if (!b) return; const a = lista.find((x) => x.id === +b.closest(".fila").dataset.id);
  if (b.dataset.a === "editar") return abrir(a.id);
  const hacer = (que, m) => async () => { try { await api(que, { id: a.id }); await abrirLista(); avisar(m); } catch (x) { falla(x); } };
  if (b.dataset.a === "quitar") return confirmar("¿Quitar este artículo del blog?", `<p>Dejará de verse en el sitio. Se queda aquí como borrador y puedes publicarlo otra vez.</p>`, "Quitar del blog", hacer("quitar", "El artículo ya no está en el blog."));
  confirmar("¿Eliminar este borrador?", `<p>"${esc(a.titulo || "Sin título")}" se eliminará y no se puede recuperar.</p>`, "Eliminar", hacer("borrar", "Borrador eliminado."));
};
document.querySelectorAll("[data-f]").forEach((b) => (b.onclick = () => { filtro = b.dataset.f; document.querySelectorAll("[data-f]").forEach((x) => x.setAttribute("aria-pressed", x === b)); pintar(); }));
$("nuevo").onclick = async () => { $("nuevo").disabled = true; try { cargar((await api("crear")).articulo); $("titulo").focus(); } catch (x) { falla(x); } $("nuevo").disabled = false; };

/* ---------- accesos ---------- */
async function abrirAccesos() {
  try {
    const { personas } = await api("accesos");
    $("personas").innerHTML = personas.map((p) => `<div class="persona" data-id="${p.id}"><div><b>${esc(p.nombre)}</b>${p.yo ? " (tú)" : ""}<p>${esc(p.correo)} · ${p.activo ? (p.admin ? "Administra accesos" : "Escribe y publica") : "Aún no crea su contraseña"}</p></div><button class="b b--t" data-a="enlace">${p.activo ? "Cambiar contraseña" : "Nuevo enlace"}</button>${p.yo ? "" : `<button class="b b--t b--r" data-a="retirar">Quitar acceso</button>`}</div>`).join("");
    ver("vAccesos");
  } catch (x) { falla(x); }
}
const darEnlace = (u, propio) => confirmar(propio ? "Enlace para cambiar la contraseña" : "Comparte este enlace", `<p>Sirve una sola vez y vence en 3 días. Quien lo abra podrá crear la contraseña, así que mándalo solo a esa persona.</p><p style="margin-top:14px"><code>${esc(u)}</code></p>`, "Copiar enlace", async () => { try { await navigator.clipboard.writeText(u); avisar("Enlace copiado."); } catch { darEnlace(u, propio); avisar("Selecciona el enlace y cópialo."); } }, "Cerrar");
$("accesos").onclick = abrirAccesos; $("aVolver").onclick = () => abrirLista().catch(falla);
$("personas").onclick = async (e) => {
  const b = e.target.closest("[data-a]"); if (!b) return; const f = b.closest(".persona"), id = +f.dataset.id;
  if (b.dataset.a === "enlace") { try { darEnlace((await api("enlace", { id })).enlace, true); } catch (x) { falla(x); } return; }
  confirmar("¿Quitar este acceso?", `<p>${esc(f.querySelector("b").textContent)} ya no podrá entrar al panel. Sus artículos se quedan.</p>`, "Quitar acceso", async () => { try { await api("retirar", { id }); await abrirAccesos(); avisar("Acceso retirado."); } catch (x) { falla(x); } });
};
$("fInvita").onsubmit = async (e) => { e.preventDefault(); try { const r = await api("invitar", { nombre: $("iNombre").value, correo: $("iCorreo").value }); $("fInvita").reset(); await abrirAccesos(); darEnlace(r.enlace); } catch (x) { falla(x); } };

/* ---------- editor ---------- */
const TXT = ["titulo", "resumen", "gtitulo", "gdesc"];
const crecer = (el) => { el.style.height = "auto"; el.style.height = el.scrollHeight + "px"; };
async function abrir(id) { try { cargar((await api("leer", { id })).articulo); } catch (x) { falla(x); } }
function cargar(a) {
  act = { ...a, slugFijo: a.slug !== "" && a.slug !== slugDe(a.titulo), sucio: false, choque: false }; rango = null; ver("vEditor"); pestana("escribir");
  for (const c of [...TXT, "slug", "encuadre"]) $(c).value = act[c];
  $("cuerpo").innerHTML = limpiar(act.cuerpo); $("slug").disabled = act.fijo;
  crecer($("titulo")); crecer($("resumen")); portada(); revisar(); estado();
}
function portada() {
  $("portada").classList.toggle("con", !!act.foto); $("cEnc").hidden = !act.foto;
  $("portada").innerHTML = (act.foto ? `<img src="${esc(act.foto)}" alt="${esc(act.alt)}">` : "") + `<button class="b" type="button">${act.foto ? "Cambiar foto o texto" : "Elegir foto principal"}</button>`;
  encuadrar();
  $("portada").querySelector("button").onclick = () => elegirFoto({ foto: act.foto, alt: act.alt }, (f, alt) => { if (f !== act.foto) act.encuadre = $("encuadre").value = 50; act.foto = f; act.alt = alt; portada(); cambio(); });
}
const encuadrar = () => { const i = $("portada").querySelector("img"); if (i) i.style.objectPosition = `50% ${act.encuadre}%`; };
$("encuadre").oninput = () => { act.encuadre = +$("encuadre").value; encuadrar(); cambio(); };
function estado(m, mal = false) {
  $("estado").textContent = m || (act.publicado ? (act.cambios ? "Cambios guardados, sin publicar" : "Publicado") : "Borrador guardado");
  $("estado").classList.toggle("mal", mal); $("publicar").textContent = act.publicado ? "Actualizar" : "Publicar";
}
let t = 0, enCurso = null;
function cambio() {
  if (!act) return;
  for (const c of TXT) act[c] = $(c).value;
  act.cuerpo = $("cuerpo").textContent.trim() || $("cuerpo").querySelector("img,table") ? $("cuerpo").innerHTML : "";
  if (!act.fijo) act.slug = slugDe(act.slugFijo ? $("slug").value : act.titulo);
  if (document.activeElement !== $("slug")) $("slug").value = act.slug;
  act.sucio = true; revisar(); if (!act.choque) estado("Guardando"); clearTimeout(t); t = setTimeout(salvar, 900);
}
/** Guarda en orden, un envío a la vez. Devuelve true cuando ya no queda nada pendiente. */
async function salvar() {
  clearTimeout(t); while (enCurso) await enCurso;
  if (!act || !act.sucio) return true; if (act.choque) { choque(); return false; }
  const a = act; a.sucio = false;
  enCurso = api("guardar", { id: a.id, version: a.version, slug: a.slug, titulo: a.titulo, resumen: a.resumen, foto: a.foto, alt: a.alt, encuadre: a.encuadre, gtitulo: a.gtitulo, gdesc: a.gdesc, cuerpo: a.cuerpo })
    .then((r) => { a.version = r.articulo.version; a.cambios = r.articulo.cambios; return true; })
    .catch((x) => { a.sucio = true; if (a !== act) return false;
      if (x.estado === 409) { a.choque = true; choque(); } else if (x.estado === 401 || x.estado === 419) reentrar(); else if (x.red || x.estado >= 500) { clearTimeout(t); t = setTimeout(salvar, 8000); }
      estado("Sin guardar: " + (x.estado === 401 || x.estado === 419 ? "tu sesión terminó." : x.message), true); return false; });
  const ok = await enCurso; enCurso = null;
  if (ok && a === act) { if (a.sucio) return salvar(); estado(); }
  return ok;
}
const choque = () => confirmar("Este artículo se cambió en otra ventana", `<p>Para no borrar esos cambios, no guardé los tuyos. Copia lo que escribiste aquí y abre la versión más reciente.</p>`, "Abrir la más reciente", () => abrir(act.id), "Seguir aquí");
const reentrar = () => confirmar("Tu sesión terminó", `<p>Tu texto sigue aquí. <a href="./" target="_blank">Entra otra vez en otra pestaña</a>, regresa y presiona "Guardar ahora".</p>`, "Guardar ahora", async () => { try { await api("ficha"); } catch {} salvar(); }, "Cerrar");
addEventListener("beforeunload", (e) => { if (act && (act.sucio || enCurso)) e.preventDefault(); });

addEventListener("resize", () => { if (act) { crecer($("titulo")); crecer($("resumen")); } });
$("titulo").oninput = $("resumen").oninput = (e) => { crecer(e.target); cambio(); };
$("titulo").onkeydown = (e) => { if (e.key === "Enter") { e.preventDefault(); $("resumen").focus(); } };
$("gtitulo").oninput = $("gdesc").oninput = $("cuerpo").oninput = cambio;
$("slug").oninput = () => { act.slugFijo = $("slug").value !== ""; cambio(); };
$("slug").onblur = () => { $("slug").value = act.slug; };
$("volver").onclick = async () => {
  const vacio = !act.fijo && !act.titulo && !act.cuerpo && !act.foto && !act.resumen;
  if (!(await salvar())) return;
  try { if (vacio) await api("borrar", { id: act.id }); act = null; await abrirLista(); } catch (x) { falla(x); }
};
const pestana = (n) => { document.querySelector(".editor").dataset.tab = n; document.querySelectorAll(".pestanas [data-tab]").forEach((b) => b.setAttribute("aria-pressed", b.dataset.tab === n)); };
document.querySelectorAll(".pestanas [data-tab]").forEach((b) => (b.onclick = () => pestana(b.dataset.tab)));

function puntos() {
  const d = $("cuerpo"), n = ([...d.querySelectorAll("p,h2,h3,li,td,th")].map((x) => x.textContent).join(" ").match(/\S+/g) || []).length;
  return [
    [act.titulo.trim(), "Título del artículo", 1], [act.resumen.trim(), "Resumen", 1], [act.foto && act.alt.trim(), "Foto principal con su texto", 1],
    [n >= 30, "Contenido del artículo", 1], [act.gdesc.trim().length >= 70, "Descripción para Google", 1],
    [act.slug && lista.every((x) => x.id === act.id || x.slugVivo !== act.slug), "Dirección que no se repite", 1],
    [d.querySelectorAll("h2").length >= 2, "Dos títulos o más dentro del texto (recomendado)", 0],
    [n >= 300, `300 palabras o más, llevas ${n} (recomendado)`, 0],
  ];
}
function revisar() {
  $("rev").innerHTML = puntos().map(([ok, x]) => `<li class="${ok ? "ok" : ""}"><span class="sr">${ok ? "Listo: " : "Falta: "}</span>${esc(x)}</li>`).join("");
  const corta = (s, n) => (s.length > n ? s.slice(0, n).trimEnd() + "…" : s);
  $("gU").textContent = "rocomuebleria.com › blog › " + (act.slug || "tu-articulo"); $("gT").textContent = corta(act.gtitulo || act.titulo || "Título del artículo", 60); $("gD").textContent = corta(act.gdesc || act.resumen || "Aquí aparece la descripción.", 155);
  $("cT").textContent = !act.gtitulo ? "Si lo dejas vacío, se usa el título del artículo." : `${act.gtitulo.length} de 60 letras.` + (act.gtitulo.length > 60 ? " Google podría cortarlo." : "");
  $("cD").textContent = `${act.gdesc.length} de 155 letras.` + (act.gdesc.length > 155 ? " Google podría cortarla." : act.gdesc.length < 70 ? " Escribe al menos 70." : "");
  $("cS").textContent = act.fijo ? "Ya no se puede cambiar, para no romper enlaces compartidos." : "Se crea con el título. Puedes acortarla.";
}

/* ---------- texto: solo formatos permitidos (el servidor vuelve a revisar) ---------- */
const PASA = { B: "strong", STRONG: "strong", I: "em", EM: "em", H1: "h2", H2: "h2", H3: "h3", H4: "h3", H5: "h3", H6: "h3", P: "p", UL: "ul", OL: "ol", LI: "li", TABLE: "table", THEAD: "thead", TBODY: "tbody", TR: "tr", TD: "td", TH: "th" };
function limpiar(html) {
  const doc = new DOMParser().parseFromString(html, "text/html");
  const nodo = (n) => {
    if (n.nodeType === 3) return esc(n.data); if (n.nodeType !== 1 || /^(SCRIPT|STYLE|IFRAME|OBJECT|SVG|MATH|TEMPLATE|NOSCRIPT|TITLE)$/i.test(n.tagName)) return "";
    const T = n.tagName.toUpperCase(), d = [...n.childNodes].map(nodo).join("");
    if (T === "BR") return "<br>";
    if (T === "IMG") { const s = n.getAttribute("src") || ""; return /^\/(blog\/fotos|img)\/[\w.-]+$/.test(s) ? `<img src="${esc(s)}" alt="${esc(n.alt)}">` : ""; }
    if (T === "A") { const u = (n.getAttribute("href") || "").trim(); return /^(https?:\/\/|\/(?!\/)|mailto:|tel:)/i.test(u) ? `<a href="${esc(u)}">${d}</a>` : d; }
    if (T === "TABLE") return n.parentElement.className === "tabla" ? `<table>${d}</table>` : `<div class="tabla"><table>${d}</table></div>`;
    if (T === "DIV") return n.className === "tabla" ? `<div class="tabla">${d}</div>` : /<(p|h2|h3|ul|ol|div|img)\b/.test(d) ? d : d.trim() ? `<p>${d}</p>` : "";
    if ((T === "B" || T === "STRONG") && /normal|400/.test(n.style.fontWeight)) return d;
    if (T === "SPAN") { let x = d; if (x.trim() && (+n.style.fontWeight >= 600 || n.style.fontWeight === "bold")) x = `<strong>${x}</strong>`; return x.trim() && n.style.fontStyle === "italic" ? `<em>${x}</em>` : x; }
    const p = PASA[T]; return p ? `<${p}>${d}</${p}>` : d;
  };
  return [...doc.body.childNodes].map(nodo).join("").trim();
}
document.execCommand("defaultParagraphSeparator", false, "p");
const enCuerpo = () => { const s = getSelection(); return s.rangeCount && $("cuerpo").contains(s.anchorNode) ? s : null; };
document.addEventListener("selectionchange", () => {
  const s = enCuerpo(); if (!s) return; rango = s.getRangeAt(0).cloneRange();
  const el = s.anchorNode.nodeType === 3 ? s.anchorNode.parentElement : s.anchorNode, dentro = (q) => { const x = el.closest(q); return !!x && $("cuerpo").contains(x) && x !== $("cuerpo"); };
  const on = { h2: dentro("h2"), h3: dentro("h3"), bold: dentro("b,strong"), italic: dentro("i,em"), insertUnorderedList: dentro("ul"), insertOrderedList: dentro("ol"), link: dentro("a") };
  document.querySelectorAll(".herr [data-c]").forEach((b) => b.classList.toggle("on", !!on[b.dataset.c]));
});
const volverRango = () => { $("cuerpo").focus(); const s = getSelection(); s.removeAllRanges(); if (rango && $("cuerpo").contains(rango.startContainer)) s.addRange(rango); else { const r = document.createRange(); r.selectNodeContents($("cuerpo")); r.collapse(false); s.addRange(r); } };
function insertarBloque(html) {
  volverRango(); let n = getSelection().getRangeAt(0).endContainer;
  while (n !== $("cuerpo") && n.parentNode !== $("cuerpo")) n = n.parentNode;
  const c = document.createElement("template"); c.innerHTML = html + "<p><br></p>"; const p = c.content.lastChild;
  n === $("cuerpo") ? n.append(c.content) : n.after(c.content);
  const r = document.createRange(); r.setStart(p, 0); const s = getSelection(); s.removeAllRanges(); s.addRange(r); cambio();
}
document.querySelector(".herr").onmousedown = (e) => e.preventDefault();
document.querySelector(".herr").onclick = (e) => {
  const b = e.target.closest("[data-c]"); if (!b) return; const c = b.dataset.c;
  if (c === "foto") return elegirFoto({}, (f, alt) => insertarBloque(`<img src="${esc(f)}" alt="${esc(alt)}">`));
  if (c === "tabla") return insertarBloque(`<div class="tabla"><table><thead><tr><th>Opción</th><th>Ventaja</th><th>Ten en cuenta</th></tr></thead><tbody>${"<tr><td><br></td><td><br></td><td><br></td></tr>".repeat(3)}</tbody></table></div>`);
  if (c === "link") {
    if (!rango || (rango.collapsed && !document.querySelector(".herr [data-c=link].on"))) return avisar("Primero selecciona las palabras que llevarán el enlace.");
    if (rango.collapsed) { const a = (rango.startContainer.nodeType === 3 ? rango.startContainer.parentElement : rango.startContainer).closest("a"); rango = document.createRange(); rango.selectNodeContents(a); $("lUrl").value = a.getAttribute("href"); } else $("lUrl").value = "";
    error("lErr", ""); return $("mLink").showModal();
  }
  volverRango(); ["p", "h2", "h3"].includes(c) ? document.execCommand("formatBlock", false, c) : document.execCommand(c); cambio();
};
$("cuerpo").addEventListener("paste", (e) => { e.preventDefault(); const h = e.clipboardData.getData("text/html"), l = h && limpiar(h); l ? document.execCommand("insertHTML", false, l) : document.execCommand("insertText", false, e.clipboardData.getData("text/plain")); });
$("cuerpo").addEventListener("drop", (e) => e.preventDefault());
$("cuerpo").addEventListener("click", (e) => { const i = e.target; if (i.tagName === "IMG") elegirFoto({ foto: i.getAttribute("src"), alt: i.alt, quitar: () => { i.remove(); cambio(); } }, (f, alt) => { i.src = f; i.alt = alt; cambio(); }); });
$("mLink").querySelector("form").onsubmit = (e) => {
  e.preventDefault(); let u = $("lUrl").value.trim(); if (u && !/^[a-z]+:/i.test(u) && !/^\/(?!\/)/.test(u)) u = "https://" + u;
  let ok = /^\/(?!\/)\S*$/.test(u); if (!ok) try { const x = new URL(u); ok = /^https?:$/.test(x.protocol) && x.hostname.includes("."); } catch {}
  if (!ok) return error("lErr", "Escribe una dirección completa, por ejemplo rocomuebleria.com");
  $("mLink").close(); volverRango(); document.execCommand("createLink", false, u); cambio();
};

/* ---------- fotos ---------- */
let banco = [], sel = "", listo = null;
function pintarFotos() { $("fotos").innerHTML = banco.map((f, i) => `<button type="button" data-i="${i}" aria-pressed="${f.src === sel}" aria-label="Foto ${i + 1}"><img src="${esc(f.mini)}" alt="" loading="lazy"></button>`).join(""); }
async function elegirFoto({ foto = "", alt = "", quitar = null }, fn) {
  sel = foto; listo = fn; $("fAlt").value = alt; error("fErr", ""); $("fQuitar").hidden = !quitar; $("fQuitar").onclick = () => { $("mFoto").close(); quitar(); };
  $("mFoto").showModal(); pintarFotos(); try { banco = (await api("fotos")).fotos; pintarFotos(); } catch (x) { error("fErr", x.message); }
}
$("fotos").onclick = (e) => { const b = e.target.closest("[data-i]"); if (b) { sel = banco[b.dataset.i].src; $("fotos").querySelectorAll("button").forEach((x) => x.setAttribute("aria-pressed", x === b)); } };
$("archivo").onchange = async (e) => {
  const f = e.target.files[0]; e.target.value = ""; if (!f) return; error("fErr", ""); $("lArchivo").textContent = "Subiendo foto";
  try {
    let b; try { b = await createImageBitmap(f); } catch { throw new Error("No se pudo abrir esa foto. Prueba con una JPG o PNG."); }
    const k = Math.min(1, 2000 / Math.max(b.width, b.height)), c = document.createElement("canvas"); c.width = Math.round(b.width * k); c.height = Math.round(b.height * k);
    const x = c.getContext("2d"); x.fillStyle = "#fff"; x.fillRect(0, 0, c.width, c.height); x.drawImage(b, 0, 0, c.width, c.height);
    const d = new FormData(); d.append("foto", await new Promise((r) => c.toBlob(r, "image/jpeg", 0.92)), slugDe(f.name.replace(/\.[^.]+$/, "")) + ".jpg");
    const r = await api("subir", {}, d); sel = r.foto.src; banco = (await api("fotos")).fotos; pintarFotos(); $("fotos").scrollTop = 0; $("fAlt").focus();
  } catch (x) { error("fErr", x.message); }
  $("lArchivo").textContent = "Subir desde mi equipo";
};
$("mFoto").querySelector("form").onsubmit = (e) => { e.preventDefault(); if (!sel) return error("fErr", "Elige una foto."); if (!$("fAlt").value.trim()) { error("fErr", "Escribe qué se ve en la foto."); return $("fAlt").focus(); } $("mFoto").close(); listo(sel, $("fAlt").value.trim()); };

/* ---------- vista previa y publicar ---------- */
$("vista").onclick = async () => { if (!(await salvar())) return; $("marco").src = `vista.php?id=${act.id}&n=${Date.now()}`; $("mVista").showModal(); };
document.querySelectorAll("[data-v]").forEach((b) => (b.onclick = () => { $("marco").className = b.dataset.v; document.querySelectorAll("[data-v]").forEach((x) => x.setAttribute("aria-pressed", x === b)); }));
$("publicar").onclick = () => {
  const falta = puntos().filter(([ok, , ob]) => ob && !ok).map((x) => x[1]);
  if (falta.length) return confirmar("Todavía falta algo", `<ul class="lista">${falta.map((x) => `<li>${esc(x)}</li>`).join("")}</ul>`, "Seguir editando", () => {});
  const nuevo = !act.publicado;
  confirmar(nuevo ? "¿Publicar este artículo?" : "¿Actualizar este artículo?", `<p>Lo verá cualquier persona en<br><strong>rocomuebleria.com/blog/${esc(act.slug)}</strong></p>`, nuevo ? "Publicar" : "Actualizar", async () => {
    if (!(await salvar())) return; const a = act; $("publicar").disabled = true;
    try { const r = (await api("publicar", { id: a.id, version: a.version })).articulo; Object.assign(a, { publicado: true, cambios: r.cambios, fijo: true, slug: r.slug, slugVivo: r.slugVivo }); $("slug").value = a.slug; $("slug").disabled = true; revisar(); if (!a.sucio) estado(); avisar(nuevo ? "Artículo publicado." : "Artículo actualizado."); }
    catch (x) { x.estado === 401 ? reentrar() : x.estado === 409 ? choque() : avisar(x.message); }
    $("publicar").disabled = false;
  });
};

if (yo && !location.hash.startsWith("#acceso=")) abrirLista().catch(falla); else modoEntrar();
})();
