(function () {
  const header = document.querySelector(".site-header");
  if (header) {
    const applyHeight = () => {
      document.documentElement.style.setProperty("--header-h", header.offsetHeight + "px");
    };
    const onScroll = () => header.classList.toggle("is-scrolled", window.scrollY > 12);
    applyHeight();
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    if ("ResizeObserver" in window) new ResizeObserver(applyHeight).observe(header);
  }

  const toggle = document.querySelector(".menu-toggle");
  const menu = document.querySelector(".mobile-nav");
  const setMenu = (open) => {
    if (!menu || !toggle) return;
    menu.classList.toggle("is-open", open);
    toggle.setAttribute("aria-expanded", open ? "true" : "false");
    document.body.classList.toggle("nav-open", open);
    if (open) menu.removeAttribute("inert");
    else menu.setAttribute("inert", "");
  };
  toggle?.addEventListener("click", () => setMenu(!menu.classList.contains("is-open")));
  menu?.querySelectorAll("a").forEach((link) => link.addEventListener("click", () => setMenu(false)));
  window.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && menu?.classList.contains("is-open")) {
      setMenu(false);
      toggle?.focus();
    }
  });
  const desktop = window.matchMedia("(min-width: 1024px)");
  desktop.addEventListener("change", () => {
    if (desktop.matches) setMenu(false);
  });

  const reveals = document.querySelectorAll(".reveal");
  const showAll = () => reveals.forEach((node) => node.classList.add("is-visible"));
  if (!reveals.length) {
    /* nothing to reveal */
  } else if (!("IntersectionObserver" in window) || window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    showAll();
  } else {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add("is-visible");
          observer.unobserve(entry.target);
        });
      },
      { threshold: 0.16 },
    );
    reveals.forEach((node) => observer.observe(node));
  }

  document.querySelectorAll("[data-filter-group]").forEach((group) => {
    const buttons = group.querySelectorAll("[data-filter]");
    const items = group.querySelectorAll("[data-filters]");
    const grid = group.querySelector("[data-grid]");
    buttons.forEach((button) => {
      button.addEventListener("click", () => {
        const filter = button.getAttribute("data-filter");
        buttons.forEach((item) => {
          const active = item === button;
          item.classList.toggle("is-active", active);
          item.setAttribute("aria-pressed", active ? "true" : "false");
        });
        let visible = 0;
        items.forEach((item) => {
          const filters = (item.getAttribute("data-filters") || "").split("|");
          const show = filter === "All" || filters.includes(filter);
          item.hidden = !show;
          if (show) visible += 1;
        });
        if (grid) {
          grid.classList.toggle("is-single", visible === 1);
          grid.classList.toggle("is-pair", visible === 2);
        }
      });
    });
  });

  const toast = document.querySelector("[data-toast]");
  if (toast) {
    const hide = () => toast.classList.remove("is-visible");
    requestAnimationFrame(() => toast.classList.add("is-visible"));
    toast.querySelector("[data-toast-close]")?.addEventListener("click", hide);
    window.setTimeout(hide, 6500);
  }

  document.querySelectorAll("[data-event-filter]").forEach((bar) => {
    const buttons = bar.querySelectorAll("[data-status]");
    const root = bar.closest("[data-event-index]");
    buttons.forEach((button) => {
      button.addEventListener("click", () => {
        const status = button.getAttribute("data-status");
        buttons.forEach((item) => {
          const active = item === button;
          item.classList.toggle("is-active", active);
          item.setAttribute("aria-pressed", active ? "true" : "false");
        });
        root?.querySelectorAll("[data-event-status]").forEach((card) => {
          const match = status === "all" || card.getAttribute("data-event-status") === status;
          card.hidden = !match;
        });
        const empty = root?.querySelector("[data-event-empty]");
        const shown = root?.querySelectorAll("[data-event-status]:not([hidden])").length || 0;
        if (empty) empty.hidden = shown !== 0;
      });
    });
  });
})();
