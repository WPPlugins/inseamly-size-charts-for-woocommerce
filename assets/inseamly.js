/* Inseamly: puts the product's size guide into the box the plugin printed. */
(function () {
  "use strict";
  function start() {
    var box = document.querySelector(".inseamly-box[data-here]") || document.querySelector(".inseamly-box");
    if (!box || box.getAttribute("data-done") || !window.fetch) return;
    box.setAttribute("data-done", "1");
    var m = /[-_]([A-Za-z]{2})$/.exec(navigator.language || "");
    fetch(box.getAttribute("data-url") + "&cc=" + (m ? m[1].toUpperCase() : ""))
      .then(function (r) { return r.status === 200 ? r.text() : ""; })
      .then(function (html) {
        if (!html) return; // no chart for this product
        var t = document.createElement("div");
        t.innerHTML = html;
        var root = t.firstElementChild;
        if (!root) return;
        // The place set in Inseamly's storefront settings, if any.
        var sel = root.getAttribute("data-anchor"), anchor = null;
        if (sel && !box.hasAttribute("data-here")) {
          try { anchor = document.querySelector(sel); } catch (e) { /* invalid selector */ }
        }
        if (anchor && anchor.parentNode) anchor.parentNode.insertBefore(root, anchor);
        else box.appendChild(root);
        document.dispatchEvent(new CustomEvent("inseamly:added"));
      })["catch"](function () { /* the size guide is optional */ });
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start);
  else start();
})();
