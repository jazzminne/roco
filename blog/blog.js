// Menú del celular
(() => {
  const b = document.querySelector(".menu-btn"), m = document.getElementById("menu"), h = document.querySelector(".header");
  const poner = (o) => { b.setAttribute("aria-expanded", String(o)); b.setAttribute("aria-label", o ? "Cerrar menú" : "Abrir menú"); m.classList.toggle("is-open", o); document.body.style.overflow = o ? "hidden" : ""; };
  b.addEventListener("click", () => poner(b.getAttribute("aria-expanded") !== "true"));
  m.addEventListener("click", (e) => { if (e.target.closest("a")) poner(false); });
  addEventListener("keydown", (e) => { if (e.key === "Escape") poner(false); });
  matchMedia("(min-width: 961px)").addEventListener("change", (e) => { if (e.matches) poner(false); });
  const s = () => h.classList.toggle("is-scrolled", scrollY > 40); s(); addEventListener("scroll", s, { passive: true });
})();
