(function () {
  "use strict";

  var title = document.getElementById("svcTitle");
  var sub = document.getElementById("svcSub");
  var cards = document.getElementById("svcCards");
  var includes = document.getElementById("svcIncludes");
  if (!title) return;

  /* Split the body text into characters, same as the About Us subtitle. */
  var chars = [];
  if (sub) {
    var raw = sub.textContent || "";
    sub.textContent = "";
    for (var i = 0; i < raw.length; i++) {
      var sp = document.createElement("span");
      sp.className = "ch";
      sp.textContent = raw.charAt(i);
      sub.appendChild(sp);
      chars.push(sp);
    }
  }

  var clamp = function (v) { return Math.max(0, Math.min(1, v)); };
  var ease = function (v) { return 1 - Math.pow(1 - v, 3); };

  /*
   * Same formulas as the About Us animation:
   * - p goes from 0 to 1
   * - title: 3D fly-in from the right with rotate, skew, blur and scale
   * - body: characters sweep from opacity .15 to 1
   * - cards: rise from 40px
   * On a service page the same timeline plays on page load.
   */
  function apply(p) {
    var e = ease(p);
    var inv = 1 - e;

    title.style.opacity = clamp(p * 1.25).toFixed(3);
    title.style.filter = "blur(" + (inv * 8).toFixed(1) + "px)";
    title.style.transform =
      "perspective(1000px) translate3d(" + (inv * 120).toFixed(2) + "vw," +
      (-inv * 40).toFixed(1) + "px," + (-inv * 420).toFixed(1) + "px) " +
      "rotateY(" + (-inv * 58).toFixed(1) + "deg) " +
      "rotateZ(" + (-inv * 14).toFixed(1) + "deg) " +
      "skewX(" + (-inv * 18).toFixed(1) + "deg) " +
      "scale(" + (0.55 + 0.45 * e).toFixed(3) + ")";

    var p2 = clamp((p - 0.25) / 0.72);
    var len = chars.length || 1;
    var sweep = p2 * (len + 6);
    for (var i = 0; i < len; i++) {
      var o = 0.15 + 0.85 * clamp((sweep - i) / 6);
      chars[i].style.opacity = o.toFixed(3);
    }

    var p3 = clamp((p - 0.5) / 0.45);
    var e3 = ease(p3);
    if (cards) {
      cards.style.opacity = p3.toFixed(3);
      cards.style.transform = "translateY(" + (40 * (1 - e3)).toFixed(1) + "px)";
    }

    if (includes) {
      var p4 = clamp((p - 0.72) / 0.28);
      var e4 = ease(p4);
      includes.style.opacity = p4.toFixed(3);
      includes.style.transform = "translateY(" + (26 * (1 - e4)).toFixed(1) + "px)";
    }
  }

  var duration = 1700;
  var start = null;

  function tick(ts) {
    if (start === null) start = ts;
    var p = clamp((ts - start) / duration);
    apply(p);
    if (p < 1) requestAnimationFrame(tick);
  }

  apply(0);
  requestAnimationFrame(tick);
})();
