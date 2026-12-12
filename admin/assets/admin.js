(function () {
  "use strict";

  // Mobile sidebar
  var toggle = document.querySelector(".topbar__toggle");
  var sidebar = document.getElementById("sidebar");
  if (toggle && sidebar) {
    toggle.addEventListener("click", function () {
      var open = sidebar.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
    document.addEventListener("click", function (e) {
      if (sidebar.classList.contains("is-open") && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
        sidebar.classList.remove("is-open");
        toggle.setAttribute("aria-expanded", "false");
      }
    });
  }

  // Confirm before destructive actions
  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      if (!window.confirm(form.getAttribute("data-confirm"))) e.preventDefault();
    });
  });

  // Rich text editors (Quill) — each [data-editor] saves into the [data-editor-input] right after it
  document.querySelectorAll("[data-editor]").forEach(function (editorEl) {
    var editorInput = editorEl.nextElementSibling;
    if (!editorInput || !editorInput.matches("[data-editor-input]") || !window.Quill) return;
    var quill = new window.Quill(editorEl, {
      theme: "snow",
      placeholder: "Write the page content…",
      modules: {
        toolbar: [
          [{ header: [2, 3, false] }],
          ["bold", "italic", "underline"],
          [{ list: "ordered" }, { list: "bullet" }],
          ["blockquote", "link"],
          ["clean"]
        ]
      }
    });
    // optional hidden field set to 1 once the text is actually changed (data-editor-dirty="id")
    var dirtyId = editorEl.getAttribute("data-editor-dirty");
    if (dirtyId) {
      quill.on("text-change", function (delta, old, source) {
        if (source === "user") document.getElementById(dirtyId).value = "1";
      });
    }
    editorEl.closest("form").addEventListener("submit", function () {
      // semantic HTML keeps <ul>/<ol>; Quill may write spaces as &nbsp;
      var html = quill.getText().trim() === "" ? "" : quill.getSemanticHTML().replace(/&nbsp;/g, " ");
      editorInput.value = html;
    });
  });

  // Section form: only show the fields the chosen section type uses, with matching labels
  var sectionForm = document.querySelector("[data-section-form]");
  if (sectionForm) {
    var syncSectionFields = function () {
      var checked = sectionForm.querySelector('input[name="layout"]:checked');
      var layout = checked ? checked.value : "text";
      sectionForm.querySelectorAll("[data-show]").forEach(function (el) {
        el.hidden = el.getAttribute("data-show").split(" ").indexOf(layout) === -1;
      });
      sectionForm.querySelectorAll("[data-label-default]").forEach(function (el) {
        el.textContent = el.getAttribute("data-label-" + layout.replace("_", "-")) || el.getAttribute("data-label-default");
      });
    };
    sectionForm.querySelectorAll('input[name="layout"]').forEach(function (radio) {
      radio.addEventListener("change", syncSectionFields);
    });
    syncSectionFields();
  }

  // Menu item form: only show the fields for the chosen link type
  var navForm = document.querySelector("[data-nav-form]");
  if (navForm) {
    var syncLinkFields = function () {
      var checked = navForm.querySelector('input[name="link_type"]:checked');
      var type = checked ? checked.value : "";
      navForm.querySelectorAll("[data-link]").forEach(function (el) {
        el.hidden = el.getAttribute("data-link").split(" ").indexOf(type) === -1;
      });
    };
    navForm.querySelectorAll('input[name="link_type"]').forEach(function (radio) {
      radio.addEventListener("change", syncLinkFields);
    });
    syncLinkFields();
  }

  // Sub-heading rows: add / remove / reorder
  var list = document.querySelector("[data-items]");
  var template = document.getElementById("itemTemplate");
  var addBtn = document.querySelector("[data-add-item]");
  if (!list || !template) return;

  function addRow(focus) {
    var row = template.content.firstElementChild.cloneNode(true);
    list.appendChild(row);
    if (focus) row.querySelector("input").focus();
    return row;
  }

  if (addBtn) {
    addBtn.addEventListener("click", function () {
      addRow(true);
    });
  }

  list.addEventListener("click", function (e) {
    var btn = e.target.closest("button");
    if (!btn) return;
    var row = btn.closest(".items__row");

    if (btn.hasAttribute("data-remove")) {
      if (list.children.length === 1) {
        row.querySelector("input").value = "";
        row.querySelector("input").focus();
        return;
      }
      var next = row.nextElementSibling || row.previousElementSibling;
      row.remove();
      if (next) next.querySelector("input").focus();
    } else if (btn.getAttribute("data-move") === "up" && row.previousElementSibling) {
      list.insertBefore(row, row.previousElementSibling);
      btn.focus();
    } else if (btn.getAttribute("data-move") === "down" && row.nextElementSibling) {
      list.insertBefore(row.nextElementSibling, row);
      btn.focus();
    }
  });

  // Enter in the last sub-heading field adds a new row instead of submitting
  list.addEventListener("keydown", function (e) {
    if (e.key !== "Enter" || e.target.tagName !== "INPUT") return;
    e.preventDefault();
    var row = e.target.closest(".items__row");
    if (row === list.lastElementChild) {
      if (e.target.value.trim() !== "") addRow(true);
    } else {
      row.nextElementSibling.querySelector("input").focus();
    }
  });
})();
