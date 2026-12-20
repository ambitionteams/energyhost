// EnergyHost — small progressive enhancements (site works without JS).
(function () {
  // Billing toggle: updates "Billed …" lines and order links.
  document.querySelectorAll('[data-billing]').forEach(function (group) {
    var scope = group.closest('section') || document;
    group.addEventListener('click', function (ev) {
      var btn = ev.target.closest('button[data-cycle]'); if (!btn) return;
      var cycle = btn.getAttribute('data-cycle');
      group.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', String(b === btn)); });
      scope.querySelectorAll('.billed[data-monthly]').forEach(function (p) { p.textContent = p.getAttribute('data-' + cycle); });
      scope.querySelectorAll('a[data-order]').forEach(function (a) { a.href = a.href.replace(/cycle=(monthly|yearly)/, 'cycle=' + cycle); });
    });
  });

  // Tabs
  document.querySelectorAll('[role="tablist"]').forEach(function (list) {
    var tabs = list.querySelectorAll('[role="tab"]');
    function select(tab) {
      tabs.forEach(function (t) {
        var on = t === tab; t.setAttribute('aria-selected', String(on)); t.tabIndex = on ? 0 : -1;
        var panel = document.getElementById(t.getAttribute('aria-controls')); if (panel) panel.hidden = !on;
      });
    }
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { select(t); });
      t.addEventListener('keydown', function (ev) {
        if (ev.key === 'ArrowRight' || ev.key === 'ArrowLeft') {
          var n = tabs[(i + (ev.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length]; select(n); n.focus();
        }
      });
    });
  });

  // Auto-submit selects in the cart (years / billing cycle)
  document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });

  // Business account → show GSTIN field
  var acct = document.querySelectorAll('input[name="account_type"]');
  var biz = document.getElementById('biz-fields');
  if (acct.length && biz) {
    var sync = function () {
      var isBiz = document.querySelector('input[name="account_type"]:checked').value === 'business';
      biz.hidden = !isBiz; biz.querySelectorAll('input').forEach(function (i) { i.required = isBiz; });
    };
    acct.forEach(function (r) { r.addEventListener('change', sync); }); sync();
  }

  // Checkout: USDT / UPI QR are charged without GST → switch summary rows
  var pm = document.querySelectorAll('input[name="method"]');
  if (pm.length && document.querySelector('[data-tax]')) {
    var syncTax = function () {
      var m = document.querySelector('input[name="method"]:checked');
      var off = m && (m.value === 'usdt' || m.value === 'manual');
      document.querySelectorAll('[data-tax]').forEach(function (r) { r.hidden = (r.getAttribute('data-tax') === 'off') !== !!off; });
    };
    pm.forEach(function (r) { r.addEventListener('change', syncTax); }); syncTax();
  }

  // GSTIN: uppercase while typing
  var g = document.getElementById('gstin');
  if (g) g.addEventListener('input', function () { var p = g.selectionStart; g.value = g.value.toUpperCase().replace(/\s/g, ''); try { g.setSelectionRange(p, p); } catch (e) {} });
})();