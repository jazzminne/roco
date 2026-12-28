(() => {
  const WA = "523241063196";
  const header = document.querySelector(".header");

  // Header más sólido al hacer scroll
  const onScroll = () => header.classList.toggle("is-scrolled", window.scrollY > 40);
  onScroll();
  window.addEventListener("scroll", onScroll, { passive: true });

  // Menú móvil: baja desde la barra y regresa por el mismo camino
  const btn = document.querySelector(".menu-btn");
  const menu = document.getElementById("menu");
  const setMenu = (open) => {
    btn.setAttribute("aria-expanded", String(open));
    btn.setAttribute("aria-label", open ? "Cerrar menú" : "Abrir menú");
    menu.classList.toggle("is-open", open);
    document.body.style.overflow = open ? "hidden" : "";
  };
  btn.addEventListener("click", () => setMenu(btn.getAttribute("aria-expanded") !== "true"));
  menu.addEventListener("click", (e) => { if (e.target.closest("a")) setMenu(false); });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") setMenu(false); });
  window.matchMedia("(min-width: 961px)").addEventListener("change", (e) => { if (e.matches) setMenu(false); });

  // Sección activa en la barra (dónde estoy)
  const navLinks = [...document.querySelectorAll(".header__side a[href^='#']")];
  const sections = navLinks.map((a) => document.querySelector(a.getAttribute("href"))).filter(Boolean);
  if ("IntersectionObserver" in window) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        navLinks.forEach((a) => {
          if (a.getAttribute("href") === `#${entry.target.id}`) a.setAttribute("aria-current", "true");
          else a.removeAttribute("aria-current");
        });
      });
    }, { rootMargin: "-45% 0px -50% 0px" });
    sections.forEach((s) => io.observe(s));
    // en el hero no hay sección activa
    const hero = document.querySelector(".hero");
    new IntersectionObserver(([e]) => {
      if (e.isIntersecting) navLinks.forEach((a) => a.removeAttribute("aria-current"));
    }, { rootMargin: "-45% 0px -50% 0px" }).observe(hero);
  }

  // Formulario → WhatsApp, con validación en línea (al salir de cada campo)
  const form = document.getElementById("quote-form");
  const status = document.getElementById("form-status");
  const rules = {
    "f-tipo": (v) => v !== "",
    "f-msg": (v) => v.trim().length >= 5,
    "f-nombre": (v) => v.trim().length >= 2,
    "f-tel": (v) => v.replace(/\D/g, "").length >= 10,
  };
  const check = (id) => {
    const el = document.getElementById(id);
    const valid = rules[id](el.value);
    const field = el.closest(".field");
    field.classList.toggle("is-invalid", !valid);
    field.classList.toggle("is-valid", valid);
    el.setAttribute("aria-invalid", String(!valid));
    return valid;
  };
  Object.keys(rules).forEach((id) => {
    const el = document.getElementById(id);
    el.addEventListener("blur", () => { if (el.value !== "" || el.dataset.touched) check(id); el.dataset.touched = "1"; });
    el.addEventListener("change", () => check(id));
    el.addEventListener("input", () => {
      const field = el.closest(".field");
      if (field.classList.contains("is-invalid") || field.classList.contains("is-valid")) check(id);
    });
  });

  form.addEventListener("submit", (e) => {
    e.preventDefault();
    const bad = Object.keys(rules).filter((id) => !check(id));
    if (bad.length) { document.getElementById(bad[0]).focus(); return; }

    const d = Object.fromEntries(new FormData(form));
    const lines = [
      "Hola ROCO, quiero cotizar un mueble.",
      "",
      `*Nombre:* ${d.nombre.trim()}`,
      `*Teléfono:* ${d.telefono.trim()}`,
      `*Mueble:* ${d.tipo}`,
      d.medidas.trim() ? `*Medidas del espacio o personas:* ${d.medidas.trim()}` : null,
      d.tela ? `*Tela o tapiz:* ${d.tela}` : null,
      d.madera.trim() ? `*Tipo de madera:* ${d.madera.trim()}` : null,
      "",
      `*Idea:* ${d.mensaje.trim()}`,
      d.foto ? "*Foto de referencia:* Sí, la envío en este chat." : null,
    ].filter((l) => typeof l === "string");

    window.open(`https://wa.me/${WA}?text=${encodeURIComponent(lines.join("\n"))}`, "_blank", "noopener");
    status.textContent = d.foto
      ? "Listo: envía tu solicitud en WhatsApp y después adjunta tu foto en el mismo chat."
      : "Listo: revisa WhatsApp y presiona enviar para mandarnos tu solicitud.";
    status.classList.add("is-ok");
  });
})();
