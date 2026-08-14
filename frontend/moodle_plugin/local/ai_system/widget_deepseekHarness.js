/* widget_deepseekHarness.js — FAB/Overlay-Steuerung fuer den seitenweiten Chatbot (deepseekHarness) */
(function () {
  'use strict';
  var fab = document.getElementById('aiWidgetFab');
  var overlay = document.getElementById('aiWidgetOverlay');
  var backdrop = document.getElementById('aiWidgetBackdrop');
  var closeBtn = document.getElementById('aiWidgetClose');
  var frame = document.getElementById('aiWidgetFrame');
  if (!fab || !overlay || !backdrop) { return; }

  function openWidget() {
    backdrop.classList.add('open');
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
    if (frame && !frame.dataset.loaded) {
      frame.dataset.loaded = '1';
      frame.src = frame.getAttribute('data-src') || frame.src;
    }
  }
  function closeWidget() {
    backdrop.classList.remove('open');
    overlay.classList.remove('open');
    document.body.style.overflow = '';
  }
  fab.addEventListener('click', openWidget);
  backdrop.addEventListener('click', closeWidget);
  if (closeBtn) { closeBtn.addEventListener('click', closeWidget); }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeWidget(); }
  });
})();