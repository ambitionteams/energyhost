/* EnergyHost live chat widget (Urja). Talks to chat-api.php. All text is inserted with textContent (no HTML from users). */
(function () {
  var CSRF = (document.currentScript && document.currentScript.getAttribute('data-csrf')) || '';
  var S = { step: 'start', topic: null, thread: null, last: 0, tab: 'chat', poll: null, email: '', view: null };

  function api(a, data) {
    var fd = new FormData(); fd.append('a', a); fd.append('csrf', CSRF);
    Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
    return fetch('chat-api.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
      .catch(function () { return { error: 'Network problem. Please try again.' }; });
  }
  function h(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

  // ---------- shell ----------
  var tk = h('button', 'ehc-launch ehc-tk'); tk.type = 'button'; tk.setAttribute('aria-label', 'Open tickets');
  tk.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16v4a2 2 0 0 0 0 4v4H4v-4a2 2 0 0 0 0-4z"/><path d="M13 7v12"/></svg><span>Tickets</span>';
  var ch = h('button', 'ehc-launch ehc-ch'); ch.type = 'button'; ch.setAttribute('aria-label', 'Open live chat');
  ch.innerHTML = '<span class="ehc-dot"></span><span>Live chat</span>';
  var win = h('div', 'ehc-win'); win.setAttribute('role', 'dialog'); win.setAttribute('aria-label', 'EnergyHost live chat');
  win.innerHTML = '<div class="ehc-top"><div class="ehc-row"><div class="ehc-av">U</div><div><b>Urja · EnergyHost</b></div><button class="ehc-x" type="button" aria-label="Close">×</button></div>'
    + '<div class="ehc-tabs"><button type="button" data-t="chat">Chat</button><button type="button" data-t="tickets">Tickets</button></div></div>'
    + '<div class="ehc-body" aria-live="polite"></div><form class="ehc-foot"><input autocomplete="off" maxlength="2000" placeholder="Type your message…"><button type="submit">Send</button></form>';
  document.body.appendChild(tk); document.body.appendChild(ch); document.body.appendChild(win);
  var body = win.querySelector('.ehc-body'), foot = win.querySelector('.ehc-foot'), inp = foot.querySelector('input');
  win.querySelector('.ehc-x').onclick = close;
  win.querySelectorAll('.ehc-tabs button').forEach(function (b) { b.onclick = function () { setTab(b.getAttribute('data-t')); }; });
  ch.onclick = function () { open('chat'); }; tk.onclick = function () { open('tickets'); };
  // hide the floating buttons while the footer is on screen (the footer has its own chat / ticket links)
  if ('IntersectionObserver' in window) {
    var seen = new Set(), io = new IntersectionObserver(function (es) {
      es.forEach(function (x) { if (x.isIntersecting) seen.add(x.target); else seen.delete(x.target); });
      var away = seen.size > 0 && !win.classList.contains('ehc-open'); ch.classList.toggle('ehc-away', away); tk.classList.toggle('ehc-away', away);
    });
    document.querySelectorAll('.footer-main,.footer-pay,.footer-bottom').forEach(function (el) { io.observe(el); });
  }
  // any link on the page with data-open-chat / data-open-tickets opens the widget (falls back to its href without JS)
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('[data-open-chat],[data-open-tickets]'); if (!a) return;
    e.preventDefault(); open(a.hasAttribute('data-open-tickets') ? 'tickets' : 'chat');
  });

  function open(t) { win.classList.add('ehc-open'); win.classList.toggle('ehc-left', t === 'tickets'); setTab(t); }
  function close() { win.classList.remove('ehc-open'); stopPoll(); }
  function setTab(t) {
    S.tab = t; win.querySelectorAll('.ehc-tabs button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-t') === t); });
    stopPoll(); body.innerHTML = ''; S.last = 0; foot.style.display = 'none';
    api('state').then(function (r) {
      if (r.prefill && !S.email) S.email = r.prefill;
      if (!r.logged) return startFlow();
      S.email = r.email;
      if (t === 'tickets') return showTickets();
      if (S.topic) return openThread(); startTopic();
    });
  }
  function scroll() { body.scrollTop = body.scrollHeight; }
  function bubble(sender, text, mid) {
    var cls = sender === 'customer' ? 'me' : (sender === 'staff' ? 'staff' : (sender === 'system' ? 'sys' : 'bot'));
    var m = h('div', 'ehc-msg ehc-' + cls, text); body.appendChild(m);
    if (sender === 'staff') body.insertBefore(h('small', 'ehc-who', 'Senior team'), m);
    if (sender === 'ai' && mid && text.indexOf("I'm Urja") !== 0) {
      var r = h('div', 'ehc-rate'); r.appendChild(h('span', '', 'Helpful?'));
      ['up', 'down'].forEach(function (k) { var b = h('button', '', k === 'up' ? '👍' : '👎'); b.type = 'button'; b.onclick = function () { api('rate', { mid: mid, r: k }); r.textContent = k === 'up' ? 'Thanks!' : 'Thanks — we will improve this answer.'; }; r.appendChild(b); });
      body.appendChild(r);
    }
    scroll();
  }
  function note(text, warn) { body.appendChild(h('div', 'ehc-msg ehc-sys' + (warn ? ' ehc-warn' : ''), text)); scroll(); }
  function botSay(text) { bubble('bot', text); }
  function chips(list) { var c = h('div', 'ehc-chips'); list.forEach(function (x) { var b = h('button', '', x[0]); b.type = 'button'; b.onclick = function () { c.remove(); x[1](); }; c.appendChild(b); }); body.appendChild(c); scroll(); return c; }
  function typing(on) { var t = body.querySelector('.ehc-typing'); if (on && !t) { t = h('div', 'ehc-typing'); t.innerHTML = '<i></i><i></i><i></i>'; body.appendChild(t); scroll(); } if (!on && t) t.remove(); }

  // 6-box code / PIN input
  function codeBox(label, cb, extra) {
    var box = h('div', 'ehc-card'); box.appendChild(h('div', 'ehc-lbl', label));
    var row = h('div', 'ehc-pin'), ins = [];
    for (var i = 0; i < 6; i++) { var x = document.createElement('input'); x.inputMode = 'numeric'; x.maxLength = 1; x.autocomplete = 'one-time-code'; x.setAttribute('aria-label', label + ' digit ' + (i + 1)); row.appendChild(x); ins.push(x); }
    ins.forEach(function (x, k) {
      x.addEventListener('input', function () {
        var v = x.value.replace(/\D/g, ''); if (v.length > 1) { v.split('').slice(0, 6 - k).forEach(function (d, j) { ins[k + j].value = d; }); } else x.value = v;
        var nxt = ins.find(function (y) { return !y.value; }); if (nxt) nxt.focus();
        var all = ins.map(function (y) { return y.value; }).join(''); if (all.length === 6) { box.remove(); cb(all); }
      });
      x.addEventListener('keydown', function (e) { if (e.key === 'Backspace' && !x.value && k) ins[k - 1].focus(); });
    });
    box.appendChild(row); if (extra) box.appendChild(extra); body.appendChild(box); scroll(); setTimeout(function () { ins[0].focus(); }, 30);
  }

  // ---------- identity flow ----------
  function startFlow() {
    botSay('Namaste! 👋 How can we help you today?');
    chips([['Sales Team', function () { S.topic = 'sales'; askEmail(); }], ['Support Team', function () { S.topic = 'support'; askEmail(); }]]);
  }
  function askEmail() {
    botSay('Please share your email address.');
    showInput('you@example.com', S.email, function (v) {
      bubble('customer', v);
      api('email', { email: v }).then(function (r) {
        if (r.error) { botSay(r.error); return askEmail(); }
        S.email = v; hideInput();
        if (r.next === 'pin') askPin(); else if (r.next === 'locked') locked(); else setPin();
      });
    });
  }
  function setPin() {
    botSay('Set a 6-digit Chat PIN. Next time, your email + this PIN opens all your chats and tickets.');
    codeBox('Create Chat PIN', function (p1) {
      codeBox('Confirm Chat PIN', function (p2) {
        api('setpin', { pin: p1, pin2: p2 }).then(function (r) { if (r.error) { botSay(r.error); return setPin(); } note('Your Chat PIN is set 🔒'); afterLogin(); });
      });
    });
  }
  function askPin() {
    var f = h('button', 'ehc-link', 'Forgot PIN?'); f.type = 'button'; f.onclick = function () { f.closest('.ehc-card').remove(); emailCode('reset'); };
    codeBox('Enter your Chat PIN', function (p) {
      api('pin', { pin: p }).then(function (r) { if (r.ok) return afterLogin(); botSay(r.error); if (r.locked) locked(); else askPin(); });
    }, f);
  }
  function locked() { note('Chat is locked for 15 minutes after 3 wrong PINs.', true); chips([['Unlock with email code', function () { emailCode('reset'); }]]); }
  function emailCode(why) {
    api('send_code', { why: why }).then(function (r) {
      if (r.error) { botSay(r.error); return; }
      botSay('I have sent a 6-digit code to ' + r.masked + '. Our emails never contain links.');
      codeBox('Email code', function (c) {
        api('check_code', { why: why, code: c }).then(function (x) {
          if (x.error) { botSay(x.error); return emailCode(why); }
          if (why === 'verify') { note('Verified ✅'); if (x.resend) sendText(x.resend, true); return; }
          setPin();
        });
      });
    });
  }
  function afterLogin() { if (S.tab === 'tickets') showTickets(); else openThread(); }

  // ---------- chat ----------
  function startTopic() { chips([['Sales Team', function () { S.topic = 'sales'; openThread(); }], ['Support Team', function () { S.topic = 'support'; openThread(); }]]); }
  function openThread(tid) {
    api('open', { topic: S.topic || 'support' }).then(function (r) {
      if (r.relogin) { body.innerHTML = ''; return startFlow(); }
      S.thread = r.thread; S.last = 0; render(r.messages);
      if (!r.messages.length) botSay('How can we help you?');
      showInput('Type your message…', '', function (v) { sendText(v); }); startPoll();
    });
  }
  function render(list) { (list || []).forEach(function (m) { if (+m.id > S.last) { S.last = +m.id; bubble(m.sender, m.body, m.id); } }); }
  function sendText(v, silent) {
    if (!silent) bubble('customer', v);
    typing(true);
    api('send', { thread: S.thread, text: v, since: S.last }).then(function (r) {
      typing(false);
      if (r.error) { botSay(r.error); if (r.relogin) { body.innerHTML = ''; startFlow(); } return; }
      (r.messages || []).forEach(function (m) { if (+m.id > S.last) { S.last = +m.id; if (m.sender !== 'customer') bubble(m.sender, m.body, m.id); } });
      if (r.need_otp) emailCode('verify');
      if (r.no_account) { var a = h('a', 'ehc-btn', 'Create account →'); a.href = 'signup.php'; body.appendChild(a); scroll(); }
      if (r.ticket) note('🎫 Ticket #' + r.ticket + ' created · see the Tickets tab');
    });
  }
  function startPoll() { stopPoll(); S.poll = setInterval(function () { if (!S.thread || document.hidden) return; api('poll', { thread: S.thread, since: S.last }).then(function (r) { render(r.messages); }); }, 6000); }
  function stopPoll() { if (S.poll) clearInterval(S.poll); S.poll = null; }

  // ---------- tickets ----------
  function showTickets() {
    body.innerHTML = ''; hideInput();
    var f = h('form', 'ehc-card ehc-new'); f.appendChild(h('div', 'ehc-lbl', 'New ticket'));
    var sel = document.createElement('select'); ['Billing & payments', 'Hosting / cPanel', 'Domain', 'VPS / AI agent', 'Other'].forEach(function (o) { sel.appendChild(h('option', '', o)); });
    var ta = document.createElement('textarea'); ta.rows = 3; ta.placeholder = 'Describe the problem…'; ta.maxLength = 2000;
    var b = h('button', 'ehc-btn', 'Submit ticket'); b.type = 'submit';
    f.appendChild(sel); f.appendChild(ta); f.appendChild(b); body.appendChild(f);
    f.onsubmit = function (e) { e.preventDefault(); if (ta.value.trim().length < 5) return ta.focus(); b.disabled = true; b.textContent = 'Submitting…';
      api('new_ticket', { cat: sel.value, text: ta.value.trim() }).then(function (r) { if (r.error) { b.disabled = false; b.textContent = 'Submit ticket'; return note(r.error, true); } openTicket(r.thread, r.messages); }); };
    api('tickets').then(function (r) {
      if (!r.tickets || !r.tickets.length) { body.appendChild(h('p', 'ehc-muted', 'No tickets yet.')); return; }
      r.tickets.forEach(function (t) {
        var c = h('button', 'ehc-tkrow'); c.type = 'button';
        c.appendChild(h('b', '', '#' + t.id + ' · ' + (t.subject || 'Ticket')));
        c.appendChild(h('span', 'ehc-pill ' + (t.status === 'resolved' ? 'ok' : 'no'), t.status === 'escalated' ? 'With senior team' : t.status));
        c.appendChild(h('small', '', 'Updated ' + t.updated_at));
        c.onclick = function () { openTicket(t.id); }; body.appendChild(c);
      });
    });
  }
  function openTicket(id, msgs) {
    body.innerHTML = ''; S.thread = id; S.last = 0;
    var back = h('button', 'ehc-link', '← All tickets'); back.type = 'button'; back.onclick = function () { stopPoll(); showTickets(); }; body.appendChild(back);
    body.appendChild(h('div', 'ehc-lbl', 'Ticket #' + id));
    if (msgs) render(msgs); else api('poll', { thread: id, since: 0 }).then(function (r) { render(r.messages); });
    showInput('Reply on this ticket…', '', function (v) { sendText(v); }); startPoll();
  }

  // ---------- input ----------
  var onSubmit = null;
  function showInput(ph, val, cb) { foot.style.display = 'flex'; inp.placeholder = ph; inp.value = val || ''; onSubmit = cb; setTimeout(function () { inp.focus(); }, 30); }
  function hideInput() { foot.style.display = 'none'; onSubmit = null; }
  foot.onsubmit = function (e) { e.preventDefault(); var v = inp.value.trim(); if (!v || !onSubmit) return; inp.value = ''; onSubmit(v); };
})();