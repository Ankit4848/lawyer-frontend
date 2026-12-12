/* ==========================================================================
   ADVOCATE — main.js
   Vanilla JavaScript. No dependencies beyond Bootstrap's own bundle
   (which this file does not rely on).
   --------------------------------------------------------------------------
   01. Helpers
   02. Image fallback (elegant placeholder until real assets are dropped in)
   03. Sticky header
   04. Mobile menu
   05. Active navigation state
   06. Smooth scroll
   07. Scroll reveal + Justice Line activation
   08. Number counters
   09. Back-to-top
   10. Mobile action bar
   11. Contact form validation
   12. Practice-area filter (practice-areas.html)
   13. Article table-of-contents highlight
   14. Footer year
   ========================================================================== */

(function () {
  "use strict";

  /* ======================================================================
     01. HELPERS
     ====================================================================== */

  var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) {
    return Array.prototype.slice.call((ctx || document).querySelectorAll(sel));
  };

  var prefersReducedMotion = window.matchMedia(
    "(prefers-reduced-motion: reduce)"
  ).matches;

  function on(el, evt, fn, opts) {
    if (el) el.addEventListener(evt, fn, opts || false);
  }

  /* rAF-throttled scroll handler registry — one listener for the whole page */
  var scrollHandlers = [];
  var ticking = false;

  function onScroll(fn) {
    scrollHandlers.push(fn);
  }

  function runScrollHandlers() {
    var y = window.pageYOffset || document.documentElement.scrollTop;
    for (var i = 0; i < scrollHandlers.length; i++) {
      scrollHandlers[i](y);
    }
    ticking = false;
  }

  window.addEventListener(
    "scroll",
    function () {
      if (!ticking) {
        window.requestAnimationFrame(runScrollHandlers);
        ticking = true;
      }
    },
    { passive: true }
  );

  /* ======================================================================
     02. IMAGE FALLBACK
     Every content <img> may be wrapped in a container that also holds a
     .img-ph placeholder. If the image loads, the placeholder is removed.
     If it fails (asset not supplied yet), the image is hidden and the
     gold-framed placeholder stays — so the layout never collapses.
     ====================================================================== */

  function initImageFallbacks() {
    $$("img[data-ph]").forEach(function (img) {
      var ph = img.parentNode ? (img.parentNode.querySelector(".img-ph") || img.parentNode.querySelector(".about__img-ph")) : null;

      function ok() {
        img.classList.remove("is-broken");
        if (ph && ph.parentNode) ph.parentNode.removeChild(ph);
      }
      function fail() {
        img.classList.add("is-broken");
        img.setAttribute("aria-hidden", "true");
      }

      if (img.complete) {
        if (img.naturalWidth > 0) ok();
        else fail();
      } else {
        on(img, "load", ok);
        on(img, "error", fail);
      }
    });
  }

  /* ======================================================================
     03. STICKY HEADER
     ====================================================================== */

  function initHeader() {
    var header = $(".site-header");
    if (!header) return;

    var lastY = 0;
    var STUCK_AT = 40;

    onScroll(function (y) {
      if (y > STUCK_AT) header.classList.add("is-stuck");
      else header.classList.remove("is-stuck");

      /* hide on fast downward scroll, reveal on scroll up — but never while
         the mobile menu is open */
      var menuOpen = document.body.classList.contains("is-locked");
      if (!menuOpen && y > 400) {
        if (y > lastY + 8) header.classList.add("is-hidden");
        else if (y < lastY - 8) header.classList.remove("is-hidden");
      } else {
        header.classList.remove("is-hidden");
      }
      lastY = y;
    });

    runScrollHandlers();
  }

  /* ======================================================================
     04. MOBILE MENU
     ====================================================================== */

  function initMobileMenu() {
    var toggle = $(".nav-toggle");
    var menu = $(".mobile-menu");
    if (!toggle || !menu) return;

    var links = $$(".mobile-menu__link", menu);
    var focusables;
    var lastFocused = null;

    /* stagger link entrance */
    links.forEach(function (link, i) {
      link.style.transitionDelay = 0.08 + i * 0.055 + "s";
    });

    function openMenu() {
      lastFocused = document.activeElement;
      menu.classList.add("is-open");
      menu.setAttribute("aria-hidden", "false");
      toggle.setAttribute("aria-expanded", "true");
      document.body.classList.add("is-locked");
      focusables = $$(
        'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])',
        menu
      );
      window.setTimeout(function () {
        if (focusables[0]) focusables[0].focus();
      }, 320);
    }

    function closeMenu() {
      menu.classList.remove("is-open");
      menu.setAttribute("aria-hidden", "true");
      toggle.setAttribute("aria-expanded", "false");
      document.body.classList.remove("is-locked");
      if (lastFocused) lastFocused.focus();
    }

    on(toggle, "click", function () {
      if (menu.classList.contains("is-open")) closeMenu();
      else openMenu();
    });

    links.forEach(function (link) { on(link, "click", closeMenu); });
    $$(".mobile-menu__foot a", menu).forEach(function (a) { on(a, "click", closeMenu); });

    /* Esc closes, Tab is trapped inside the panel */
    on(document, "keydown", function (e) {
      if (!menu.classList.contains("is-open")) return;

      if (e.key === "Escape") {
        closeMenu();
        return;
      }
      if (e.key !== "Tab" || !focusables || !focusables.length) return;

      var first = focusables[0];
      var last = focusables[focusables.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    });

    /* close if the viewport grows past the mobile breakpoint */
    on(window, "resize", function () {
      if (window.innerWidth > 1024 && menu.classList.contains("is-open")) closeMenu();
    });
  }

  /* ======================================================================
     05. ACTIVE NAVIGATION STATE
     Marks the current page in the nav, and on the home page tracks the
     section currently in view.
     ====================================================================== */

  function initActiveNav() {
    var path = window.location.pathname.split("/").pop();

    function normalize(filename) {
      if (!filename) return "index";
      var name = filename.replace(/\.(html|php)$/, "");
      return name === "" ? "index" : name;
    }

    var normPath = normalize(path);

    $$(".nav-primary__link, .mobile-menu__link").forEach(function (link) {
      var href = (link.getAttribute("href") || "").split("#")[0];
      if (!href) return;
      if (normalize(href) === normPath) {
        link.classList.add("is-active");
      }
    });

    /* section spy — home page only */
    var sections = $$("section[id]");
    if (!sections.length) return;

    var spyLinks = $$('.nav-primary__link[href*="#"], .mobile-menu__link[href*="#"]');
    if (!spyLinks.length) return;

    onScroll(function (y) {
      var current = "";
      sections.forEach(function (sec) {
        if (y >= sec.offsetTop - 140) current = sec.id;
      });
      if (!current) return;
      spyLinks.forEach(function (link) {
        var hash = (link.getAttribute("href") || "").split("#")[1];
        if (hash) link.classList.toggle("is-active", hash === current);
      });
    });
  }

  /* ======================================================================
     06. SMOOTH SCROLL
     ====================================================================== */

  function initSmoothScroll() {
    $$('a[href^="#"]').forEach(function (link) {
      on(link, "click", function (e) {
        var id = link.getAttribute("href");
        if (!id || id === "#" || id.length < 2) return;

        var target = document.getElementById(id.slice(1));
        if (!target) return;

        e.preventDefault();

        var header = $(".site-header");
        var offset = header ? header.offsetHeight + 18 : 90;
        var top = target.getBoundingClientRect().top + window.pageYOffset - offset;

        window.scrollTo({
          top: top,
          behavior: prefersReducedMotion ? "auto" : "smooth"
        });

        /* move keyboard focus to the target for accessibility */
        target.setAttribute("tabindex", "-1");
        window.setTimeout(function () { target.focus({ preventScroll: true }); }, 520);
      });
    });
  }

  /* ======================================================================
     07. SCROLL REVEAL + JUSTICE LINE
     ====================================================================== */

  function initReveal() {
    var targets = $$(
      "[data-reveal], [data-reveal-group], .journey, .process, .justice-line"
    );
    if (!targets.length) return;

    if (prefersReducedMotion || !("IntersectionObserver" in window)) {
      targets.forEach(function (el) {
        el.classList.add("is-revealed");
        if (el.classList.contains("justice-line")) el.classList.add("is-on");
      });
      return;
    }

    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var el = entry.target;

          var delay = parseFloat(el.getAttribute("data-reveal-delay") || "0");
          window.setTimeout(function () {
            el.classList.add("is-revealed");
            if (el.classList.contains("justice-line")) el.classList.add("is-on");
          }, delay * 1000);

          observer.unobserve(el);
        });
      },
      { threshold: 0.01, rootMargin: "0px 0px -8% 0px" }
    );

    targets.forEach(function (el) { observer.observe(el); });
  }

  /* ======================================================================
     08. NUMBER COUNTERS
     ====================================================================== */

  function initCounters() {
    var counters = $$("[data-count]");
    if (!counters.length) return;

    function run(el) {
      var target = parseFloat(el.getAttribute("data-count"));
      if (isNaN(target)) return;

      var duration = parseInt(el.getAttribute("data-count-duration") || "1600", 10);
      var decimals = parseInt(el.getAttribute("data-count-decimals") || "0", 10);
      var start = null;

      function step(ts) {
        if (start === null) start = ts;
        var progress = Math.min((ts - start) / duration, 1);
        /* easeOutExpo */
        var eased = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
        el.textContent = (target * eased).toFixed(decimals);
        if (progress < 1) window.requestAnimationFrame(step);
        else el.textContent = target.toFixed(decimals);
      }
      window.requestAnimationFrame(step);
    }

    if (prefersReducedMotion || !("IntersectionObserver" in window)) {
      counters.forEach(function (el) {
        el.textContent = parseFloat(el.getAttribute("data-count")).toFixed(
          parseInt(el.getAttribute("data-count-decimals") || "0", 10)
        );
      });
      return;
    }

    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          run(entry.target);
          observer.unobserve(entry.target);
        });
      },
      { threshold: 0.5 }
    );

    counters.forEach(function (el) { observer.observe(el); });
  }

  /* ======================================================================
     09. BACK TO TOP
     ====================================================================== */

  function initToTop() {
    var btn = $(".to-top");
    if (!btn) return;

    onScroll(function (y) {
      btn.classList.toggle("is-shown", y > 700);
    });

    on(btn, "click", function () {
      window.scrollTo({ top: 0, behavior: prefersReducedMotion ? "auto" : "smooth" });
    });
  }

  /* ======================================================================
     10. MOBILE ACTION BAR
     Appears once the visitor has scrolled past the hero, so it never
     competes with the first impression.
     ====================================================================== */

  function initMobileBar() {
    var bar = $(".mobile-bar");
    if (!bar) return;

    onScroll(function (y) {
      bar.classList.toggle("is-shown", y > 420);
    });
  }

  /* ======================================================================
     11. CONTACT FORM VALIDATION
     Validates in the browser, checks the security code with
     captcha/check.php, then hands the details to WhatsApp.
     ====================================================================== */

  function initForm() {
    var forms = $$("[data-enquiry-form]");
    forms.forEach(function (form) {
      var status = $(".form-status", form);
      var statusText = status ? $(".form-status__text", status) : null;

      var rules = {
        name: {
          test: function (v) { return v.trim().length >= 2; },
          message: "Please enter your full name."
        },
        phone: {
          test: function (v) { return /^[0-9+\-\s()]{10,16}$/.test(v.trim()); },
          message: "Please enter a valid contact number (10–16 digits)."
        },
        email: {
          test: function (v) {
            return v.trim() === "" || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim());
          },
          message: "Please enter a valid email address."
        },
        practice: {
          test: function (v) { return v !== ""; },
          message: "Please select the relevant practice area."
        },
        message: {
          test: function (v) { return v.trim().length >= 15; },
          message: "Please describe your matter in at least 15 characters."
        },
        case_status: {
          test: function (v) { return v !== ""; },
          message: "Please select the case status."
        },
        district: {
          test: function () {
            var checked = form.querySelector('input[name="district"]:checked');
            return !!checked;
          },
          message: "Please select your district."
        },
        address: {
          test: function (v) { return v.trim().length >= 5; },
          message: "Please enter your address (at least 5 characters)."
        },
        topic: {
          test: function (v) { return v !== ""; },
          message: "Please select the case discussion topic."
        },
        captcha: {
          test: function (v) { return v.trim().length === 5; },
          message: "Please enter the 5-character security code shown."
        }
      };

      /* Security code (captcha) — checked by captcha/check.php before sending */
      var captchaInput = $("[data-captcha-form]", form);
      var captchaImg = $("[data-captcha-img]", form);
      var captchaRefresh = $("[data-captcha-refresh]", form);

      function refreshCaptcha() {
        if (!captchaInput || !captchaImg) return;
        captchaImg.src = "captcha/image.php?form=" + captchaInput.getAttribute("data-captcha-form") + "&t=" + Date.now();
        captchaInput.value = "";
      }

      function showCaptchaError(message) {
        var wrap = captchaInput.closest(".field");
        if (wrap) {
          wrap.classList.add("is-invalid");
          wrap.classList.remove("is-valid");
          var err = $(".field__error", wrap);
          if (err) err.textContent = message;
        }
        captchaInput.setAttribute("aria-invalid", "true");
        if (status) {
          status.classList.add("is-shown");
          if (statusText) statusText.textContent = message;
        }
        captchaInput.focus();
      }

      if (captchaRefresh) {
        on(captchaRefresh, "click", function () {
          refreshCaptcha();
          captchaInput.focus();
        });
      }

      function fieldWrap(input) { return input.closest(".field"); }

      function validateField(input) {
        var key = input.getAttribute("name");
        var rule = rules[key];
        if (!rule) return true;

        var wrap = fieldWrap(input);
        var valid = rule.test(input.value, input);

        if (wrap) {
          wrap.classList.toggle("is-invalid", !valid);
          wrap.classList.toggle("is-valid", valid && input.value.trim() !== "");
          var err = $(".field__error", wrap);
          if (err && !valid) err.textContent = rule.message;
        }
        input.setAttribute("aria-invalid", valid ? "false" : "true");
        return valid;
      }

      var inputs = $$("input[name], select[name], textarea[name]", form);

      inputs.forEach(function (input) {
        on(input, "blur", function () { validateField(input); });
        on(input, "input", function () {
          var wrap = fieldWrap(input);
          if (wrap && wrap.classList.contains("is-invalid")) validateField(input);
        });
      });

      on(form, "submit", function (e) {
        e.preventDefault();

        var firstInvalid = null;
        var allValid = true;

        inputs.forEach(function (input) {
          var ok = validateField(input);
          if (!ok) {
            allValid = false;
            if (!firstInvalid) firstInvalid = input;
          }
        });

        if (!allValid) {
          if (status) {
            status.classList.add("is-shown");
            if (statusText) {
              statusText.textContent =
                "Please correct the highlighted fields before submitting your enquiry.";
            }
          }
          if (firstInvalid) firstInvalid.focus();
          return;
        }

        if (!captchaInput) {
          sendToWhatsApp();
          return;
        }

        var submitBtn = $('button[type="submit"]', form);
        if (submitBtn) submitBtn.disabled = true;

        // enquiry/send.php checks the code and the spam traps and keeps a copy for the office;
        // WhatsApp then opens exactly as before
        var built = buildMessage();
        var body = new URLSearchParams();
        body.append("form", captchaInput.getAttribute("data-captcha-form"));
        body.append("code", captchaInput.value.trim());
        body.append("name", (form.querySelector('[name="name"]') || {}).value || "");
        body.append("phone", (form.querySelector('[name="phone"]') || {}).value || "");
        body.append("email", (form.querySelector('[name="email"]') || {}).value || "");
        body.append("subject", built.subject);
        body.append("summary", built.msg.replace(/\*/g, ""));
        body.append("page", location.pathname + location.search);
        body.append("website", (form.querySelector('[name="website"]') || {}).value || "");
        body.append("form_ts", (form.querySelector('[name="form_ts"]') || {}).value || "");

        fetch("enquiry/send.php", { method: "POST", body: body, credentials: "same-origin" })
          .then(function (res) { return res.json(); })
          .then(function (res) {
            if (submitBtn) submitBtn.disabled = false;
            if (res.ok) {
              sendToWhatsApp();
              refreshCaptcha();
              return;
            }
            if (res.expired) refreshCaptcha();
            else captchaInput.select();
            showCaptchaError(res.message);
          })
          .catch(function () {
            if (submitBtn) submitBtn.disabled = false;
            showCaptchaError("The security code could not be checked. Please try again.");
          });
      });

      function sendToWhatsApp() {
        var msg = buildMessage().msg;
        // Number from admin → Site Settings (data-whatsapp on the form)
        var whatsappNumber = form.getAttribute("data-whatsapp") || "918460123124";
        var whatsappURL = "https://api.whatsapp.com/send?phone=" + whatsappNumber + "&text=" + encodeURIComponent(msg);
        // A pop-up blocker may stop the new tab after the security check; fall back to this tab
        if (!window.open(whatsappURL, "_blank")) window.location.href = whatsappURL;
        afterSend();
      }

      // The WhatsApp text (also kept as the enquiry copy) and a short subject for the inbox
      function buildMessage() {
        var msg = "";
        var subject = "";
        var isConsulting = !!form.querySelector('[name="case_status"]');

        if (isConsulting) {
          var caseStatusEl = form.querySelector('[name="case_status"]');
          var caseStatusLabel = caseStatusEl ? caseStatusEl.options[caseStatusEl.selectedIndex].text : 'N/A';

          var nameVal = form.querySelector('[name="name"]').value.trim();
          var phoneVal = form.querySelector('[name="phone"]').value.trim();
          var emailVal = form.querySelector('[name="email"]').value.trim() || 'N/A';

          var districtEl = form.querySelector('[name="district"]:checked');
          var districtLabel = 'N/A';
          if (districtEl) {
            var labelSpan = districtEl.parentNode.querySelector('.radio-label');
            districtLabel = labelSpan ? labelSpan.textContent.trim() : districtEl.value;
          }

          var addressVal = form.querySelector('[name="address"]').value.trim();

          var topicEl = form.querySelector('[name="topic"]');
          var topicLabel = topicEl ? topicEl.options[topicEl.selectedIndex].text : 'N/A';

          var referenceVal = form.querySelector('[name="reference"]').value.trim() || 'N/A';

          msg = "*New Consultation Request*\n\n" +
            "*કેસ ની સ્થિતિ (Case Status):* " + caseStatusLabel + "\n" +
            "*નામ (Full Name):* " + nameVal + "\n" +
            "*મોબાઇલ નંબર (Mobile No.):* " + phoneVal + "\n" +
            "*ઈ-મેલ (Email):* " + emailVal + "\n" +
            "*જિલ્લો (District):* " + districtLabel + "\n" +
            "*સરનામું (Address):* " + addressVal + "\n" +
            "*વિષય (Topic):* " + topicLabel + "\n" +
            "*સંદર્ભ (Reference):* " + referenceVal;
          subject = "Consultation: " + topicLabel + " (" + caseStatusLabel + ")";
        } else {
          var nameVal = form.querySelector('[name="name"]').value.trim();
          var phoneVal = form.querySelector('[name="phone"]').value.trim();
          var emailVal = form.querySelector('[name="email"]').value.trim() || 'N/A';

          var practiceEl = form.querySelector('[name="practice"]');
          var practiceLabel = practiceEl ? practiceEl.options[practiceEl.selectedIndex].text : 'N/A';

          var messageVal = form.querySelector('[name="message"]').value.trim();

          msg = "*New General Enquiry*\n\n" +
            "*Full Name:* " + nameVal + "\n" +
            "*Phone Number:* " + phoneVal + "\n" +
            "*Email Address:* " + emailVal + "\n" +
            "*Practice Area:* " + practiceLabel + "\n" +
            "*Message:* " + messageVal;
          subject = "Enquiry: " + practiceLabel;
        }
        return { msg: msg, subject: subject };
      }

      function afterSend() {
        if (status) {
          status.classList.add("is-shown");
          if (statusText) {
            statusText.textContent = "Thank you. Your request details have been prepared and redirected to WhatsApp.";
          }
          status.setAttribute("role", "status");
        }

        form.reset();
        inputs.forEach(function (input) {
          var wrap = fieldWrap(input);
          if (wrap) wrap.classList.remove("is-valid", "is-invalid");
        });

        if (status) status.scrollIntoView({ behavior: "smooth", block: "center" });
      }
    });
  }

  /* ======================================================================
     12. PRACTICE-AREA FILTER
     ====================================================================== */

  function initFilter() {
    var buttons = $$("[data-filter]");
    var items = $$("[data-category]");
    if (!buttons.length || !items.length) return;

    buttons.forEach(function (btn) {
      on(btn, "click", function () {
        var value = btn.getAttribute("data-filter");

        buttons.forEach(function (b) {
          b.classList.toggle("is-active", b === btn);
          b.setAttribute("aria-pressed", b === btn ? "true" : "false");
        });

        items.forEach(function (item) {
          var match = value === "all" || item.getAttribute("data-category") === value;
          item.style.display = match ? "" : "none";
        });

        // hide a block (e.g. "Additional Practice Areas") when none of its cards match
        $$("[data-filter-group]").forEach(function (group) {
          var visible = $$("[data-category]", group).some(function (item) { return item.style.display !== "none"; });
          group.style.display = visible ? "" : "none";
        });
      });
    });
  }

  /* ======================================================================
     12b. PRACTICE-AREA WHATSAPP ENQUIRY
     "Enquire on WhatsApp" opens #practiceEnquiryModal with the clicked
     area filled in (read-only), then sends a formatted message to the
     number from admin Site Settings (data-whatsapp on the form).
     ====================================================================== */

  function initPracticeEnquiry() {
    var modalEl = document.getElementById("practiceEnquiryModal");
    if (!modalEl || typeof bootstrap === "undefined") return;

    var form = $("[data-practice-enquiry]", modalEl);
    var heading = $("[data-enquiry-heading]", modalEl);
    var fields = {
      name: form.elements.name,
      phone: form.elements.phone,
      area: form.elements.area
    };
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);

    var rules = {
      name: {
        test: function (v) { return v.trim().length >= 2; },
        message: "Please enter your full name."
      },
      phone: {
        test: function (v) { return /^[0-9+\-\s()]{10,16}$/.test(v.trim()); },
        message: "Please enter a valid mobile number (10–16 digits)."
      },
      area: {
        test: function (v) { return v !== ""; },
        message: "Please choose a practice area from the page and try again."
      },
      captcha: {
        test: function (v) { return v.trim().length === 5; },
        message: "Please enter the 5-character security code shown."
      }
    };

    /* Security code (captcha) — a fresh code each time the popup opens,
       checked by captcha/check.php before WhatsApp is opened */
    fields.captcha = form.elements.captcha;
    var captchaImg = $("[data-captcha-img]", form);
    var captchaRefresh = $("[data-captcha-refresh]", form);
    var submitBtn = $('button[type="submit"]', form);

    function refreshCaptcha() {
      if (!fields.captcha || !captchaImg) return;
      captchaImg.src = "captcha/image.php?form=" + fields.captcha.getAttribute("data-captcha-form") + "&t=" + Date.now();
      fields.captcha.value = "";
    }

    function showCaptchaError(message) {
      var wrap = fields.captcha.closest(".field");
      wrap.classList.add("is-invalid");
      $(".field__error", wrap).textContent = message;
      fields.captcha.setAttribute("aria-invalid", "true");
      fields.captcha.focus();
    }

    if (captchaRefresh) {
      on(captchaRefresh, "click", function () {
        refreshCaptcha();
        fields.captcha.focus();
      });
    }

    function validate(key) {
      var input = fields[key];
      var valid = rules[key].test(input.value);
      var wrap = input.closest(".field");
      wrap.classList.toggle("is-invalid", !valid);
      $(".field__error", wrap).textContent = valid ? "" : rules[key].message;
      input.setAttribute("aria-invalid", valid ? "false" : "true");
      return valid;
    }

    function clearErrors() {
      Object.keys(fields).forEach(function (key) {
        fields[key].closest(".field").classList.remove("is-invalid");
        fields[key].removeAttribute("aria-invalid");
      });
    }

    // Area of interest is read-only: it always comes from the button that was clicked
    function openFor(area) {
      clearErrors();
      fields.area.value = area;
      heading.textContent = area;
      refreshCaptcha();
      modal.show();
    }

    // Card buttons and the "Show More" modal buttons carry data-enquiry-area
    document.addEventListener("click", function (e) {
      var trigger = e.target.closest("[data-enquiry-area]");
      if (!trigger) return;
      e.preventDefault();
      var area = trigger.getAttribute("data-enquiry-area");
      var parent = trigger.closest(".modal");
      if (parent && parent !== modalEl) {
        parent.addEventListener("hidden.bs.modal", function () { openFor(area); }, { once: true });
        bootstrap.Modal.getInstance(parent).hide();
      } else {
        openFor(area);
      }
    });

    on(modalEl, "shown.bs.modal", function () {
      (fields.name.value.trim() === "" ? fields.name : fields.phone).focus();
    });

    ["name", "phone", "captcha"].forEach(function (key) {
      on(fields[key], "blur", function () { validate(key); });
      on(fields[key], "input", function () {
        if (fields[key].closest(".field").classList.contains("is-invalid")) validate(key);
      });
    });

    on(form, "submit", function (e) {
      e.preventDefault();

      var firstInvalid = null;
      Object.keys(fields).forEach(function (key) {
        if (!validate(key) && !firstInvalid) firstInvalid = fields[key];
      });
      if (firstInvalid) {
        firstInvalid.focus();
        return;
      }

      if (submitBtn) submitBtn.disabled = true;
      var body = new URLSearchParams();
      body.append("form", fields.captcha.getAttribute("data-captcha-form"));
      body.append("code", fields.captcha.value.trim());
      body.append("name", fields.name.value.trim());
      body.append("phone", fields.phone.value.trim());
      body.append("subject", "Practice area: " + fields.area.value);
      body.append("summary", buildPracticeMessage().replace(/\*/g, ""));
      body.append("page", location.pathname + location.search);
      body.append("website", (form.elements.website || {}).value || "");
      body.append("form_ts", (form.elements.form_ts || {}).value || "");

      // checks the code and spam traps, keeps a copy for the office, then WhatsApp opens as before
      fetch("enquiry/send.php", { method: "POST", body: body, credentials: "same-origin" })
        .then(function (res) { return res.json(); })
        .then(function (res) {
          if (submitBtn) submitBtn.disabled = false;
          if (res.ok) {
            sendToWhatsApp();
            return;
          }
          if (res.expired) refreshCaptcha();
          else fields.captcha.select();
          showCaptchaError(res.message);
        })
        .catch(function () {
          if (submitBtn) submitBtn.disabled = false;
          showCaptchaError("The security code could not be checked. Please try again.");
        });
    });

    function buildPracticeMessage() {
      var area = fields.area.value;
      return "⚖️ *Enquiry: " + area + "*\n" +
        "━━━━━━━━━━━━\n\n" +
        "Hello, I would like to discuss a matter related to *" + area + "*.\n\n" +
        "👤 *Name:* " + fields.name.value.trim() + "\n" +
        "📱 *Mobile:* " + fields.phone.value.trim() + "\n\n" +
        "Please let me know a convenient time to connect. Thank you.\n\n" +
        "_Sent from the website_";
    }

    function sendToWhatsApp() {
      var area = fields.area.value;
      var msg =
        "⚖️ *Enquiry: " + area + "*\n" +
        "━━━━━━━━━━━━\n\n" +
        "Hello, I would like to discuss a matter related to *" + area + "*.\n\n" +
        "👤 *Name:* " + fields.name.value.trim() + "\n" +
        "📱 *Mobile:* " + fields.phone.value.trim() + "\n\n" +
        "Please let me know a convenient time to connect. Thank you.\n\n" +
        "_Sent from the website_";

      // api.whatsapp.com keeps emoji intact; the wa.me redirect can turn them into "?"
      var url = "https://api.whatsapp.com/send?phone=" + form.getAttribute("data-whatsapp") +
        "&text=" + encodeURIComponent(msg);
      if (!window.open(url, "_blank")) window.location.href = url;

      // Name and number stay filled for a second enquiry on the same visit
      modal.hide();
    }
  }

  /* ======================================================================
     13. ARTICLE TOC HIGHLIGHT
     ====================================================================== */

  function initToc() {
    var toc = $(".toc");
    if (!toc) return;

    var links = $$("a[href^='#']", toc);
    var headings = links
      .map(function (a) { return document.getElementById(a.getAttribute("href").slice(1)); })
      .filter(Boolean);

    if (!headings.length) return;

    onScroll(function (y) {
      var activeIndex = 0;
      headings.forEach(function (h, i) {
        if (y >= h.offsetTop - 160) activeIndex = i;
      });
      links.forEach(function (a, i) {
        a.classList.toggle("is-active", i === activeIndex);
      });
    });
  }

  /* ======================================================================
     14. FOOTER YEAR
     ====================================================================== */

  function initYear() {
    $$("[data-year]").forEach(function (el) {
      el.textContent = String(new Date().getFullYear());
    });
  }

  /* ======================================================================
     15. DISCLAIMER MODAL
     ====================================================================== */

  function initDisclaimerModal() {
    var modalEl = document.getElementById("disclaimerModal");
    if (!modalEl || typeof bootstrap === "undefined") return;

    // Consent is decided on the server (include/consent.php): data-consent-required says whether
    // this visitor must agree now, data-consent-remaining how many seconds their consent has left.
    var agreeBtn = document.getElementById("disclaimerAgreeBtn");
    var errorEl = modalEl.querySelector("[data-consent-error]");
    var required = modalEl.getAttribute("data-consent-required") === "1";
    var fallback = modalEl.getAttribute("data-consent-fallback") === "1";
    var fallbackKey = "consentFallback:" + (modalEl.getAttribute("data-consent-version") || "1");
    var expiresAt = Date.now() + (parseInt(modalEl.getAttribute("data-consent-remaining"), 10) || 0) * 1000;
    var timer = null;
    var busy = false;

    var modal = new bootstrap.Modal(modalEl, {
      backdrop: "static",
      keyboard: false
    });

    // English / हिन्दी tabs — English is selected every time the popup opens
    var tabs = Array.prototype.slice.call(modalEl.querySelectorAll("[data-popup-tab]"));
    var body = modalEl.querySelector(".modal-body");
    function showLang(lang, focus) {
      tabs.forEach(function (tab) {
        var active = tab.getAttribute("data-popup-tab") === lang;
        tab.classList.toggle("is-active", active);
        tab.setAttribute("aria-selected", active ? "true" : "false");
        tab.setAttribute("tabindex", active ? "0" : "-1");
        if (active && focus) tab.focus();
      });
      modalEl.querySelectorAll("[data-popup-lang]").forEach(function (el) {
        el.hidden = el.getAttribute("data-popup-lang") !== lang;
      });
      if (body) body.scrollTop = 0;
    }
    tabs.forEach(function (tab, i) {
      on(tab, "click", function () {
        showLang(tab.getAttribute("data-popup-tab"));
      });
      on(tab, "keydown", function (e) {
        if (e.key !== "ArrowRight" && e.key !== "ArrowLeft") return;
        e.preventDefault();
        var next = tabs[(i + (e.key === "ArrowRight" ? 1 : tabs.length - 1)) % tabs.length];
        showLang(next.getAttribute("data-popup-tab"), true);
      });
    });
    modalEl.addEventListener("show.bs.modal", function () {
      showLang("en");
    });
    // links in the popup (full disclaimer, privacy policy) open in a new tab so the popup stays here
    modalEl.querySelectorAll(".disclaimer-modal__rich a[href]").forEach(function (a) {
      a.setAttribute("target", "_blank");
      a.setAttribute("rel", "noopener");
    });

    function isOpen() {
      return modalEl.classList.contains("show");
    }

    function show() {
      if (!isOpen()) modal.show();
    }

    function setError(message) {
      if (!errorEl) return;
      errorEl.textContent = message || "";
      errorEl.hidden = !message;
    }

    // ask again when the consent runs out, even if the page stays open
    function schedule(seconds) {
      window.clearTimeout(timer);
      expiresAt = Date.now() + seconds * 1000;
      timer = window.setTimeout(checkStatus, Math.min(seconds * 1000 + 1000, 2147000000));
    }

    function checkStatus() {
      fetch("consent/status.php", { credentials: "same-origin", cache: "no-store" })
        .then(function (res) { return res.json(); })
        .then(function (res) {
          if (res.valid) {
            if (isOpen()) modal.hide();      // agreed in another tab
            schedule(res.remaining);
          } else {
            show();
          }
        })
        .catch(function () {
          if (Date.now() >= expiresAt) show();
        });
    }

    // Optional browser details for the admin log (exact Windows version, phone model, browser version)
    function clientHints() {
      var base = {
        mobile: /Mobi|Android.+Mobile|iPhone/.test(navigator.userAgent) ? "1" : "0",
        ipad: /Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1 ? "1" : "0"
      };
      var uad = navigator.userAgentData;
      if (!uad || !uad.getHighEntropyValues) return Promise.resolve(base);
      var names = { "Chromium": "Chrome", "Google Chrome": "Chrome", "Microsoft Edge": "Edge", "Opera": "Opera", "Samsung Internet": "Samsung Internet", "Yandex": "Yandex" };
      var hints = uad.getHighEntropyValues(["platformVersion", "model", "fullVersionList"]).then(function (v) {
        base.platformVersion = v.platformVersion || "";
        base.model = v.model || "";
        (v.fullVersionList || []).forEach(function (b) {
          if (names[b.brand]) base["fullVersion_" + names[b.brand]] = b.version;
        });
        return base;
      }).catch(function () { return base; });
      var timeout = new Promise(function (resolve) { window.setTimeout(function () { resolve(base); }, 600); });
      return Promise.race([hints, timeout]);
    }

    if (agreeBtn) {
      on(agreeBtn, "click", function () {
        if (busy) return;
        busy = true;
        agreeBtn.disabled = true;
        setError("");
        var active = modalEl.querySelector("[data-popup-tab].is-active");

        clientHints().then(function (hints) {
          var body = new URLSearchParams();
          body.append("page", window.location.pathname + window.location.search);
          body.append("lang", active ? active.getAttribute("data-popup-tab") : "en");
          body.append("hints", JSON.stringify(hints));
          return fetch("consent/agree.php", { method: "POST", body: body, credentials: "same-origin" });
        })
          .then(function (res) { return res.json(); })
          .then(function (res) {
            busy = false;
            agreeBtn.disabled = false;
            if (!res.ok) {
              setError(res.message || "Your response could not be saved. Please try again.");
              return;
            }
            if (res.recorded === false) {
              try { window.sessionStorage.setItem(fallbackKey, String(Date.now() + res.remaining * 1000)); } catch (e) { /* ignore */ }
            }
            required = false;
            modal.hide();
            schedule(res.remaining);
          })
          .catch(function () {
            busy = false;
            agreeBtn.disabled = false;
            setError("Your response could not be saved. Please check your connection and try again.");
          });
      });
    }

    // a page restored from the back/forward cache, or a tab coming back after a while, is checked again
    window.addEventListener("pageshow", function (e) {
      if (e.persisted) checkStatus();
    });
    document.addEventListener("visibilitychange", function () {
      if (document.visibilityState !== "visible") return;
      if (isOpen() || Date.now() >= expiresAt - 1000) checkStatus();
    });

    // a computer that was asleep wakes with a late timer: look at the clock as well
    window.setInterval(function () {
      if (!required && document.visibilityState === "visible" && !isOpen() && !busy && Date.now() >= expiresAt + 2000) checkStatus();
    }, 20000);

    if (required) {
      if (fallback) {
        var until = 0;
        try { until = parseInt(window.sessionStorage.getItem(fallbackKey), 10) || 0; } catch (e) { until = 0; }
        if (until > Date.now()) {
          schedule(Math.round((until - Date.now()) / 1000));
          return;
        }
      }
      window.setTimeout(show, 250);
    } else {
      schedule(Math.round((expiresAt - Date.now()) / 1000));
    }
  }

  function initSliders() {
    if (typeof Swiper === 'undefined') return;

    var testimonialsSlider = new Swiper('.testimonials-slider', {
      slidesPerView: 1,
      spaceBetween: 30,
      loop: true,
      autoplay: {
        delay: 5000,
        disableOnInteraction: false,
      },
      pagination: {
        el: '.testimonial-pagination',
        clickable: true,
      },
      navigation: {
        nextEl: '.testimonial-next',
        prevEl: '.testimonial-prev',
      },
      breakpoints: {
        768: {
          slidesPerView: 1,
        },
        1024: {
          slidesPerView: 2,
        }
      }
    });
  }

  /* ======================================================================
     BOOT
     ====================================================================== */

  function boot() {
    initImageFallbacks();
    initHeader();
    initMobileMenu();
    initActiveNav();
    initSmoothScroll();
    initReveal();
    initCounters();
    initToTop();
    initMobileBar();
    initForm();
    initFilter();
    initPracticeEnquiry();
    initToc();
    initYear();
    initDisclaimerModal();
    initSliders();

    /* Hero entrance.
       Deliberately NOT driven by requestAnimationFrame: rAF is paused while a
       tab is backgrounded or not compositing, which would leave the hero
       permanently at opacity 0. A timer always fires, and the `load` event is
       a second safety net. */
    var hero = $(".hero");
    if (hero) {
      var reveal = function () { hero.classList.add("is-ready"); };
      window.setTimeout(reveal, 80);
      on(window, "load", reveal);
    }

    document.documentElement.classList.add("js-ready");
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
