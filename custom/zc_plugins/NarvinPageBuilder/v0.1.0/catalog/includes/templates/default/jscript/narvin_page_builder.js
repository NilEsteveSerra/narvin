(function () {
  'use strict';

  function clampInt(val, min, max, fallback) {
    var parsed = parseInt(val, 10);
    if (Number.isNaN(parsed)) {
      return fallback;
    }
    return Math.max(min, Math.min(max, parsed));
  }

  function directChildByClass(parent, className) {
    for (var i = 0; i < parent.children.length; i++) {
      if (parent.children[i].classList && parent.children[i].classList.contains(className)) {
        return parent.children[i];
      }
    }
    return null;
  }

  function initSliders() {
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-npb-slider]').forEach(function (slider) {
      if (slider.dataset.npbBound === '1') {
        return;
      }
      slider.dataset.npbBound = '1';

      var track = directChildByClass(slider, 'npb-slider-track');
      if (!track) {
        return;
      }
      var slides = Array.prototype.filter.call(track.children, function (node) {
        return node.classList && node.classList.contains('npb-slide');
      });
      if (slides.length === 0) {
        return;
      }

      var desktopCount = clampInt(slider.getAttribute('data-slides-desktop'), 1, 6, 1);
      var tabletCount = clampInt(slider.getAttribute('data-slides-tablet'), 1, 4, 1);
      var mobileCount = clampInt(slider.getAttribute('data-slides-mobile'), 1, 3, 1);
      var stepMode = slider.getAttribute('data-step-mode') === 'group' ? 'group' : 'one';
      var gapPx = clampInt(slider.getAttribute('data-gap'), 0, 64, 0);
      var loop = slider.getAttribute('data-loop') !== '0';

      var prevBtn = directChildByClass(slider, 'npb-slider-prev');
      var nextBtn = directChildByClass(slider, 'npb-slider-next');
      var dotsWrap = directChildByClass(slider, 'npb-slider-dots');
      var dotLabel = (dotsWrap && dotsWrap.getAttribute('data-dot-label')) || 'Go to slide';

      var pageIdx = 0;
      var positions = [0];
      var dotButtons = [];
      var timerId = null;

      function getPerView() {
        var w = window.innerWidth || document.documentElement.clientWidth || 1200;
        if (w >= 992) {
          return desktopCount;
        }
        if (w >= 768) {
          return tabletCount;
        }
        return mobileCount;
      }

      function computePositions(perView) {
        var maxStart = Math.max(0, slides.length - perView);
        var step = stepMode === 'group' ? Math.max(1, perView) : 1;
        var list = [];
        for (var p = 0; p <= maxStart; p += step) {
          list.push(p);
        }
        if (list.length === 0) {
          list.push(0);
        } else if (list[list.length - 1] < maxStart) {
          list.push(maxStart);
        }
        return list;
      }

      function syncDotsUi() {
        dotButtons.forEach(function (dot, i) {
          dot.setAttribute('aria-current', i === pageIdx ? 'true' : 'false');
        });
      }

      function goToPage(nextPageIdx) {
        if (positions.length <= 1) {
          pageIdx = 0;
          track.style.transform = 'translateX(0px)';
          syncDotsUi();
          return;
        }
        if (loop) {
          pageIdx = ((nextPageIdx % positions.length) + positions.length) % positions.length;
        } else {
          pageIdx = Math.max(0, Math.min(positions.length - 1, nextPageIdx));
        }
        var targetSlide = slides[positions[pageIdx]];
        var offset = targetSlide ? targetSlide.offsetLeft : 0;
        track.style.transform = 'translateX(-' + offset + 'px)';
        syncDotsUi();
      }

      function rebuildLayout() {
        var perView = Math.min(slides.length, getPerView());
        slider.style.setProperty('--npb-slides-per-view', String(perView));
        slider.style.setProperty('--npb-slide-gap', (perView > 1 ? gapPx : 0) + 'px');

        positions = computePositions(perView);
        var hasMultiPages = positions.length > 1;

        if (prevBtn) {
          prevBtn.hidden = !hasMultiPages;
        }
        if (nextBtn) {
          nextBtn.hidden = !hasMultiPages;
        }
        if (dotsWrap) {
          dotsWrap.hidden = !hasMultiPages;
          if (hasMultiPages) {
            dotButtons = [];
            var frag = document.createDocumentFragment();
            for (var i = 0; i < positions.length; i++) {
              (function (idx) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'npb-slider-dot';
                btn.setAttribute('aria-label', dotLabel + ' ' + (idx + 1));
                btn.setAttribute('aria-current', idx === pageIdx ? 'true' : 'false');
                btn.addEventListener('click', function () {
                  goToPage(idx);
                });
                dotButtons.push(btn);
                frag.appendChild(btn);
              })(i);
            }
            dotsWrap.replaceChildren(frag);
          } else {
            dotButtons = [];
            dotsWrap.replaceChildren();
          }
        }

        if (pageIdx >= positions.length) {
          pageIdx = positions.length - 1;
        }
        goToPage(pageIdx);
      }

      if (prevBtn) {
        prevBtn.addEventListener('click', function () {
          goToPage(pageIdx - 1);
        });
      }
      if (nextBtn) {
        nextBtn.addEventListener('click', function () {
          goToPage(pageIdx + 1);
        });
      }

      rebuildLayout();

      var resizeTimer = null;
      window.addEventListener('resize', function () {
        if (resizeTimer) {
          window.clearTimeout(resizeTimer);
        }
        resizeTimer = window.setTimeout(rebuildLayout, 100);
      });

      var autoplay = slider.getAttribute('data-autoplay') === '1' && !reducedMotion;
      var interval = Math.max(2000, parseInt(slider.getAttribute('data-interval') || '5000', 10));
      function startAuto() {
        if (autoplay && positions.length > 1 && !timerId) {
          timerId = window.setInterval(function () {
            goToPage(pageIdx + 1);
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
