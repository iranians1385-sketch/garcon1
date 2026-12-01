/**
 * Garson feature tabs — swap about panel content per top tab click
 */
(function () {
  function initGarsonFeatureTabs() {
    var root = document.querySelector('.sec-2-home-2');
    if (!root) return;

    var tabs = Array.prototype.slice.call(root.querySelectorAll('[data-feature-tab]'));
    var panels = Array.prototype.slice.call(root.querySelectorAll('[data-feature-panel]'));
    if (!tabs.length || !panels.length) return;

    function activate(id) {
      tabs.forEach(function (tab) {
        var on = tab.getAttribute('data-feature-tab') === id;
        tab.classList.toggle('is-active', on);
        tab.setAttribute('aria-selected', on ? 'true' : 'false');
        tab.setAttribute('tabindex', on ? '0' : '-1');
      });

      panels.forEach(function (panel) {
        var on = panel.getAttribute('data-feature-panel') === id;
        panel.classList.toggle('is-active', on);
        if (on) {
          panel.removeAttribute('hidden');
        } else {
          panel.setAttribute('hidden', '');
        }
      });
    }

    tabs.forEach(function (tab, index) {
      tab.addEventListener('click', function () {
        activate(tab.getAttribute('data-feature-tab'));
      });

      tab.addEventListener('keydown', function (event) {
        var key = event.key;
        if (key !== 'ArrowLeft' && key !== 'ArrowRight' && key !== 'Home' && key !== 'End' && key !== 'Enter' && key !== ' ') {
          return;
        }
        event.preventDefault();

        if (key === 'Enter' || key === ' ') {
          activate(tab.getAttribute('data-feature-tab'));
          return;
        }

        var next = index;
        if (key === 'Home') next = 0;
        else if (key === 'End') next = tabs.length - 1;
        else if (key === 'ArrowRight') next = (index - 1 + tabs.length) % tabs.length; /* RTL: right = previous */
        else if (key === 'ArrowLeft') next = (index + 1) % tabs.length; /* RTL: left = next */

        tabs[next].focus();
        activate(tabs[next].getAttribute('data-feature-tab'));
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initGarsonFeatureTabs);
  } else {
    initGarsonFeatureTabs();
  }
})();
