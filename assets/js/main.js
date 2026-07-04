/* ============================================================
   Varendra University — Main JavaScript
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

  // ── Feather Icons (called again after dynamic content) ──
  if (typeof feather !== 'undefined') feather.replace({ width: 16, height: 16 });

  // ── Navbar scroll effect ────────────────────────────────
  const navbar = document.getElementById('navbar');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 50);
    }, { passive: true });
  }

  // ── Mobile Hamburger ────────────────────────────────────
  const hamburger = document.getElementById('hamburger');
  const navMenu   = document.getElementById('navMenu');
  if (hamburger && navMenu) {
    hamburger.addEventListener('click', () => {
      hamburger.classList.toggle('open');
      navMenu.classList.toggle('open');
      document.body.style.overflow = navMenu.classList.contains('open') ? 'hidden' : '';
    });
    // close on link click
    navMenu.querySelectorAll('a').forEach(a => {
      a.addEventListener('click', () => {
        hamburger.classList.remove('open');
        navMenu.classList.remove('open');
        document.body.style.overflow = '';
      });
    });
  }

  // ── Counter animation ───────────────────────────────────
  const counters = document.querySelectorAll('[data-count]');
  if (counters.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        const el  = entry.target;
        const target = el.dataset.count;
        const isPlus = target.includes('+');
        const num    = parseInt(target.replace(/[^0-9]/g, ''), 10);
        let current  = 0;
        const step   = Math.ceil(num / 60);
        const timer  = setInterval(() => {
          current += step;
          if (current >= num) { current = num; clearInterval(timer); }
          el.textContent = current.toLocaleString() + (isPlus ? '+' : '');
        }, 25);
        io.unobserve(el);
      });
    }, { threshold: .5 });
    counters.forEach(c => io.observe(c));
  }

  // ── Gallery lightbox ────────────────────────────────────
  const lightbox = document.getElementById('lightbox');
  const lbImg    = document.getElementById('lbImg');
  if (lightbox && lbImg) {
    document.querySelectorAll('[data-lightbox]').forEach(el => {
      el.addEventListener('click', () => {
        lbImg.src = el.dataset.lightbox;
        lightbox.classList.add('open');
        document.body.style.overflow = 'hidden';
      });
    });
    const closeLb = () => {
      lightbox.classList.remove('open');
      document.body.style.overflow = '';
      setTimeout(() => { lbImg.src = ''; }, 300);
    };
    document.getElementById('lbClose')?.addEventListener('click', closeLb);
    lightbox.addEventListener('click', e => { if (e.target === lightbox) closeLb(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLb(); });
  }

  // ── Animate elements on scroll ──────────────────────────
  const animateEls = document.querySelectorAll('.animate-on-scroll');
  if (animateEls.length) {
    const aio = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.classList.add('animate-in');
          aio.unobserve(e.target);
        }
      });
    }, { threshold: .15 });
    animateEls.forEach(el => aio.observe(el));
  }

  // ── Form validation ─────────────────────────────────────
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', e => {
      let valid = true;
      form.querySelectorAll('[required]').forEach(field => {
        field.classList.remove('error');
        if (!field.value.trim()) {
          field.classList.add('error');
          field.style.borderColor = '#ef4444';
          valid = false;
        } else {
          field.style.borderColor = '';
        }
      });
      if (!valid) {
        e.preventDefault();
        const first = form.querySelector('.error');
        if (first) first.focus();
      }
    });
  });

  // ── Tab switching ───────────────────────────────────────
  document.querySelectorAll('[data-tab]').forEach(tab => {
    tab.addEventListener('click', () => {
      const group  = tab.dataset.tabGroup;
      const target = tab.dataset.tab;

      document.querySelectorAll(`[data-tab][data-tab-group="${group}"]`).forEach(t => t.classList.remove('active'));
      document.querySelectorAll(`[data-tab-content][data-tab-group="${group}"]`).forEach(c => c.style.display = 'none');

      tab.classList.add('active');
      const content = document.querySelector(`[data-tab-content="${target}"][data-tab-group="${group}"]`);
      if (content) content.style.display = '';
    });
  });

  // ── Department color injection ──────────────────────────
  document.querySelectorAll('[data-dept-color]').forEach(el => {
    el.style.setProperty('--dept-color', el.dataset.deptColor);
  });

  // ── Flash message auto-dismiss ──────────────────────────
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity .4s';
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 400);
    }, 4000);
  });

  // ── Smooth scroll for anchor links ──────────────────────
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
      const target = document.querySelector(a.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

  // ── Admin sidebar active link ───────────────────────────
  const currentPath = window.location.pathname;
  document.querySelectorAll('.admin-nav-link').forEach(link => {
    if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href'))) {
      link.classList.add('active');
    }
  });

  // ── Search / Filter (programs & news pages) ─────────────
  const searchInput = document.getElementById('searchInput');
  const filterCards = document.querySelectorAll('[data-searchable]');
  if (searchInput && filterCards.length) {
    searchInput.addEventListener('input', () => {
      const q = searchInput.value.toLowerCase().trim();
      filterCards.forEach(card => {
        const text = card.textContent.toLowerCase();
        card.style.display = (!q || text.includes(q)) ? '' : 'none';
      });
    });
  }

  // ── Program level filter ────────────────────────────────
  document.querySelectorAll('[data-level-filter]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-level-filter]').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const level = btn.dataset.levelFilter;
      document.querySelectorAll('[data-level]').forEach(card => {
        card.style.display = (!level || level === 'all' || card.dataset.level === level) ? '' : 'none';
      });
    });
  });

});
