/* ==========================================================================
   Admin: bulk ticks, chart tooltips, live map, live table and polling.
   Visitor-supplied text (paths, titles, places) is always inserted with
   textContent, never as HTML. Feeds use relative URLs, so any domain works.
   ========================================================================== */
(function () {
  "use strict";

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined && text !== null) n.textContent = String(text);
    return n;
  }

  // Polls url every `ms` while the tab is visible; fn(json)
  function poll(url, ms, fn) {
    var timer = null;
    function run() {
      fetch(url, { credentials: "same-origin", headers: { Accept: "application/json" } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { if (j) fn(j); })
        .catch(function () {});
    }
    function start() { if (!timer) timer = setInterval(run, ms); }
    function stop() { clearInterval(timer); timer = null; }
    document.addEventListener("visibilitychange", function () {
      if (document.hidden) { stop(); } else { run(); start(); }
    });
    if (!document.hidden) start();
  }

  // ---------------------------------------------------------------- bulk ticks
  document.querySelectorAll("[data-bulk-bar]").forEach(function (bar) {
    var formId = bar.getAttribute("data-bulk-bar");
    var boxes = function () {
      return Array.prototype.filter.call(document.querySelectorAll('input[type="checkbox"][form="' + formId + '"]'), function (b) {
        return !b.hasAttribute("data-check-all");
      });
    };
    var all = document.querySelector('[data-check-all][form="' + formId + '"]');
    var countEl = bar.querySelector("[data-bulk-count]");
    var needs = bar.querySelectorAll("[data-bulk-needs]");
    function update() {
      var list = boxes();
      var n = list.filter(function (b) { return b.checked; }).length;
      if (countEl) countEl.textContent = n + " ticked";
      needs.forEach(function (b) { b.disabled = n === 0; });
      if (all) {
        all.checked = n > 0 && n === list.length;
        all.indeterminate = n > 0 && n < list.length;
      }
    }
    if (all) {
      all.addEventListener("change", function () {
        boxes().forEach(function (b) { b.checked = all.checked; });
        update();
      });
    }
    document.addEventListener("change", function (e) {
      if (e.target.getAttribute && e.target.getAttribute("form") === formId) update();
    });
    update();
  });

  // ---------------------------------------------------------------- column chart tooltips
  document.querySelectorAll(".cols").forEach(function (fig) {
    var tip = el("div", "cols__tip");
    tip.setAttribute("role", "status");
    tip.hidden = true;
    fig.appendChild(tip);
    function show(col) {
      tip.textContent = col.getAttribute("data-tip");
      tip.hidden = false;
      var f = fig.getBoundingClientRect();
      var c = col.getBoundingClientRect();
      var x = c.left - f.left + c.width / 2 - tip.offsetWidth / 2;
      x = Math.max(0, Math.min(x, f.width - tip.offsetWidth));
      tip.style.left = x + "px";
      col.classList.add("is-hover");
    }
    function hide(col) {
      tip.hidden = true;
      col.classList.remove("is-hover");
    }
    fig.querySelectorAll(".cols__col").forEach(function (col) {
      col.addEventListener("mouseenter", function () { show(col); });
      col.addEventListener("focus", function () { show(col); });
      col.addEventListener("mouseleave", function () { hide(col); });
      col.addEventListener("blur", function () { hide(col); });
    });
  });

  // ---------------------------------------------------------------- live map
  function placeLabel(p) {
    return [p.city, p.region, p.country].filter(function (s) { return s; }).join(", ") || "Unknown place";
  }

  function buildCard(p) {
    var card = el("div", "map-card");
    card.setAttribute("role", "tooltip");
    card.appendChild(el("strong", "map-card__place", placeLabel(p)));
    card.appendChild(el("span", "map-card__sum",
      p.count + (p.count === 1 ? " person" : " people") + " here now · " + p.pages + (p.pages === 1 ? " page" : " pages")));
    var list = el("ul", "map-card__people");
    p.people.slice(0, 4).forEach(function (person) {
      var li = el("li");
      li.appendChild(el("span", "map-card__ip", person.ip));
      li.appendChild(el("span", "map-card__path", person.in_app ? "In the app" : "Reading " + person.path));
      list.appendChild(li);
    });
    card.appendChild(list);
    if (p.people.length > 4) card.appendChild(el("span", "map-card__more", "and " + (p.people.length - 4) + " more"));
    return card;
  }

  // Keeps the card inside the map box: flip left past the middle, drop below near the top, then clamp
  function placeCard(pin, card, box) {
    card.classList.toggle("is-left", parseFloat(pin.style.left) > 50);
    card.classList.toggle("is-below", parseFloat(pin.style.top) < 40);
    card.style.setProperty("--shift", "0px");
    var b = box.getBoundingClientRect();
    var c = card.getBoundingClientRect();
    // not enough room above on screen: drop below; no room below either: keep the side with more room
    if (!card.classList.contains("is-below") && c.top < 0) {
      card.classList.add("is-below");
      c = card.getBoundingClientRect();
      if (c.bottom > window.innerHeight && -c.top < c.bottom - window.innerHeight) card.classList.remove("is-below");
      c = card.getBoundingClientRect();
    }
    var shift = 0;
    if (c.right > b.right) shift = b.right - c.right - 4;
    if (c.left + shift < b.left) shift = b.left - c.left + 4;
    card.style.setProperty("--shift", shift + "px");
  }

  function initMap(map) {
    var box = map.querySelector(".live-map__box");
    var layer = map.querySelector(".live-map__pins");
    var empty = map.querySelector(".live-map__empty");
    var hovered = false;
    var pending = null;

    function render(pins) {
      if (hovered) { pending = pins; return; }   // never rebuild under the pointer
      pending = null;
      layer.textContent = "";
      pins.forEach(function (p) {
        var pin = el("button", "map-pin" + (p.in_app ? " map-pin--app" : "") + (p.count > 1 ? " map-pin--many" : ""));
        pin.type = "button";
        pin.style.left = p.x + "%";
        pin.style.top = p.y + "%";
        pin.setAttribute("role", "listitem");
        pin.setAttribute("aria-label", placeLabel(p) + ": " + p.count + (p.count === 1 ? " person" : " people"));
        if (p.count > 1) pin.appendChild(el("span", "map-pin__n", p.count));
        var card = buildCard(p);
        pin.appendChild(card);
        function open() {
          hovered = true;
          layer.querySelectorAll(".map-pin.is-open").forEach(function (o) { if (o !== pin) o.classList.remove("is-open"); });
          pin.classList.add("is-open");
          placeCard(pin, card, box);
        }
        function close() {
          pin.classList.remove("is-open");
          hovered = false;
          if (pending) render(pending);
        }
        pin.addEventListener("mouseenter", open);
        pin.addEventListener("focus", open);
        pin.addEventListener("mouseleave", close);
        pin.addEventListener("blur", close);
        pin.addEventListener("click", function () { if (pin.classList.contains("is-open")) close(); else open(); });
        layer.appendChild(pin);
      });
      if (empty) empty.hidden = pins.length > 0;
    }
    map.renderPins = render;
    var data = map.querySelector("[data-live-map-data]");
    render(data ? JSON.parse(data.textContent || "[]") : []);
  }

  // ---------------------------------------------------------------- live table
  function renderLiveTable(table, rows) {
    var body = table.tBodies[0];
    body.textContent = "";
    rows.forEach(function (r) {
      var tr = document.createElement("tr");
      function cell(label, main, sub, cls) {
        var td = el("td", cls || "");
        td.setAttribute("data-label", label);
        if (main instanceof Node) td.appendChild(main); else td.appendChild(el("span", "", main));
        if (sub) td.appendChild(el("small", "muted", sub));
        tr.appendChild(td);
        return td;
      }
      var a = el("a", "mono", r.ip);
      a.href = "visitor.php?id=" + encodeURIComponent(r.vid);
      var ipCell = cell("Address", a, r.isp);
      if (r.vpn) {
        var badge = el("span", "badge badge--warn", "VPN");
        badge.title = "Hosting, proxy or VPN network";
        ipCell.insertBefore(badge, ipCell.children[1] || null);
      }
      cell("Device", r.device, r.browser + " · " + r.os);
      cell("Place", r.place);
      var title = (r.title || "").replace(/\s*\|.*$/, "");
      cell("Current page", r.in_app ? "In the app" : (title || r.path), title ? r.path : "");
      cell("Came from", r.from);
      cell("Landing page", r.landing, "", "mono");
      cell("Pages", r.pages);
      cell("On this page", r.on_page);
      cell("On site", r.on_site);
      body.appendChild(tr);
    });
    var empty = table.parentNode.querySelector("[data-live-empty]");
    if (empty) empty.hidden = rows.length > 0;
    table.hidden = rows.length === 0;
  }

  var maps = document.querySelectorAll("[data-live-map]");
  maps.forEach(initMap);
  var tables = document.querySelectorAll("[data-live-table]");
  tables.forEach(function (t) {
    var d = t.parentNode.querySelector("[data-live-rows]");
    renderLiveTable(t, d ? JSON.parse(d.textContent || "[]") : []);
  });

  function setCounts(n) {
    document.querySelectorAll("[data-live-count], [data-online-count]").forEach(function (c) { c.textContent = n; });
  }

  var feedEl = document.querySelector("[data-live-map][data-feed]");
  if (feedEl) {
    poll(feedEl.getAttribute("data-feed"), 15000, function (j) {
      maps.forEach(function (m) { if (m.renderPins) m.renderPins(j.pins || []); });
      tables.forEach(function (t) { renderLiveTable(t, j.rows || []); });
      setCounts(j.count || 0);
      document.querySelectorAll("[data-live-time]").forEach(function (t) { t.textContent = j.time || ""; });
    });
  } else if (document.querySelector("[data-online-pill]")) {
    // top-bar pill: a tiny count every 30 seconds
    poll("analytics-api.php?a=count", 30000, function (j) { setCounts(j.online || 0); });
  }
})();

