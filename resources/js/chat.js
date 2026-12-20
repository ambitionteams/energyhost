/*
 * EnergyHost live chat widget (Urja), ported from the original design (assets/js/chat.js) onto the Laravel endpoints
 * in ChatController. Everything from users or the server is inserted with textContent, never as HTML.
 * Guests chat with their email (threads stay in their session); signed-in clients see and open real support tickets.
 */
export function initChat() {
  const root = document.getElementById('eh-chat');
  if (!root) return;
  const R = JSON.parse(root.dataset.routes || '{}');
  const DEPTS = JSON.parse(root.dataset.departments || '{}');
  const NAME = root.dataset.name || 'Urja';
  const BRAND = root.dataset.brand || '';
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const S = { topic: null, thread: null, last: 0, tab: 'chat', poll: null, email: '', signedIn: false };

  async function api(name, data = {}) {
    try {
      const res = await fetch(R[name], {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(data),
      });
      const json = await res.json().catch(() => ({}));
      if (res.status === 422) return { error: Object.values(json.errors || {})[0]?.[0] || json.message || 'Please check and try again.' };
      if (res.status === 419) return { error: 'This page has expired. Please reload it and try again.' };
      if (res.status === 429) return { error: 'Too many messages. Please wait a minute.' };
      if (!res.ok) return { error: 'Chat is not available right now. Please try again in a minute.' };
      return json;
    } catch (e) {
      return { error: 'Network problem. Please try again.' };
    }
  }
  function h(tag, cls, text) { const e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

  // ---------- shell (same markup as the original widget) ----------
  const tk = h('button', 'ehc-launch ehc-tk'); tk.type = 'button'; tk.setAttribute('aria-label', 'Open tickets');
  tk.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16v4a2 2 0 0 0 0 4v4H4v-4a2 2 0 0 0 0-4z"/><path d="M13 7v12"/></svg><span>Tickets</span>';
  const ch = h('button', 'ehc-launch ehc-ch'); ch.type = 'button'; ch.setAttribute('aria-label', 'Open live chat');
  ch.innerHTML = '<span class="ehc-dot"></span><span>Live chat</span>';
  const win = h('div', 'ehc-win'); win.setAttribute('role', 'dialog'); win.setAttribute('aria-label', BRAND + ' live chat');
  win.innerHTML = '<div class="ehc-top"><div class="ehc-row"><div class="ehc-av"></div><div><b class="ehc-title"></b></div><button class="ehc-x" type="button" aria-label="Close">×</button></div>'
    + '<div class="ehc-tabs"><button type="button" data-t="chat">Chat</button><button type="button" data-t="tickets">Tickets</button></div></div>'
    + '<div class="ehc-body" aria-live="polite"></div><form class="ehc-foot"><input autocomplete="off" maxlength="2000" placeholder="Type your message…" aria-label="Message"><button type="submit">Send</button></form>';
  win.querySelector('.ehc-av').textContent = NAME.charAt(0);
  win.querySelector('.ehc-title').textContent = NAME + ' · ' + BRAND;
  document.body.append(tk, ch, win);
  const body = win.querySelector('.ehc-body');
  const foot = win.querySelector('.ehc-foot');
  const inp = foot.querySelector('input');
  win.querySelector('.ehc-x').onclick = close;
  win.querySelectorAll('.ehc-tabs button').forEach((b) => { b.onclick = () => setTab(b.dataset.t); });
  ch.onclick = () => open('chat');
  tk.onclick = () => open('tickets');
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && win.classList.contains('ehc-open')) close(); });

  // Hide the floating buttons while the footer (which has its own chat link) is on screen.
  if ('IntersectionObserver' in window) {
    const seen = new Set();
    const io = new IntersectionObserver((entries) => {
      entries.forEach((x) => (x.isIntersecting ? seen.add(x.target) : seen.delete(x.target)));
      const away = seen.size > 0 && !win.classList.contains('ehc-open');
      ch.classList.toggle('ehc-away', away); tk.classList.toggle('ehc-away', away);
    });
    document.querySelectorAll('.footer-main,.footer-pay,.footer-bottom').forEach((el) => io.observe(el));
  }
  // Checkout pages keep the bottom-left corner clear for the payment form; chat stays on the right.
  if (document.querySelector('[data-checkout]')) tk.hidden = true;
  // While the visitor types in a page form (checkout, address, domain fields) the floating buttons step aside.
  const formField = (el) => el?.matches?.('main input, main select, main textarea') && !el.closest('.ehc-win');
  document.addEventListener('focusin', (e) => { if (formField(e.target)) { ch.classList.add('ehc-away'); tk.classList.add('ehc-away'); } });
  document.addEventListener('focusout', (e) => { if (formField(e.target)) { ch.classList.remove('ehc-away'); tk.classList.remove('ehc-away'); } });
  // Links with data-open-chat / data-open-tickets open the widget (their href is the no-JS fallback).
  document.addEventListener('click', (e) => {
    const a = e.target.closest?.('[data-open-chat],[data-open-tickets]');
    if (!a) return;
    e.preventDefault(); open(a.hasAttribute('data-open-tickets') ? 'tickets' : 'chat');
  });

  function open(t) { win.classList.add('ehc-open'); win.classList.toggle('ehc-left', t === 'tickets'); setTab(t); }
  function close() { win.classList.remove('ehc-open'); stopPoll(); ch.focus(); }
  async function setTab(t) {
    S.tab = t;
    win.querySelectorAll('.ehc-tabs button').forEach((b) => b.classList.toggle('on', b.dataset.t === t));
    stopPoll(); body.textContent = ''; S.last = 0; hideInput();
    const r = await api('state');
    if (r.error) return note(r.error, true);
    S.signedIn = !!r.signed_in; S.email = S.email || r.email || '';
    if (t === 'tickets') return showTickets();
    if (S.topic && (S.signedIn || S.email)) return openThread();
    startFlow();
  }
  function scroll() { body.scrollTop = body.scrollHeight; }
  function bubble(sender, text, id) {
    const cls = sender === 'customer' ? 'me' : sender === 'staff' ? 'staff' : sender === 'system' ? 'sys' : 'bot';
    const m = h('div', 'ehc-msg ehc-' + cls, text);
    body.appendChild(m);
    if (sender === 'ai' && id && text.indexOf("I'm " + NAME) !== 0) {
      const r = h('div', 'ehc-rate'); r.appendChild(h('span', '', 'Helpful?'));
      [['up', '👍', 'Helpful'], ['down', '👎', 'Not helpful']].forEach(([k, icon, label]) => {
        const b = h('button', '', icon); b.type = 'button'; b.setAttribute('aria-label', label);
        b.onclick = () => { api('rate', { message: id, rating: k }); r.textContent = k === 'up' ? 'Thanks!' : 'Thanks, we will improve this answer.'; };
        r.appendChild(b);
      });
      body.appendChild(r);
    }
    scroll();
  }
  function note(text, warn) { body.appendChild(h('div', 'ehc-msg ehc-sys' + (warn ? ' ehc-warn' : ''), text)); scroll(); }
  function botSay(text) { bubble('bot', text); }
  function chips(list) {
    const c = h('div', 'ehc-chips');
    list.forEach(([label, fn]) => { const b = h('button', '', label); b.type = 'button'; b.onclick = () => { c.remove(); fn(); }; c.appendChild(b); });
    body.appendChild(c); scroll(); return c;
  }
  function typing(on) {
    let t = body.querySelector('.ehc-typing');
    if (on && !t) { t = h('div', 'ehc-typing'); t.innerHTML = '<i></i><i></i><i></i>'; body.appendChild(t); scroll(); }
    if (!on && t) t.remove();
  }

  // ---------- chat ----------
  function startFlow() {
    botSay('Namaste! 👋 How can we help you today?');
    chips([['Sales team', () => pick('sales')], ['Support team', () => pick('support')]]);
  }
  function pick(topic) {
    S.topic = topic; bubble('customer', topic === 'sales' ? 'Sales team' : 'Support team');
    if (S.signedIn) return openThread();
    askEmail();
  }
  function askEmail() {
    botSay('Please share your email address, so our team can reply if I cannot help.');
    showInput('you@example.com', S.email, (v) => { bubble('customer', v); S.email = v; openThread(); });
  }
  async function openThread() {
    hideInput();
    const r = await api('start', { topic: S.topic || 'support', email: S.signedIn ? null : S.email });
    if (r.error) { botSay(r.error); return S.signedIn ? null : askEmail(); }
    S.thread = r.thread; S.last = 0; render(r.messages);
    if (!r.messages.length) botSay('How can we help you?');
    showInput('Type your message…', '', sendText); startPoll();
  }
  function render(list) { (list || []).forEach((m) => { if (+m.id > S.last) { S.last = +m.id; bubble(m.sender, m.body, m.id); } }); }
  async function sendText(v) {
    bubble('customer', v); typing(true);
    const r = await api('send', { thread: S.thread, text: v, since: S.last });
    typing(false);
    if (r.error) return botSay(r.error);
    (r.messages || []).forEach((m) => { if (+m.id > S.last) { S.last = +m.id; if (m.sender !== 'customer') bubble(m.sender, m.body, m.id); } });
    if (r.ticket_url) { const a = h('a', 'ehc-btn', 'Open your ticket →'); a.href = r.ticket_url; body.appendChild(a); scroll(); }
  }
  function startPoll() {
    stopPoll();
    S.poll = setInterval(async () => {
      if (!S.thread || document.hidden) return;
      const r = await api('poll', { thread: S.thread, since: S.last });
      render(r.messages);
    }, 8000);
  }
  function stopPoll() { if (S.poll) clearInterval(S.poll); S.poll = null; }

  // ---------- tickets ----------
  async function showTickets() {
    body.textContent = ''; hideInput();
    const f = h('form', 'ehc-card ehc-new');
    f.appendChild(h('div', 'ehc-lbl', 'New ticket'));
    const sel = document.createElement('select'); sel.setAttribute('aria-label', 'Department');
    Object.entries(DEPTS).forEach(([k, v]) => { const o = h('option', '', v); o.value = k; sel.appendChild(o); });
    if ('support' in DEPTS) sel.value = 'support';
    let email = null;
    if (!S.signedIn) { email = document.createElement('input'); email.type = 'email'; email.placeholder = 'Your email'; email.value = S.email; email.setAttribute('aria-label', 'Your email'); }
    const ta = document.createElement('textarea'); ta.rows = 3; ta.placeholder = 'Describe the problem…'; ta.maxLength = 2000; ta.setAttribute('aria-label', 'Describe the problem');
    const b = h('button', 'ehc-btn', 'Submit ticket'); b.type = 'submit';
    f.append(sel); if (email) f.append(email); f.append(ta, b); body.appendChild(f);
    f.onsubmit = async (e) => {
      e.preventDefault();
      if (ta.value.trim().length < 5) return ta.focus();
      b.disabled = true; b.textContent = 'Submitting…';
      const r = await api('ticket', { department: sel.value, text: ta.value.trim(), email: email ? email.value.trim() : null });
      b.disabled = false; b.textContent = 'Submit ticket';
      if (r.error) return note(r.error, true);
      if (email) S.email = email.value.trim();
      f.reset(); note('Thanks. We have your ' + r.reference + '. Our team will reply by email.');
      if (r.url) { const a = h('a', 'ehc-btn', 'Open your ticket →'); a.href = r.url; body.appendChild(a); scroll(); }
    };
    const r = await api('tickets');
    if (!r.signed_in) {
      const p = h('p', 'ehc-muted', 'Log in to see your tickets and replies. ');
      const a = h('a', 'ehc-link', 'Log in'); a.href = r.login || '#'; p.appendChild(a); body.appendChild(p); return;
    }
    if (!r.tickets || !r.tickets.length) { body.appendChild(h('p', 'ehc-muted', 'No tickets yet.')); return; }
    r.tickets.forEach((t) => {
      const c = h('a', 'ehc-tkrow'); c.href = t.url;
      c.appendChild(h('b', '', '#' + t.number + ' · ' + (t.subject || 'Ticket')));
      c.appendChild(h('span', 'ehc-pill ' + (/closed|answered/i.test(t.status) ? 'ok' : 'no'), t.status));
      if (t.updated) c.appendChild(h('small', '', 'Updated ' + t.updated));
      body.appendChild(c);
    });
    const all = h('a', 'ehc-link', 'All tickets →'); all.href = r.all; body.appendChild(all);
  }

  // ---------- input ----------
  let onSubmit = null;
  function showInput(ph, val, cb) { foot.style.display = 'flex'; inp.placeholder = ph; inp.value = val || ''; onSubmit = cb; setTimeout(() => inp.focus(), 30); }
  function hideInput() { foot.style.display = 'none'; onSubmit = null; }
  foot.onsubmit = (e) => { e.preventDefault(); const v = inp.value.trim(); if (!v || !onSubmit) return; inp.value = ''; const cb = onSubmit; cb(v); };
}
