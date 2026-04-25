/* =========================================================
   Schneider Beratung – Prototyp / Bewegung
   ========================================================= */

(function () {
  "use strict";

  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ---------- Scroll-Progress ---------- */
  const progress = document.querySelector(".scroll-progress__bar");
  function updateProgress() {
    if (!progress) return;
    const h = document.documentElement;
    const scrolled = h.scrollTop / (h.scrollHeight - h.clientHeight);
    progress.style.width = (scrolled * 100).toFixed(2) + "%";
  }
  document.addEventListener("scroll", updateProgress, { passive: true });
  updateProgress();

  /* ---------- Sticky-Nav-State ---------- */
  const nav = document.querySelector(".nav");
  function navState() {
    if (!nav) return;
    nav.classList.toggle("is-scrolled", window.scrollY > 24);
  }
  document.addEventListener("scroll", navState, { passive: true });
  navState();

  /* ---------- Mobile-Toggle ---------- */
  const toggle = document.querySelector(".nav__toggle");
  if (toggle) {
    toggle.addEventListener("click", () => {
      document.body.classList.toggle("menu-open");
    });
    document.querySelectorAll(".nav__list a").forEach(a =>
      a.addEventListener("click", () => document.body.classList.remove("menu-open"))
    );
  }

  /* ---------- Word-Reveal für Headlines ---------- */
  document.querySelectorAll("[data-split]").forEach(el => {
    const text = el.textContent;
    const html = text.split(" ").map(word => {
      const trimmed = word.trim();
      if (!trimmed) return " ";
      return `<span class="reveal-word"><span>${trimmed}</span></span>`;
    }).join(" ");
    el.innerHTML = html;
  });

  /* ---------- IntersectionObserver: reveal + word ---------- */
  if (!reduced && "IntersectionObserver" in window) {
    const io = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-in");
          // Stagger für Words
          if (entry.target.matches("[data-split]")) {
            const words = entry.target.querySelectorAll(".reveal-word");
            words.forEach((w, i) => {
              setTimeout(() => w.classList.add("is-in"), i * 65);
            });
          }
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15, rootMargin: "0px 0px -8% 0px" });

    document.querySelectorAll(".reveal, [data-split]").forEach(el => io.observe(el));
  } else {
    document.querySelectorAll(".reveal, [data-split]").forEach(el => {
      el.classList.add("is-in");
      el.querySelectorAll(".reveal-word").forEach(w => w.classList.add("is-in"));
    });
  }

  /* ---------- Mouse-Parallax (Hero-Shapes) ---------- */
  if (!reduced && window.matchMedia("(hover: hover) and (pointer: fine)").matches) {
    const shapes = document.querySelectorAll(".hero__shape");
    if (shapes.length) {
      let raf;
      window.addEventListener("mousemove", (e) => {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(() => {
          const x = (e.clientX / window.innerWidth - 0.5);
          const y = (e.clientY / window.innerHeight - 0.5);
          shapes.forEach((s, i) => {
            const f = (i + 1) * 18;
            s.style.transform = `translate(${x * f}px, ${y * f}px)`;
          });
        });
      });
    }
  }

  /* ---------- Scroll-Parallax (Hero-Shapes) ---------- */
  if (!reduced) {
    const shapes = document.querySelectorAll(".hero__shape");
    if (shapes.length) {
      document.addEventListener("scroll", () => {
        const y = window.scrollY;
        shapes.forEach((s, i) => {
          const speed = 0.08 + i * 0.04;
          s.style.translate = `0 ${y * speed}px`;
        });
      }, { passive: true });
    }
  }

  /* ---------- Cursor-Blob ---------- */
  if (window.matchMedia("(hover: hover) and (pointer: fine)").matches && !reduced) {
    const blob = document.createElement("div");
    blob.className = "blob";
    document.body.appendChild(blob);

    let mx = -100, my = -100, bx = -100, by = -100;
    window.addEventListener("mousemove", (e) => {
      mx = e.clientX; my = e.clientY;
      blob.classList.add("is-active");
    });
    function loop() {
      bx += (mx - bx) * 0.15;
      by += (my - by) * 0.15;
      blob.style.left = bx + "px";
      blob.style.top  = by + "px";
      requestAnimationFrame(loop);
    }
    loop();

    document.querySelectorAll("a, button, .card, .location").forEach(el => {
      el.addEventListener("mouseenter", () => blob.classList.add("is-hover"));
      el.addEventListener("mouseleave", () => blob.classList.remove("is-hover"));
    });
  }

  /* ---------- aktuelle Nav-Seite markieren ---------- */
  const path = location.pathname.split("/").pop() || "index.html";
  document.querySelectorAll(".nav__list a").forEach(a => {
    if (a.getAttribute("href") === path) a.classList.add("is-active");
  });

})();
