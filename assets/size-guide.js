/* Size guide storefront script. No dependencies, runs after page load. */
(function () {
  if (window.__scg) return;
  window.__scg = 1;
  var NUM = /\d+(?:[.,]\d+)?/g;
  function fmt(n, d) {
    var f = Math.pow(10, d);
    return String(Math.round(n * f) / f);
  }
  function conv(text, kind, unit, imp) {
    if (kind === "w") return imp ? text.replace(NUM, function (m) { return fmt(parseFloat(m.replace(",", ".")) * 2.20462, 0); }) : text;
    if (kind !== "m" || unit === "none") return text;
    if (imp === (unit === "in")) return text;
    return text.replace(NUM, function (m) {
      var v = parseFloat(m.replace(",", "."));
      if (unit === "in") return fmt(v * 2.54, 1);
      return fmt((unit === "mm" ? v / 10 : v) / 2.54, unit === "mm" ? 2 : 1);
    });
  }
  function $$(el, sel) { return Array.prototype.slice.call(el.querySelectorAll(sel)); }

  function place(root) {
    if (root.getAttribute("data-scg") !== "embed") return true;
    if (document.querySelector('.scg[data-scg="block"]')) { root.remove(); return false; }
    var anchor = null, sel = root.getAttribute("data-anchor");
    if (sel) { try { anchor = document.querySelector(sel); } catch (e) { /* invalid selector */ } }
    if (!anchor) {
      var scope = document.querySelector("main") || document;
      var form = scope.querySelector('form[action*="/cart/add"]');
      var btn = form && form.querySelector('[type="submit"], [name="add"]');
      if (btn) {
        anchor = btn;
        while (anchor.parentElement && anchor.parentElement !== form) anchor = anchor.parentElement;
      }
    }
    if (!anchor || !anchor.parentNode) { root.remove(); return false; }
    anchor.parentNode.insertBefore(root, anchor);
    root.classList.add("scg--placed");
    return true;
  }

  function init(root) {
    if (root.__scg || !place(root)) return;
    root.__scg = 1;
    var dlg = root.querySelector("dialog"), btn = root.querySelector(".scg-trigger");
    if (!dlg || !btn) return;
    // The link often sits inside the theme's add-to-cart form. The popup must not: the theme
    // would treat its button and fields as part of that form.
    var old = document.getElementById(dlg.id);
    if (old && old !== dlg && old.parentNode === document.body) old.remove();
    dlg.style.setProperty("--scg-accent", root.style.getPropertyValue("--scg-accent"));
    document.body.appendChild(dlg);
    var unit = dlg.getAttribute("data-unit"), imp = dlg.getAttribute("data-imperial") === "true";
    var track = dlg.getAttribute("data-track"), handle = dlg.getAttribute("data-handle");
    var ready = false;

    function beacon(e) {
      if (!track || !navigator.sendBeacon) return;
      try { navigator.sendBeacon(track + "?h=" + encodeURIComponent(handle) + "&e=" + e); } catch (x) { /* analytics are optional */ }
    }
    function units() {
      $$(dlg, "[data-k=m],[data-k=w]").forEach(function (c) {
        if (c.tagName === "TH" && c.parentNode.parentNode.tagName === "THEAD") return;
        if (c.__o == null) c.__o = c.textContent;
        c.textContent = conv(c.__o, c.getAttribute("data-k"), unit, imp);
      });
      $$(dlg, ".scg-u").forEach(function (u) {
        var m = u.getAttribute("data-metric");
        u.textContent = "(" + (m === "kg" ? (imp ? "lb" : "kg") : imp ? "in" : m) + ")";
      });
      if (ready) fillFind();
      $$(dlg, "[data-scg-unit]").forEach(function (b) {
        b.setAttribute("aria-pressed", String((b.getAttribute("data-scg-unit") === "imperial") === imp));
      });
    }
    function activePanel() {
      return $$(dlg, ".scg-panel").filter(function (p) { return !p.hidden; })[0];
    }
    function colIndex(panel, kind) {
      return $$(panel, "thead th").map(function (th, i) { return th.getAttribute("data-k") === kind ? i : -1; }).filter(function (i) { return i >= 0; });
    }
    // size-system filter
    var sysSel = dlg.querySelector("[data-scg-system]");
    function filter() {
      var v = sysSel ? sysSel.value : "";
      $$(dlg, ".scg-panel").forEach(function (p) {
        var heads = $$(p, "thead th");
        colIndex(p, "s").forEach(function (i) {
          var show = !v || heads[i].textContent.trim() === v;
          $$(p, "tr").forEach(function (tr) { if (tr.children[i]) tr.children[i].hidden = !show; });
        });
      });
    }
    if (sysSel) {
      var seen = {};
      $$(dlg, "thead th[data-k=s]").forEach(function (th) {
        var t = th.textContent.trim();
        if (t && !seen[t]) { seen[t] = 1; var o = document.createElement("option"); o.value = o.textContent = t; sysSel.appendChild(o); }
      });
      if (Object.keys(seen).length > 1) sysSel.parentNode.hidden = false;
      sysSel.addEventListener("change", filter);
    }
    // find my size
    var find = dlg.querySelector("[data-scg-find]");
    function fillFind() {
      if (!find) return;
      var sel = find.querySelector("[data-scg-find-col]"), p = activePanel(), keep = sel.value;
      sel.textContent = "";
      colIndex(p, "m").forEach(function (i) {
        var o = document.createElement("option");
        o.value = i;
        o.textContent = $$(p, "thead th")[i].textContent;
        sel.appendChild(o);
      });
      if (keep) sel.value = keep;
      if (sel.selectedIndex < 0) sel.selectedIndex = 0;
      find.hidden = !sel.options.length;
    }
    // The size to report: first text column, else the visible size-system columns.
    function sizeOf(p, tr) {
      var heads = $$(p, "thead th"), l = colIndex(p, "l");
      if (l.length) return tr.children[l[0]].textContent.trim();
      return colIndex(p, "s").filter(function (i) { return !tr.children[i].hidden; }).map(function (i) {
        return heads[i].textContent.trim() + " " + tr.children[i].textContent.trim();
      }).join(", ") || tr.children[0].textContent.trim();
    }
    // One size up (+1) or down (-1) in the chart. Charts may list the smallest or largest first.
    function neighbour(p, hit, col, step) {
      var rows = $$(p, "tbody tr"), i = rows.indexOf(hit), next = [rows[i - 1], rows[i + 1]];
      function num(tr) {
        var n = tr && tr.children[col] && tr.children[col].textContent.match(NUM);
        return n ? parseFloat(n[0].replace(",", ".")) : NaN;
      }
      return next.filter(function (tr) { return (num(tr) - num(hit)) * step > 0; })[0] || null;
    }
    if (find) {
      var field = find.querySelector("[data-scg-find-val]");
      var search = function (e) {
        // Never submit a form: a theme may listen for that and add the product to the cart.
        e.preventDefault();
        e.stopPropagation();
        var p = activePanel(), col = +find.querySelector("[data-scg-find-col]").value;
        var val = parseFloat(String(field.value).replace(",", "."));
        if (isNaN(val)) { field.focus(); return; }
        var out = find.querySelector(".scg-find-out"), hit = null, near = 1 / 0;
        // How far one number may be from a cell with one number, in the unit on the screen.
        var one = unit === "mm" ? (imp ? 0.03 : 0.7) : 0.5;
        $$(p, "tbody tr").forEach(function (tr) {
          tr.classList.remove("scg-hit");
          var nums = (tr.children[col] ? tr.children[col].textContent : "").match(NUM);
          if (!nums) return;
          var v = nums.map(function (n) { return parseFloat(n.replace(",", ".")); });
          var lo = Math.min.apply(0, v), hi = Math.max.apply(0, v), off = Math.max(lo - val, val - hi, 0);
          if (off <= (v.length === 1 ? one : 0) && off < near) { hit = tr; near = off; }
        });
        var fit = find.getAttribute("data-fit"), other = hit && fit && neighbour(p, hit, col, fit === "s" ? 1 : -1);
        if (other) hit = other;
        if (hit) {
          hit.classList.add("scg-hit");
          hit.scrollIntoView({ block: "nearest" });
          out.textContent = find.getAttribute(other ? "data-fit-ok" : "data-ok").replace("%s", sizeOf(p, hit));
        } else out.textContent = find.getAttribute("data-none");
        if (hit && unit !== "none") {
          var head = $$(p, "thead th")[col];
          // For "Your size here" (your-size.js), in cm.
          var cm = imp ? val * 2.54 : unit === "mm" ? val / 10 : val;
          root.dispatchEvent(new CustomEvent("scg:measure", { detail: { name: head.firstChild.textContent, cm: cm } }));
        }
        beacon("find");
      };
      find.querySelector("button").addEventListener("click", search);
      find.addEventListener("submit", search);
      field.addEventListener("keydown", function (e) { if (e.key === "Enter") search(e); });
    }

    btn.addEventListener("click", function () {
      if (!ready) { units(); filter(); ready = true; fillFind(); }
      if (!dlg.isConnected) document.body.appendChild(dlg);
      if (dlg.showModal) dlg.showModal(); else dlg.setAttribute("open", "");
      beacon("open");
    });
    dlg.addEventListener("click", function (e) {
      if (e.target === dlg || e.target.closest("[data-scg-close]")) dlg.close ? dlg.close() : dlg.removeAttribute("open");
      var u = e.target.closest("[data-scg-unit]");
      if (u) { imp = u.getAttribute("data-scg-unit") === "imperial"; units(); }
      var t = e.target.closest("[data-scg-tab]");
      if (t) select(t);
    });
    function select(t) {
      $$(dlg, "[data-scg-tab]").forEach(function (b) {
        var on = b === t;
        b.setAttribute("aria-selected", String(on));
        b.tabIndex = on ? 0 : -1;
        var p = document.getElementById(b.getAttribute("aria-controls"));
        if (p) p.hidden = !on;
      });
      fillFind();
    }
    dlg.addEventListener("keydown", function (e) {
      var t = e.target.closest && e.target.closest("[data-scg-tab]");
      if (!t || (e.key !== "ArrowRight" && e.key !== "ArrowLeft")) return;
      var tabs = $$(dlg, "[data-scg-tab]"), i = tabs.indexOf(t) + (e.key === "ArrowRight" ? 1 : -1);
      var n = tabs[(i + tabs.length) % tabs.length];
      select(n);
      n.focus();
    });
  }

  function run() { $$(document, ".scg").forEach(init); }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", run); else run();
  // inseamly.js added a size guide to the page.
  document.addEventListener("inseamly:added", run);
})();
