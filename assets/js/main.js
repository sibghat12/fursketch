/* Fursketch — small progressive enhancements. The site works without JS. */
(function () {
  'use strict';

  /* Mobile navigation */
  var toggle = document.querySelector('[data-nav-toggle]');
  var nav    = document.querySelector('[data-nav]');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    nav.addEventListener('click', function (e) {
      if (e.target.tagName === 'A') { nav.classList.remove('is-open'); }
    });
  }

  /* Reveal elements as they scroll into view */
  var reveals = document.querySelectorAll('.reveal');
  if (reveals.length) {
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-in');
            io.unobserve(entry.target);
          }
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
      reveals.forEach(function (el, i) {
        el.style.transitionDelay = Math.min(i % 4, 3) * 70 + 'ms';
        io.observe(el);
      });
    } else {
      reveals.forEach(function (el) { el.classList.add('is-in'); });
    }
  }

  /* Live preview for photo uploads on the commission form */
  document.querySelectorAll('[data-preview-target]').forEach(function (input) {
    input.addEventListener('change', function () {
      var box = document.querySelector(input.dataset.previewTarget);
      if (!box) return;
      box.innerHTML = '';
      Array.prototype.forEach.call(input.files || [], function (file) {
        if (!file.type.startsWith('image/')) return;
        var img = document.createElement('img');
        img.style.cssText = 'width:84px;height:84px;object-fit:cover;border:1px solid var(--line)';
        img.src = URL.createObjectURL(file);
        box.appendChild(img);
      });
    });
  });

  /* Guard against double-submitting a form */
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type="submit"]');
      if (btn) { btn.classList.add('is-disabled'); btn.textContent = 'Please wait…'; }
    });
  });
})();
