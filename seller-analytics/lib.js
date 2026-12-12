/* tiny chart helpers (no deps) */
(function () {
  const NS = "http://www.w3.org/2000/svg";

  function scale(data, w, h, opt = {}) {
    const padT = opt.padT ?? 0, padB = opt.padB ?? 0;
    const min = opt.min ?? Math.min(...data);
    const max = opt.max ?? Math.max(...data);
    const span = max - min || 1;
    const n = data.length;
    return data.map((v, i) => [
      (i / (n - 1)) * w,
      padT + (1 - (v - min) / span) * (h - padT - padB),
    ]);
  }

  function smoothPath(pts, tension = 1) {
    if (pts.length < 2) return "";
    let d = `M ${pts[0][0].toFixed(2)} ${pts[0][1].toFixed(2)}`;
    for (let i = 0; i < pts.length - 1; i++) {
      const p0 = pts[i - 1] || pts[i];
      const p1 = pts[i];
      const p2 = pts[i + 1];
      const p3 = pts[i + 2] || p2;
      const c1x = p1[0] + ((p2[0] - p0[0]) / 6) * tension;
      const c1y = p1[1] + ((p2[1] - p0[1]) / 6) * tension;
      const c2x = p2[0] - ((p3[0] - p1[0]) / 6) * tension;
      const c2y = p2[1] - ((p3[1] - p1[1]) / 6) * tension;
      d += ` C ${c1x.toFixed(2)} ${c1y.toFixed(2)}, ${c2x.toFixed(2)} ${c2y.toFixed(2)}, ${p2[0].toFixed(2)} ${p2[1].toFixed(2)}`;
    }
    return d;
  }

  function areaPath(pts, h, tension = 1) {
    const d = smoothPath(pts, tension);
    const last = pts[pts.length - 1];
    const first = pts[0];
    return `${d} L ${last[0].toFixed(2)} ${h} L ${first[0].toFixed(2)} ${h} Z`;
  }

  function el(tag, attrs = {}) {
    const n = document.createElementNS(NS, tag);
    for (const k in attrs) n.setAttribute(k, attrs[k]);
    return n;
  }

  /* draw an area+line chart into an <svg> element */
  function areaChart(svg, data, opt = {}) {
    const w = +svg.getAttribute("width") || svg.clientWidth;
    const h = +svg.getAttribute("height") || svg.clientHeight;
    const svgEl = svg;
    svgEl.innerHTML = "";
    const padT = opt.padT ?? 10, padB = opt.padB ?? 10;
    const pts = scale(data, w - 2, h, { min: opt.min, max: opt.max, padT, padB });
    const shifted = pts.map(([x, y]) => [x + 1, y]);

    const id = opt.id || "g" + Math.random().toString(36).slice(2, 8);
    if (opt.fill) {
      const defs = el("defs");
      const grad = el("linearGradient", { id, x1: 0, y1: 0, x2: 0, y2: 1 });
      grad.appendChild(el("stop", { offset: "0%", "stop-color": opt.fill, "stop-opacity": opt.fillTop ?? 0.18 }));
      grad.appendChild(el("stop", { offset: "100%", "stop-color": opt.fill, "stop-opacity": 0 }));
      defs.appendChild(grad);
      svgEl.appendChild(defs);
      svgEl.appendChild(el("path", { d: areaPath(shifted, h, opt.tension ?? 1), fill: `url(#${id})` }));
    }
    if (opt.grid) {
      const g = el("g", { stroke: "#eeece6", "stroke-width": 1 });
      for (let i = 1; i < opt.grid; i++) {
        const y = (h / opt.grid) * i;
        g.appendChild(el("line", { x1: 0, y1: y, x2: w, y2: y }));
      }
      svgEl.appendChild(g);
    }
    svgEl.appendChild(
      el("path", {
        d: smoothPath(shifted, opt.tension ?? 1),
        fill: "none",
        stroke: opt.stroke || "#4f46e5",
        "stroke-width": opt.width || 2,
        "stroke-linecap": "round",
        "stroke-linejoin": "round",
      })
    );
    if (opt.dots) {
      pts.forEach(([x, y], i) => {
        if (i % opt.dots === 0 || i === pts.length - 1) {
          svgEl.appendChild(el("circle", { cx: x + 1, cy: y, r: 2.4, fill: "#fff", stroke: opt.stroke, "stroke-width": 1.6 }));
        }
      });
    }
    return { pts: shifted, w, h };
  }

  /* segments: [{value, color}] */
  function donutChart(svg, segments, opt = {}) {
    const size = opt.size || 120;
    const sw = opt.stroke || 14;
    const r = (size - sw) / 2 - 1;
    const c = size / 2;
    const total = segments.reduce((s, x) => s + x.value, 0);
    const gap = opt.gap ?? 2.5; // degrees
    let angle = -90;
    svg.innerHTML = "";
    const circ = 2 * Math.PI * r;
    segments.forEach((s) => {
      const sweep = (s.value / total) * 360 - gap;
      const dash = (sweep / 360) * circ;
      const circle = el("circle", {
        cx: c, cy: c, r,
        fill: "none",
        stroke: s.color,
        "stroke-width": sw,
        "stroke-dasharray": `${dash.toFixed(2)} ${(circ - dash).toFixed(2)}`,
        "stroke-dashoffset": 0,
        transform: `rotate(${angle + gap / 2} ${c} ${c})`,
        "stroke-linecap": "butt",
      });
      svg.appendChild(circle);
      angle += (s.value / total) * 360;
    });
    return { r, c };
  }

  window.Chart = { scale, smoothPath, areaPath, areaChart, donutChart, el };
})();
