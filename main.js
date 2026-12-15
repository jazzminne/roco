(() => {
  const WA = "523241063196";
  const header = document.querySelector(".header");

  // Header sólido al hacer scroll
  const onScroll = () => header.classList.toggle("is-scrolled", window.scrollY > 40);
  onScroll();
  window.addEventListener("scroll", onScroll, { passive: true });

  // Menú móvil
  const btn = document.querySelector(".menu-btn");
  const menu = document.getElementById("menu");
  const setMenu = (open) => {
    btn.setAttribute("aria-expanded", String(open));
    btn.setAttribute("aria-label", open ? "Cerrar menú" : "Abrir menú");
    menu.hidden = !open;
    document.body.style.overflow = open ? "hidden" : "";
  };
  btn.addEventListener("click", () => setMenu(btn.getAttribute("aria-expanded") !== "true"));
  menu.addEventListener("click", (e) => { if (e.target.closest("a")) setMenu(false); });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") setMenu(false); });

  // Formulario → WhatsApp
  const form = document.getElementById("quote-form");
  const status = document.getElementById("form-status");
  const rules = [
    ["f-nombre", (v) => v.trim().length >= 2],
    ["f-tel", (v) => v.replace(/\D/g, "").length >= 10],
    ["f-tipo", (v) => v !== ""],
    ["f-msg", (v) => v.trim().length >= 5],
  ];
  const check = (id, ok) => {
    const el = document.getElementById(id);
    const valid = ok(el.value);
    el.closest(".field").classList.toggle("is-invalid", !valid);
    el.setAttribute("aria-invalid", String(!valid));
    return valid;
  };
  rules.forEach(([id, ok]) => {
    const el = document.getElementById(id);
    el.addEventListener("input", () => {
      if (el.closest(".field").classList.contains("is-invalid")) check(id, ok);
    });
  });

  form.addEventListener("submit", (e) => {
    e.preventDefault();
    const results = rules.map(([id, ok]) => check(id, ok));
    const firstBad = rules[results.indexOf(false)];
    if (firstBad) { document.getElementById(firstBad[0]).focus(); return; }

    const d = Object.fromEntries(new FormData(form));
    const lines = [
      "Hola ROCO DESIGN, quiero cotizar un mueble a la medida.",
      "",
      `*Nombre:* ${d.nombre.trim()}`,
      `*Teléfono:* ${d.telefono.trim()}`,
      `*Mueble:* ${d.tipo}`,
      d.medidas.trim() ? `*Medidas:* ${d.medidas.trim()}` : null,
      d.material ? `*Material:* ${d.material}` : null,
      `*Tienda:* ${d.tienda}`,
      "",
      `*Idea:* ${d.mensaje.trim()}`,
    ].filter((l) => typeof l === "string");

    window.open(`https://wa.me/${WA}?text=${encodeURIComponent(lines.join("\n"))}`, "_blank", "noopener");
    status.textContent = "Listo: revisa WhatsApp y presiona enviar para mandarnos tu solicitud.";
    status.classList.add("is-ok");
  });
})();