/* ---- bulk forms that only confirm for "Delete", chat rule lists, conversation page */
(function () {
  "use strict";
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined && text !== null) n.textContent = String(text);
    return n;
  }

  document.querySelectorAll("form[data-confirm-delete]").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      var act = document.querySelector('select[name="act"][form="' + form.id + '"]');
      if (act && act.value === "delete" && !window.confirm(form.getAttribute("data-confirm-delete"))) e.preventDefault();
    });
  });

  // on/off switch saves its row at once
  document.querySelectorAll("[data-autosave]").forEach(function (box) {
    box.addEventListener("change", function () {
      if (box.form) box.form.requestSubmit ? box.form.requestSubmit() : box.form.submit();
    });
  });

  // drag (or arrow buttons) to reorder; "Save new order" posts the ids in their new order
  var tbody = document.querySelector('tbody[data-sortable="1"]');
  var orderForm = document.querySelector("[data-order-form]");
  var saveBtn = document.querySelector("[data-order-save]");
  if (tbody && orderForm && saveBtn) {
    var dragging = null;
    function changed() {
      orderForm.querySelectorAll('input[name="ids[]"]').forEach(function (i) { i.remove(); });
      tbody.querySelectorAll("tr[data-id]").forEach(function (tr) {
        var i = document.createElement("input");
        i.type = "hidden";
        i.name = "ids[]";
        i.value = tr.getAttribute("data-id");
        orderForm.appendChild(i);
      });
      saveBtn.hidden = false;
    }
    tbody.addEventListener("dragstart", function (e) {
      var tr = e.target.closest && e.target.closest("tr");
      if (!tr || !e.target.classList.contains("drag-handle")) return;
      dragging = tr;
      tr.classList.add("is-dragging");
      e.dataTransfer.effectAllowed = "move";
      e.dataTransfer.setData("text/plain", tr.getAttribute("data-id"));
    });
    tbody.addEventListener("dragover", function (e) {
      if (!dragging) return;
      e.preventDefault();
      var tr = e.target.closest("tr");
      if (!tr || tr === dragging) return;
      var r = tr.getBoundingClientRect();
      tbody.insertBefore(dragging, e.clientY < r.top + r.height / 2 ? tr : tr.nextSibling);
    });
    tbody.addEventListener("dragend", function () {
      if (dragging) { dragging.classList.remove("is-dragging"); dragging = null; changed(); }
    });
    tbody.addEventListener("click", function (e) {
      var b = e.target.closest("[data-move]");
      if (!b) return;
      var tr = b.closest("tr");
      if (b.getAttribute("data-move") === "up" && tr.previousElementSibling) tbody.insertBefore(tr, tr.previousElementSibling);
      else if (b.getAttribute("data-move") === "down" && tr.nextElementSibling) tbody.insertBefore(tr.nextElementSibling, tr);
      else return;
      b.focus();
      changed();
    });
  }

  // conversation page: new messages every 5 seconds (304 = nothing new), reply without reloading
  var thread = document.querySelector("[data-chat-thread]");
  var reply = document.querySelector("[data-chat-reply]");
  if (thread) {
    var feed = thread.getAttribute("data-feed");
    var names = { visitor: (document.querySelector(".page-head h1") || {}).textContent || "Visitor", bot: "Automatic reply", staff: "Office" };
    function lastId() {
      var m = thread.querySelectorAll("[data-id]");
      return m.length ? parseInt(m[m.length - 1].getAttribute("data-id"), 10) : 0;
    }
    function add(m) {
      if (thread.querySelector('[data-id="' + m.id + '"]')) return;
      var d = el("div", "cmsg cmsg--" + m.author);
      d.setAttribute("data-id", m.id);
      d.appendChild(el("p", "", m.text));
      d.appendChild(el("small", "", (names[m.author] || m.author) + " · " + m.time));
      thread.appendChild(d);
      thread.scrollTop = thread.scrollHeight;
    }
    function poll() {
      if (document.hidden) return;
      fetch(feed + "&since=" + lastId(), { credentials: "same-origin" })
        .then(function (r) { return r.status === 200 ? r.json() : null; })
        .then(function (j) { if (j) (j.messages || []).forEach(add); })
        .catch(function () {});
    }
    thread.scrollTop = thread.scrollHeight;
    setInterval(poll, 5000);
    if (reply) {
      var ta = reply.querySelector("textarea");
      reply.addEventListener("submit", function (e) {
        e.preventDefault();
        if (!ta.value.trim()) return;
        var body = new FormData(reply);
        body.append("ajax", "1");
        ta.disabled = true;
        fetch(reply.getAttribute("action"), { method: "POST", body: body, credentials: "same-origin" })
          .then(function () { ta.value = ""; ta.disabled = false; ta.focus(); poll(); })
          .catch(function () { ta.disabled = false; });
      });
      ta.addEventListener("keydown", function (e) {
        if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); reply.requestSubmit ? reply.requestSubmit() : reply.querySelector("button").click(); }
      });
    }
  }
})();
