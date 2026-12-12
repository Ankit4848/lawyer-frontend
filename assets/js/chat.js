/* Live chat widget. Everything a visitor or the office writes is inserted with textContent.
   Relative URLs only, so it works on any domain and on localhost. */
(function () {
  "use strict";
  var API = "chat/api.php";
  var KEY = "lc_token";
  var root = document.querySelector("[data-live-chat]");
  if (!root || !window.fetch) return;

  var state = null, token = "", lastId = 0, timer = null, open = false;
  try { token = localStorage.getItem(KEY) || ""; } catch (e) {}

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined && text !== null) n.textContent = String(text);
    return n;
  }
  function pagePath() { return location.pathname + location.search; }
  function send(data) {
    var body = new FormData();
    Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
    return fetch(API, { method: "POST", body: body, credentials: "same-origin" }).then(function (r) {
      return r.json().then(function (j) { j._status = r.status; return j; });
    });
  }

  // ---- layout
  var bubble = el("button", "lc__bubble");
  bubble.type = "button";
  bubble.setAttribute("aria-expanded", "false");
  bubble.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20.5 12.5c0 4-3.8 7.2-8.5 7.2-1.1 0-2.2-.2-3.2-.5L3.5 21l1.7-4.1c-1-1.2-1.7-2.7-1.7-4.4 0-4 3.8-7.2 8.5-7.2s8.5 3.2 8.5 7.2Z"/></svg>';
  var dot = el("span", "lc__dot");
  var label = el("span", "", "Chat");
  bubble.appendChild(dot);
  bubble.appendChild(label);

  var panel = el("section", "lc__panel");
  panel.hidden = true;
  panel.setAttribute("role", "dialog");
  panel.setAttribute("aria-label", "Chat with the office");
  var head = el("div", "lc__head");
  var titleWrap = el("p", "lc__title");
  var titleText = el("span", "", "Message the office");
  var status = el("span", "lc__status");
  titleWrap.appendChild(titleText);
  titleWrap.appendChild(status);
  var closeBtn = el("button", "lc__close", "×");
  closeBtn.type = "button";
  closeBtn.setAttribute("aria-label", "Close chat");
  head.appendChild(titleWrap);
  head.appendChild(closeBtn);
  var body = el("div", "lc__body");
  body.setAttribute("aria-live", "polite");
  var compose = el("form", "lc__compose");
  compose.hidden = true;
  var input = el("textarea");
  input.rows = 1;
  input.maxLength = 2000;
  input.setAttribute("aria-label", "Your message");
  input.placeholder = "Write a message…";
  var sendBtn = el("button", "lc__btn", "Send");
  sendBtn.type = "submit";
  compose.appendChild(input);
  compose.appendChild(sendBtn);
  panel.appendChild(head);
  panel.appendChild(body);
  panel.appendChild(compose);
  root.appendChild(panel);
  root.appendChild(bubble);

  function setOpen(v) {
    open = v;
    panel.hidden = !v;
    bubble.setAttribute("aria-expanded", v ? "true" : "false");
    var t = root.querySelector(".lc__teaser");
    if (t && v) t.remove();
    if (v) {
      render();
      setTimeout(function () { (compose.hidden ? body.querySelector("input,select,textarea") : input || bubble).focus(); }, 30);
      startPolling();
    }
  }
  bubble.addEventListener("click", function () { setOpen(!open); });
  closeBtn.addEventListener("click", function () { setOpen(false); bubble.focus(); });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape" && open) { setOpen(false); bubble.focus(); } });

  function addMessage(m) {
    if (m.id <= lastId) return;
    lastId = m.id;
    var who = m.author === "visitor" ? "visitor" : (m.author === "bot" ? "bot" : "staff");
    var div = el("div", "lc__msg lc__msg--" + who);
    if (who === "visitor") {
      div.textContent = m.text;
    } else {
      // office and automatic replies: web addresses become links (built as elements, never as HTML)
      String(m.text).split(/(https?:\/\/[^\s<>"]+)/).forEach(function (part, i) {
        if (i % 2 === 1) {
          var a = el("a", "", part.replace(/[.,)]+$/, ""));
          a.href = a.textContent;
          a.target = "_blank";
          a.rel = "noopener";
          div.appendChild(a);
          div.appendChild(document.createTextNode(part.slice(a.textContent.length)));
        } else {
          div.appendChild(document.createTextNode(part));
        }
      });
    }
    var meta = el("small", "", (who === "visitor" ? "You" : who === "bot" ? "Automatic reply" : "Office") + " · " + m.time);
    div.appendChild(meta);
    body.appendChild(div);
    body.scrollTop = body.scrollHeight;
  }

  // ---- before-chat questions + first message
  function renderStart() {
    body.textContent = "";
    compose.hidden = true;
    body.appendChild(el("div", "lc__msg lc__msg--bot", state.greeting));
    if (state.back) body.appendChild(el("p", "lc__note", state.back));
    var form = el("form", "lc__form");
    form.noValidate = true;
    state.fields.forEach(function (f) {
      var lab = el("label");
      lab.appendChild(el("span", "", f.label + (f.required ? " *" : "")));
      var inp;
      if (f.type === "select") {
        inp = el("select");
        var first = el("option", "", "Choose one");
        first.value = "";
        inp.appendChild(first);
        f.options.forEach(function (o) { var op = el("option", "", o); op.value = o; inp.appendChild(op); });
      } else if (f.type === "textarea") {
        inp = el("textarea");
      } else {
        inp = el("input");
        inp.type = f.type === "phone" ? "tel" : (f.type === "email" ? "email" : "text");
        if (f.type === "phone") inp.autocomplete = "tel";
        if (f.type === "email") inp.autocomplete = "email";
        if (f.name === "name") inp.autocomplete = "name";
      }
      inp.name = f.name;
      if (f.required) inp.required = true;
      lab.appendChild(inp);
      form.appendChild(lab);
    });
    var msgLab = el("label");
    msgLab.appendChild(el("span", "", "Your message *"));
    var msg = el("textarea");
    msg.name = "message";
    msg.required = true;
    msg.maxLength = 2000;
    msgLab.appendChild(msg);
    form.appendChild(msgLab);
    // honeypot + time the form was shown (spam checks)
    var hp = el("div", "lc__hp");
    hp.setAttribute("aria-hidden", "true");
    var hpIn = el("input");
    hpIn.name = "website";
    hpIn.tabIndex = -1;
    hpIn.autocomplete = "off";
    hp.appendChild(hpIn);
    form.appendChild(hp);
    form.appendChild(el("p", "lc__note", "Please do not share passwords, OTPs or bank details. This chat cannot give legal advice on your case."));
    var err = el("p", "lc__error");
    err.setAttribute("role", "alert");
    form.appendChild(err);
    var btn = el("button", "lc__btn", "Start chat");
    btn.type = "submit";
    form.appendChild(btn);
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      err.textContent = "";
      var data = { a: "start", path: pagePath(), form_ts: state.form.ts + "." + state.form.sig };
      Array.prototype.forEach.call(form.elements, function (x) { if (x.name) data[x.name] = x.value; });
      btn.disabled = true;
      send(data).then(function (j) {
        btn.disabled = false;
        if (j.error) { err.textContent = j.error; return; }
        token = j.token || "";
        try { if (token) localStorage.setItem(KEY, token); } catch (e2) {}
        body.textContent = "";
        lastId = 0;
        (j.messages || []).forEach(addMessage);
        compose.hidden = !token;
        input.focus();
      }).catch(function () { btn.disabled = false; err.textContent = "The message could not be sent. Please try again."; });
    });
    body.appendChild(form);
  }

  function render() {
    if (!state) return;
    if (token && state.conversation) {
      if (!body.querySelector(".lc__msg--visitor")) {
        body.textContent = "";
        lastId = 0;
        state.conversation.messages.forEach(addMessage);
      }
      compose.hidden = false;
    } else if (!body.querySelector("form")) {
      renderStart();
    }
  }

  compose.addEventListener("submit", function (e) {
    e.preventDefault();
    var text = input.value.trim();
    if (!text) return;
    sendBtn.disabled = true;
    send({ a: "send", token: token, message: text, since: lastId }).then(function (j) {
      sendBtn.disabled = false;
      if (j.reset) { reset(); return; }
      if (j.error) { body.appendChild(el("p", "lc__error", j.error)); return; }
      input.value = "";
      (j.messages || []).forEach(addMessage);
    }).catch(function () { sendBtn.disabled = false; });
  });
  input.addEventListener("keydown", function (e) {
    if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); compose.requestSubmit ? compose.requestSubmit() : sendBtn.click(); }
  });

  function reset() {
    token = "";
    try { localStorage.removeItem(KEY); } catch (e) {}
    state.conversation = null;
    body.textContent = "";
    renderStart();
  }

  // ---- polling (only while a chat exists and the tab is visible); 304 = nothing new
  function poll() {
    if (!token || document.hidden) return;
    fetch(API + "?a=poll&token=" + encodeURIComponent(token) + "&since=" + lastId, { credentials: "same-origin" })
      .then(function (r) {
        if (r.status === 304) return null;
        if (r.status === 404) { reset(); return null; }
        return r.ok ? r.json() : null;
      })
      .then(function (j) {
        if (!j) return;
        (j.messages || []).forEach(addMessage);
        if (!open && j.messages && j.messages.length) bubble.classList.add("has-new");
      })
      .catch(function () {});
  }
  function startPolling() {
    if (timer || !token) return;
    timer = setInterval(poll, open ? 5000 : 20000);
  }
  document.addEventListener("visibilitychange", function () { if (!document.hidden) poll(); });

  // ---- opening messages: the browser handles the delay and "at most once per session/day/visitor"
  function seen(t) {
    var k = "lc_trg_" + t.id;
    try {
      if (t.frequency === "session") return sessionStorage.getItem(k) === "1";
      if (t.frequency === "day") return localStorage.getItem(k) === new Date().toDateString();
      return localStorage.getItem(k) === "1";
    } catch (e) { return false; }
  }
  function markSeen(t) {
    var k = "lc_trg_" + t.id;
    try {
      if (t.frequency === "session") sessionStorage.setItem(k, "1");
      else if (t.frequency === "day") localStorage.setItem(k, new Date().toDateString());
      else localStorage.setItem(k, "1");
    } catch (e) {}
  }
  function scheduleTrigger() {
    var t = (state.triggers || []).filter(function (x) { return !seen(x); })[0];
    if (!t) return;
    setTimeout(function () {
      if (open || token || root.querySelector(".lc__teaser")) return;
      markSeen(t);
      var teaser = el("div", "lc__teaser", t.message);
      teaser.setAttribute("role", "status");
      var x = el("button", "lc__teaser-close", "×");
      x.type = "button";
      x.setAttribute("aria-label", "Dismiss");
      x.addEventListener("click", function (e) { e.stopPropagation(); teaser.remove(); });
      teaser.appendChild(x);
      teaser.addEventListener("click", function () { setOpen(true); });
      root.appendChild(teaser);
      send({ a: "fired", id: t.id });
    }, Math.max(0, t.delay) * 1000);
  }

  fetch(API + "?a=state&path=" + encodeURIComponent(pagePath()) + "&token=" + encodeURIComponent(token), { credentials: "same-origin" })
    .then(function (r) { return r.ok ? r.json() : null; })
    .then(function (j) {
      if (!j || !j.enabled) return;
      state = j;
      if (token && !j.conversation) { token = ""; try { localStorage.removeItem(KEY); } catch (e) {} }
      titleText.textContent = j.title;
      status.textContent = j.live ? "Someone is online" : ("Nobody online right now" + (j.back ? " · " + j.back : ""));
      root.classList.toggle("is-live", !!j.live);
      label.textContent = j.live ? "Chat with us" : "Leave a message";
      root.hidden = false;
      if (token) startPolling(); else scheduleTrigger();
    })
    .catch(function () {});
})();
