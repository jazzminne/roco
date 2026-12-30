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

  // Hero: cada 5.5 s cambian la palabra y las dos fotos
  (() => {
    const hero = document.querySelector(".hero");
    const [word, big, small, pager, line] = ["word", "big", "small", "pager", "line i"].map((c) => hero.querySelector(".hero__" + c));
    const pause = hero.querySelector(".hero__pause");
    const calm = matchMedia("(prefers-reduced-motion: reduce)").matches;
    const EASE = "cubic-bezier(.16,1,.3,1)", WIPE = "cubic-bezier(.77,0,.175,1)", TIME = 5500;
    // palabra, tamaño vertical (% del alto), foto grande [nombre, ancho, alt, estilo], foto chica, estilo de la chica
    const scenes = [
      { word: "Salas" },
      { word: "Comedores", s: 17, big: ["comedor-negro-dorado-ixtlan-del-rio", 864, "Comedor de cristal con base dorada y sillas negras"], small: ["comedor-cristal-sillas-grises-ixtlan-del-rio-600", "Comedor de cristal con sillas grises"], css: "object-position:50% 72%" },
      { word: "Recámaras", s: 17, big: ["recamara-madera-banca-ixtlan-del-rio", 738, "Recámara de madera con cabecera, buró, tocador con espejo y banca tapizada en Mueblería Roco, Ixtlán del Río", "object-position:100% 50%"], sizes: "(max-width: 960px) 78vw, max(35vw, 74svh)", small: ["recamara", "Detalle del buró y la cabecera"], css: "object-position:100% 52%;transform:scale(1.7);transform-origin:100% 55%" },
      { word: "Decoración", s: 16, big: ["palmera-decorativa-maceta-negra", 756, "Palmera decorativa en maceta negra con piedras blancas, junto a una mesa auxiliar dorada y un espejo ovalado"], small: ["nosotros-mueble-tv", "Mueble de madera con lámpara y figuras decorativas"] },
    ];
    let now = 0, timer, stopped = calm, visible = true;

    const layer = (box, attrs, alt, css) => {
      const div = document.createElement("div");
      div.className = "hero__layer";
      const img = new Image();
      img.alt = alt;
      if (css) img.style.cssText = css;
      Object.assign(img, attrs);
      div.append(img);
      box.append(div);
      return img.decode().catch(() => {});
    };
    const sync = () => { if (timer) stopped || !visible || document.hidden ? timer.pause() : timer.play(); };
    const count = () => {
      timer?.cancel();
      if (calm) return;
      timer = line.animate({ transform: ["scaleY(0)", "scaleY(1)"] }, { duration: TIME, fill: "forwards" });
      timer.onfinish = () => go((now + 1) % scenes.length);
      sync();
    };
    const go = async (i) => {
      if (i === now) return;
      await scenes[i].ready;
      const old = now;
      now = i;
      [big, small].forEach((box, k) => [...box.children].forEach((l, n) => {
        l.classList.toggle("is-prev", n === old);
        l.classList.toggle("is-on", n === i);
        if (n !== i) return;
        if (calm) { l.animate({ opacity: [0, 1] }, 250); return; }
        const t = { duration: 950, delay: k * 130, easing: WIPE, fill: "backwards" };
        l.animate({ clipPath: [k ? "inset(0 100% 0 0)" : "inset(100% 0 0 0)", "inset(0)"] }, t);
        l.firstChild.animate({ scale: [1.14, 1] }, { ...t, duration: 1500, easing: EASE });
      }));
      const shift = (v) => (innerWidth > 960 ? `0 ${v}px` : `${-v}px 0`);
      [...word.children].forEach((w, n) => {
        w.classList.toggle("is-on", n === i);
        if (calm) return;
        if (n === old) w.animate({ opacity: [1, 0], translate: ["0 0", shift(-40)] }, { duration: 300, easing: "ease-out" });
        if (n === i) w.animate({ opacity: [0, 1], translate: [shift(90), "0 0"] }, { duration: 900, delay: 260, easing: EASE, fill: "backwards" });
      });
      pager.querySelectorAll("[data-i]").forEach((b, n) => b.setAttribute("aria-current", String(n === i)));
      count();
    };

    scenes.forEach((s, i) => {
      if (i) {
        const span = document.createElement("span");
        span.textContent = s.word;
        span.style.setProperty("--s", s.s);
        word.append(span);
      }
      const b = document.createElement("button");
      b.type = "button";
      b.textContent = s.word;
      b.dataset.i = i;
      b.setAttribute("aria-current", String(i === 0));
      pager.append(b);
    });
    pager.addEventListener("click", (e) => {
      const b = e.target.closest("button");
      if (!b) return;
      if (b.dataset.i) { go(+b.dataset.i); return; }
      stopped = !stopped;
      pager.classList.toggle("is-paused", stopped);
      pause.setAttribute("aria-label", stopped ? "Reanudar el cambio de fotos" : "Pausar el cambio de fotos");
      sync();
    });
    pause.hidden = calm;

    // las demás fotos se piden cuando la página ya cargó, para no hacerla más lenta
    const start = () => {
      scenes.forEach((s) => {
        if (!s.big) return;
        const [name, w, alt, css] = s.big;
        s.ready = Promise.all([
          layer(big, { sizes: s.sizes || "(max-width: 960px) 78vw, max(35vw, 62svh)", srcset: `img/${name}-600.webp 600w, img/${name}.webp ${w}w`, src: `img/${name}.webp` }, alt, css),
          layer(small, { src: `img/${s.small[0]}.webp` }, s.small[1], s.css),
        ]);
      });
      pager.hidden = false;
      document.addEventListener("visibilitychange", sync);
      new IntersectionObserver(([e]) => { visible = e.isIntersecting; sync(); }, { threshold: .2 }).observe(hero);
      count();
    };
    if (document.readyState === "complete") start(); else window.addEventListener("load", start);
  })();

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
