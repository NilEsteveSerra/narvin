(function () {
  'use strict';

  function initSliders() {
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-npb-slider]').forEach(function (slider) {
      if (slider.dataset.npbBound === '1') {
        return;
      }
      slider.dataset.npbBound = '1';

      var track = slider.querySelector('.npb-slider-track');
      var slides = slider.querySelectorAll('.npb-slide');
      if (!track || slides.length <= 1) {
        return;
      }

      var index = 0;
      var dots = slider.querySelectorAll('.npb-slider-dot');
      var prevBtn = slider.querySelector('.npb-slider-prev');
      var nextBtn = slider.querySelector('.npb-slider-next');
      var timerId = null;

      function goTo(nextIndex) {
        index = (nextIndex + slides.length) % slides.length;
        track.style.transform = 'translateX(-' + (index * 100) + '%)';
        dots.forEach(function (dot, i) {
          dot.setAttribute('aria-current', i === index ? 'true' : 'false');
        });
      }

      if (prevBtn) {
        prevBtn.addEventListener('click', function () {
          goTo(index - 1);
        });
      }
      if (nextBtn) {
        nextBtn.addEventListener('click', function () {
          goTo(index + 1);
        });
      }
      dots.forEach(function (dot, i) {
        dot.addEventListener('click', function () {
          goTo(i);
        });
      });

      var autoplay = slider.getAttribute('data-autoplay') === '1' && !reducedMotion;
      var interval = Math.max(2000, parseInt(slider.getAttribute('data-interval') || '5000', 10));
      function startAuto() {
        if (autoplay && !timerId) {
          timerId = window.setInterval(function () {
            goTo(index + 1);
          }, interval);
        }
      }
      function stopAuto() {
        if (timerId) {
          window.clearInterval(timerId);
          timerId = null;
        }
      }

      slider.addEventListener('mouseenter', stopAuto);
      slider.addEventListener('mouseleave', startAuto);
      startAuto();
    });
  }

  function pad2(n) {
    return String(Math.max(0, n)).padStart(2, '0');
  }

  function initCountdowns() {
    document.querySelectorAll('[data-npb-countdown]').forEach(function (el) {
      if (el.dataset.npbBound === '1') {
        return;
      }
      el.dataset.npbBound = '1';

      var targetStr = el.getAttribute('data-end') || '';
      var targetMs = Date.parse(targetStr);
      if (Number.isNaN(targetMs)) {
        return;
      }

      var expiredText = el.getAttribute('data-expired') || 'Offer ended';

      function renderUnit(val, label) {
        var box = document.createElement('div');
        box.className = 'npb-countdown-unit';
        var strong = document.createElement('strong');
        strong.textContent = pad2(val);
        var span = document.createElement('span');
        span.textContent = label;
        box.appendChild(strong);
        box.appendChild(span);
        return box;
      }

      function tick() {
        var diff = Math.floor((targetMs - Date.now()) / 1000);
        if (diff <= 0) {
          var ended = document.createElement('span');
          ended.className = 'npb-countdown-expired';
          ended.textContent = expiredText;
          el.replaceChildren(ended);
          return false;
        }
        var days = Math.floor(diff / 86400);
        var hours = Math.floor((diff % 86400) / 3600);
        var mins = Math.floor((diff % 3600) / 60);
        var secs = diff % 60;
        el.replaceChildren(
          renderUnit(days, 'd'),
          renderUnit(hours, 'h'),
          renderUnit(mins, 'm'),
          renderUnit(secs, 's')
        );
        return true;
      }

      if (tick()) {
        var iv = window.setInterval(function () {
          if (!tick()) {
            window.clearInterval(iv);
          }
        }, 1000);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initSliders();
    initCountdowns();
  });
})();
