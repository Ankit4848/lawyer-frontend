/* ==========================================================================
   Contact page — interactive office map (Leaflet + OpenStreetMap)
   Office pin plus four colour-coded approach routes (North, East, South, West).
   Data comes from data-* attributes on #officeMap (include/office-map.php).
   ========================================================================== */
(function () {
  "use strict";

  var AREA_ZOOM = 15;     // opening view: the neighbourhood, close enough to read area and road names
  var OFFICE_ZOOM = 17;   // "Office" button: individual lanes, buildings and nearby landmarks

  function init() {
    var el = document.getElementById("officeMap");
    if (!el || typeof L === "undefined") return;

    var office = [parseFloat(el.getAttribute("data-lat")), parseFloat(el.getAttribute("data-lng"))];
    var routes = [];
    try { routes = JSON.parse(el.getAttribute("data-routes") || "[]"); } catch (e) { routes = []; }
    var places = [];
    try { places = JSON.parse(el.getAttribute("data-places") || "[]"); } catch (e) { places = []; }
    var hint = document.querySelector("[data-map-hint]");
    var isTouch = window.matchMedia("(pointer: coarse)").matches;

    var map = L.map(el, {
      center: office,
      zoom: AREA_ZOOM,
      scrollWheelZoom: false,      // turned on once the visitor clicks the map, so the page still scrolls
      zoomControl: true,
      tap: true
    });

    L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
    }).addTo(map);

    // ---- office pin
    var pinIcon = L.divIcon({
      className: "office-pin",
      html: '<span class="office-pin__pulse"></span>' +
        '<svg viewBox="0 0 32 44" aria-hidden="true"><path d="M16 1C7.7 1 1 7.6 1 15.8 1 27 16 43 16 43s15-16 15-27.2C31 7.6 24.3 1 16 1Z"/>' +
        '<circle cx="16" cy="15.5" r="6"/></svg>',
      iconSize: [32, 44],
      iconAnchor: [16, 43],
      popupAnchor: [0, -40],
      tooltipAnchor: [0, -46]
    });
    var address = el.getAttribute("data-address") || "";
    var pin = L.marker(office, { icon: pinIcon, zIndexOffset: 1000, title: "Office location", alt: "Office location" })
      .addTo(map)
      .bindTooltip("Our Office", { permanent: true, direction: "top", className: "office-pin__label" })
      .bindPopup(
        '<strong class="office-popup__title">Our Office</strong>' +
        (address ? '<span class="office-popup__addr">' + escapeHtml(address) + "</span>" : "") +
        '<a class="office-popup__link" href="' + escapeHtml(el.getAttribute("data-directions")) +
        '" target="_blank" rel="noopener">Get Directions &#8599;</a>'
      );

    // ---- routes: white casing + coloured line, a lettered badge where each route starts
    var layers = {};
    var allBounds = L.latLngBounds([office]);
    routes.forEach(function (r) {
      var casing = L.polyline(r.coords, { color: "#ffffff", weight: 9, opacity: 0.95, lineCap: "round", lineJoin: "round", interactive: false });
      var line = L.polyline(r.coords, { color: r.colour, weight: 5, opacity: 0.92, lineCap: "round", lineJoin: "round" });
      var start = L.marker(r.start, {
        icon: L.divIcon({
          className: "route-start",
          html: '<span style="background:' + r.colour + '">' + r.key + "</span>",
          iconSize: [30, 30],
          iconAnchor: [15, 15]
        }),
        title: r.label,
        keyboard: false
      });
      var tip = r.label + (r.via && r.via.length ? " — via " + r.via.join(" → ") : "") +
        " · " + r.distance_km.toFixed(1) + " km";
      line.bindTooltip(tip, { sticky: true, className: "route-tip" });
      start.bindTooltip(tip, { direction: "top", className: "route-tip" });
      var group = L.featureGroup([casing, line, start]).addTo(map);
      group.on("click", function () { select(r.key, true); });
      layers[r.key] = { group: group, line: line, casing: casing, start: start };
      allBounds.extend(line.getBounds());
    });
    pin.setZIndexOffset(1000);

    // ---- short dotted walk from the end of the road route to the office door
    if (routes.length && routes[0].coords.length) {
      L.polyline([routes[0].coords[routes[0].coords.length - 1], office],
        { color: "#031525", weight: 3, opacity: 0.8, dashArray: "1 7", lineCap: "round", interactive: false }).addTo(map);
    }

    // ---- area names and landmarks: drawn on top of the map so they stay readable at every zoom
    // (the map tiles only show them faintly, or not at all). Most important first; a label that
    // would cover another one, the office pin or a route letter is hidden at that zoom.
    var labels = places.map(function (p) {
      var icon = L.divIcon({
        className: "area-label area-label--" + (p.kind === "area" ? "area" : "spot"),
        html: "<span>" + escapeHtml(p.name) + "</span>",
        iconSize: [0, 0]
      });
      return { min: p.min, marker: L.marker([p.lat, p.lng], { icon: icon, interactive: false, keyboard: false, zIndexOffset: 500 }).addTo(map) };
    });

    function tidyLabels() {
      var zoom = map.getZoom();
      var box = el.getBoundingClientRect();
      var taken = [];
      el.querySelectorAll(".office-pin svg, .office-pin__label, .route-start span, .office-map__views, .leaflet-control-zoom").forEach(function (n) {
        taken.push(n.getBoundingClientRect());
      });
      labels.forEach(function (l) {
        var node = l.marker.getElement();
        if (!node) return;
        var tag = node.firstChild;
        tag.style.marginLeft = tag.style.marginTop = "0px";
        var base = tag.getBoundingClientRect();
        var side = base.width / 2 + 12;
        var r = null;
        // its own spot first, then just beside, above or below it
        var show = zoom >= l.min && [[0, 0], [side, 0], [0, -24], [0, 24], [-side, 0], [side, 22], [side, -22]].some(function (o) {
          r = { left: base.left + o[0], right: base.right + o[0], top: base.top + o[1], bottom: base.bottom + o[1] };
          if (r.left < box.left + 2 || r.right > box.right - 2 || r.top < box.top + 2 || r.bottom > box.bottom - 2) return false;
          if (taken.some(function (t) {
            return r.left < t.right + 4 && r.right > t.left - 4 && r.top < t.bottom + 3 && r.bottom > t.top - 3;
          })) return false;
          tag.style.marginLeft = o[0] + "px";
          tag.style.marginTop = o[1] + "px";
          return true;
        });
        node.classList.toggle("is-hidden", !show);
        if (show) taken.push(r);
      });
    }
    map.on("zoomend moveend resize", tidyLabels);

    // ---- views: Office (close up) / Area (opening view) / All routes
    var view = "area";
    var viewButtons = {};

    function markView(name) {
      view = name;
      Object.keys(viewButtons).forEach(function (k) {
        viewButtons[k].setAttribute("aria-pressed", k === name ? "true" : "false");
      });
    }

    function show(name, animate) {
      var opt = { animate: animate !== false };
      if (name === "routes" && routes.length) {
        map.fitBounds(allBounds, { padding: [28, 28], animate: opt.animate });
      } else {
        map.setView(office, name === "office" ? (el.clientWidth < 600 ? OFFICE_ZOOM - 1 : OFFICE_ZOOM) : AREA_ZOOM, opt);
      }
      markView(name);
    }

    var ViewControl = L.Control.extend({
      options: { position: "topright" },
      onAdd: function () {
        var wrap = L.DomUtil.create("div", "office-map__views");
        wrap.setAttribute("role", "group");
        wrap.setAttribute("aria-label", "Map view");
        [["office", "Office"], ["area", "Area"], ["routes", "All routes"]].forEach(function (v) {
          if (v[0] === "routes" && !routes.length) return;
          var btn = L.DomUtil.create("button", "office-map__view", wrap);
          btn.type = "button";
          btn.textContent = v[1];
          viewButtons[v[0]] = btn;
          L.DomEvent.on(btn, "click", function () { select(null, false, v[0]); });
        });
        L.DomEvent.disableClickPropagation(wrap);
        return wrap;
      }
    });
    map.addControl(new ViewControl());
    show("area", false);

    // ---- highlight one route (from the cards or by clicking a line)
    var cards = document.querySelectorAll("[data-route-card]");
    var current = null;

    function select(key, fromMap, viewName) {
      if (key && key === current && !fromMap) key = null;   // clicking the active card again shows all
      current = key;
      Object.keys(layers).forEach(function (k) {
        var l = layers[k];
        var on = !key || k === key;
        l.line.setStyle({ opacity: on ? 0.95 : 0.18, weight: k === key ? 7 : 5 });
        l.casing.setStyle({ opacity: on ? 0.95 : 0.25, weight: k === key ? 11 : 9 });
        l.start.setOpacity(on ? 1 : 0.35);
        if (k === key) l.group.bringToFront();
      });
      cards.forEach(function (c) {
        var active = c.getAttribute("data-route-card") === key;
        c.classList.toggle("is-active", active);
        c.classList.toggle("is-dimmed", !!key && !active);
        var b = c.querySelector("[data-route]");
        if (b) b.setAttribute("aria-pressed", active ? "true" : "false");
      });
      if (key && layers[key]) {
        map.fitBounds(layers[key].line.getBounds().extend(office), { padding: [36, 36] });
        markView("");
      } else {
        show(viewName || "routes");
      }
    }

    document.querySelectorAll("[data-route]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        select(btn.getAttribute("data-route"));
        if (window.matchMedia("(max-width: 991.98px)").matches) {
          el.scrollIntoView({ behavior: "smooth", block: "center" });
        }
      });
      btn.addEventListener("mouseenter", function () {
        var l = layers[btn.getAttribute("data-route")];
        if (l && !current) l.line.setStyle({ weight: 7 });
      });
      btn.addEventListener("mouseleave", function () {
        var l = layers[btn.getAttribute("data-route")];
        if (l && !current) l.line.setStyle({ weight: 5 });
      });
    });
    var allBtn = document.querySelector("[data-route-all]");
    if (allBtn) allBtn.addEventListener("click", function () { select(null); });

    // ---- mouse-wheel zoom only after the visitor clicks the map (page scrolling stays smooth)
    if (isTouch) {
      if (hint) hint.hidden = true;
    } else {
      map.on("click focus", function () {
        map.scrollWheelZoom.enable();
        if (hint) hint.classList.add("is-hidden");
      });
      map.on("mouseout", function () {
        map.scrollWheelZoom.disable();
        if (hint) hint.classList.remove("is-hidden");
      });
    }

    // the map may start inside a hidden/animated block: recalculate its size once visible
    window.setTimeout(function () { map.invalidateSize(); if (view) show(view, false); tidyLabels(); }, 400);
    window.addEventListener("resize", function () { map.invalidateSize(); });
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
