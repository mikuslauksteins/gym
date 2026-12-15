/**
 * The equipment drawings. Each one is a flat side view at true proportions that
 * shows the number that is set: plates on the bar, the pin in the stack, the
 * level on the display. They return SVG markup built from numbers only.
 *
 * Modes: "big" is the stage of the open exercise, "row" a small picture in a
 * list, "shelf" a whole piece of equipment in an opened locker.
 */
import limits from '../equipment.json';

export const KINDS = Object.keys(limits);
export const fieldsOf = kind => limits[kind].fields;
export const typeOf = kind => limits[kind].type;
export const startOf = kind => limits[kind].start;
/** The number a drawing shows: the level for cardio, otherwise the weight */
export const shown = (kind, set) => set[typeOf(kind) === 'cardio' ? 'level' : 'weight'] ?? 0;

let num = String;

const C = {frame:'#4B3B8F', part:'#6555AE', steel:'#BDB9DD', pale:'#F7F5FF', rubber:'#231A4D'};
/* plate: diameter, thickness, color, light lettering */
const P = {
  25:[450,64,'#C93A36',1], 20:[450,54,'#1F5FBF',1], 15:[450,42,'#F3BD2B',0], 10:[450,34,'#2F8A4F',1],
  5:[228,26,'#F7F5FF',0], 2.5:[190,19,'#C93A36',1], 1.25:[160,15,'#BDB9DD',0],
  .5:[135,12,'#F7F5FF',0], .25:[112,10,'#BDB9DD',0]
};
export const split = kg => { const out = []; for (const p of [25,20,15,10,5,2.5,1.25,.5,.25]) while (kg >= p - .001) { out.push(p); kg -= p; } return out; };
export const grouped = (ps, num) => [...new Set(ps)].map(p => { const n = ps.filter(x => x === p).length; return n > 1 ? `${n} × ${num(p)}` : num(p); }).join(' + ') + ' kg';
const box = (x, y, w, h, fill, rx = 0) => `<rect class="o" x="${x}" y="${y}" width="${w}" height="${h}" rx="${rx}" fill="${fill}"/>`;
const disc = (x, y, r, fill) => `<circle class="o" cx="${x}" cy="${y}" r="${r}" fill="${fill}"/>`;
const ring = (x, y, r) => `<circle class="l thin" cx="${x}" cy="${y}" r="${r}"/>`;
const shape = (d, fill) => `<path class="o" d="${d}" fill="${fill}"/>`;
const wire = (d, c = '') => `<path class="l ${c}" d="${d}"/>`;
const txt = (x, y, s, size, c = '', a = 'middle') => `<text x="${x}" y="${y}" font-size="${size}" text-anchor="${a}" class="${c}">${s}</text>`;
/* A tube of width w along a path with rounded bends, as one outlined shape */
function tube(pts, w, fill, bend = 0) {
  let q = [pts[0]];
  const len = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1]), at = (a, b, f) => [a[0] + (b[0] - a[0]) * f, a[1] + (b[1] - a[1]) * f];
  for (let i = 1; i < pts.length - 1; i++) {
    const [a, b, c] = [pts[i - 1], pts[i], pts[i + 1]];
    if (!bend) { q.push(b); continue; }
    const s = at(b, a, Math.min(bend, len(a, b) / 2) / len(a, b)), e = at(b, c, Math.min(bend, len(b, c) / 2) / len(b, c));
    for (let n = 0; n <= 10; n++) { const f = n / 10; q.push(at(at(s, b, f), at(b, e, f), f)); }
  }
  q.push(pts.at(-1));
  q = q.filter((p, i) => !i || len(p, q[i - 1]) > .01);
  const L = [], Rr = [], u = (m, n) => { const d = len(m, n) || 1; return [(n[0] - m[0]) / d, (n[1] - m[1]) / d]; };
  q.forEach((p, i) => {
    const d1 = i ? u(q[i - 1], p) : u(p, q[1]), d2 = i < q.length - 1 ? u(p, q[i + 1]) : d1;
    let nx = -(d1[1] + d2[1]), ny = d1[0] + d2[0]; const m = Math.hypot(nx, ny); nx /= m; ny /= m;
    const k = w / 2 / (nx * -d1[1] + ny * d1[0]);
    L.push([p[0] + nx * k, p[1] + ny * k]); Rr.push([p[0] - nx * k, p[1] - ny * k]);
  });
  return shape('M' + [...L, ...Rr.reverse()].map(p => p.map(n => n.toFixed(1)).join(' ')).join('L') + 'Z', fill);
}
/* A plate seen face on, standing or hanging */
function face(p, cx, cy, s, hub = true, tx = 0, ty = -.56, label = true) {
  const [d, , fill, on] = P[p], r = d / 2 * s, big = p >= 10, f = big ? r * .36 : r * .5;
  return disc(cx, cy, r, fill) + ring(cx, cy, r * .86) + (big ? ring(cx, cy, r * .4) : '') + (hub ? disc(cx, cy, Math.max(25 * s, 4), C.pale) : '')
    + (label ? txt(cx + r * tx, cy + r * ty + f * .3, num(p), f, (on ? 'on ' : '') + 'mid') : '');
}

let before = null;
function plates(ps, animate) {
  let x = 1, g = '', ly = null; const small = [];
  ps.forEach((p, i) => {
    const [d, w, fill, on] = P[p];
    g += `<g${animate && before && before[i] !== p ? ' class="slide"' : ''}>` + box(x, -d / 2, w, d, fill, Math.min(9, w / 3));
    if (p >= 10) g += wire(`M${x} -196h${w}M${x} 196h${w}`, 'thin') + txt(x + w / 2, 9, p, p === 10 ? 25 : 32, (on ? 'on ' : '') + 'far');
    else small.push({p, x:x + w, y:8 - d / 2});
    g += '</g>'; x += w + 1;
  });
  for (const s of small.reverse()) {
    ly = ly === null ? s.y + 4 : Math.min(s.y, ly - 34);
    g += `<g class="far">${wire(`M${s.x - 5} ${s.y}L${x + 12} ${ly}H${x + 26}`, 'thin')}${txt(x + 32, ly + 9, num(s.p), 31, '', 'start')}</g>`;
  }
  return [g, x];
}
const barEnd = (ps, animate) => {
  const [g, x] = plates(ps, animate);
  return [box(0, -25, animate ? 900 : 415, 50, C.steel, 3) + box(-40, -24, 14, 48, C.steel) + box(-28, -39, 28, 78, C.pale, 4) + g, x];
};
const shaft = x => box(x, -14, -28 - x, 28, C.pale) + `<rect x="${x}" y="-13" width="${-212 - x}" height="26" fill="url(#kn)"/><rect x="-200" y="-13" width="136" height="26" fill="url(#kn)"/>` + wire('M-208 -14v28M-200 -14v28M-64 -14v28', 'thin');

/* One plate in the stack is 5 kg, or 10 kg on a heavy machine */
export const stackStep = kg => kg > 150 ? 10 : 5;
const wider = kg => num(kg).length > 2 ? (num(kg).length - 2) * 20 : 0;

/* The weight stack in its frame, with the selector pin at the set weight */
function tower(kg, least, tx) {
  const step = stackStep(kg), n = Math.max(least, Math.ceil(kg / step)), ph = Math.min(17, 355 / n), up = 34;
  const k = Math.min(n, Math.max(1, Math.floor(kg / step))), sx = tx + 62, base = -28;
  const rest = i => base - (n - i + 1) * ph, y = i => rest(i) - (i <= k ? up : 0), topY = y(1);
  let g = box(tx - 4, -14, 132, 14, C.rubber, 2) + box(tx + 8, -468, 108, 454, C.pale);
  g += box(tx + 24, -462, 6, 448, C.steel) + box(tx + 94, -462, 6, 448, C.steel);
  g += box(sx - 4, topY - 6, 8, rest(k + 1) - topY + (k < n ? 10 : 6), C.steel);
  for (let i = 1; i <= n; i++) {
    const on = i <= k;
    g += box(tx + 18, y(i), 88, ph, on ? C.frame : C.steel, 2) + txt(sx, y(i) + ph * .8, i * step, ph * .9, (on ? 'on ' : '') + 'far fine');
  }
  g += box(sx - 12, topY - 12, 24, 12, C.rubber, 2);
  g += box(tx + 30, base, 12, 14, C.rubber, 2) + box(tx + 82, base, 12, 14, C.rubber, 2);
  g += box(tx, -470, 14, 458, C.frame) + box(tx + 110, -470, 14, 458, C.frame);
  const yy = y(k) + ph / 2;
  g += box(tx + 98, yy - 3.5, 36, 7, C.pale, 2) + disc(tx + 138, yy, 10, C.rubber);
  g += `<g class="far">${txt(tx + 155, yy + 13, num(kg), 42, '', 'start')}</g>`;
  return {g, topY};
}

const DRAW = {
  bar(kg, mode) {
    const ps = split(Math.max(0, (kg - 20) / 2));
    if (mode === 'shelf') {
      const [g, x] = barEnd(ps), half = Math.max(1085, 675 + x), hp = Math.max(80, ...ps.map(p => P[p][0])) / 2;
      return {vb:[-half, -hp, half * 2, hp * 2], g:`<g transform="translate(-655 0) scale(-1 1)">${g}</g>` + box(-627, -14, 1254, 28, C.pale)
        + `<rect x="-590" y="-13" width="1180" height="26" fill="url(#kn)"/><g transform="translate(655 0)">${g}</g>`};
    }
    const [g, x] = barEnd(ps, mode === 'big');
    if (mode === 'big') before = ps;
    return {vb: mode === 'row' ? [-290, -226, 470, 452] : [-50, -226, Math.max(385, x + (ps.some(p => p < 10) ? 170 : 60)), 452], g: shaft(-2400) + g, x};
  },
  pair(kg) {
    const big = Math.min(kg, 56), h = 92 + big * 2.1, L = 56 + big * 1.25, grip = 128, w = L * 2 + grip, cx = 205, x0 = cx - w / 2;
    const bell = y => {
      const c = y - h / 2 - 8, hd = (x, out) => box(out < 0 ? x - 9 : x + L - 1, c - h * .27, 10, h * .54, C.steel, 3) + box(x, c - h / 2, L, h, C.rubber, 13)
        + `<path d="M${out < 0 ? x + L - 12 : x + 12} ${c - h / 2 + 3}v${h - 6}" stroke="#8B7DCB" stroke-width="1.5" vector-effect="non-scaling-stroke"/>`
        + txt(x + L / 2 + out * 4, c + h * .13, num(kg), Math.min(h * .4, L * (String(kg).length > 2 ? .46 : .72)), 'on');
      const sad = x => box(x + 8, y - 8, L - 16, 8, C.steel, 2);
      return box(x0 + L - 4, c - 16, grip + 8, 32, C.pale) + `<rect x="${x0 + L + 16}" y="${c - 15}" width="${grip - 32}" height="30" fill="url(#kn)"/>`
        + box(x0 + L - 1, c - 25, 13, 50, C.steel, 2) + box(x0 + L + grip - 12, c - 25, 13, 50, C.steel, 2)
        + sad(x0) + sad(x0 + L + grip) + hd(x0, -1) + hd(x0 + L + grip, 1);
    };
    const gap = 222, low = -62, tall = -low + gap + 30 + Math.max(h, 134);
    return {vb:[-14, -tall, 474, tall], g:
      box(414, low - gap - 46, 26, -low + gap + 34, C.frame, 2) + box(10, -18, 440, 18, C.frame, 3)
      + [low, low - gap].map(y => (y === low ? '' : shape(`M414 ${y + 16}V${y + 58}L360 ${y + 16}Z`, C.part)) + box(0, y, 416, 18, C.frame, 2) + bell(y)).join('')};
  },
  cable(kg, n, lat, mode) {
    const tx = lat ? 148 : 112, sx = tx + 62;
    const { g: stack, topY } = tower(kg, n, tx);
    let g = stack;
    /* cable, pulleys, top beam */
    const hand = lat ? -372 : -300, py = -442;
    g += wire(`M${sx} ${topY - 12}V${py}A16 16 0 0 0 ${sx - 16} ${py - 16}H16A16 16 0 0 0 0 ${py}V${hand}`);
    g += shape(`M${tx} -466H${tx - 44}L${tx} -418Z`, C.part);
    g += box(-28, -488, tx + 160, 22, C.frame, 3);
    for (const px of [16, sx - 16]) g += disc(px, py, 15, C.pale) + ring(px, py, 10) + box(px - 5, -470, 10, 32, C.part, 3) + disc(px, py, 3.5, C.rubber);
    /* attachment */
    g += disc(0, hand - 8, 8, C.rubber) + box(-5, hand, 10, 16, C.steel, 4);
    if (lat) {
      const b = hand + 24;
      g += tube([[-126, b + 34], [-84, b], [84, b], [126, b + 34]], 12, C.steel, 22);
      g += tube([[-128, b + 35.5], [-96, b + 10]], 17, C.rubber) + tube([[128, b + 35.5], [96, b + 10]], 17, C.rubber) + box(-9, b - 12, 18, 18, C.steel, 3);
      g += box(-64, -12, 128, 12, C.frame, 3) + box(-9, -84, 18, 74, C.frame) + box(-4, -152, 8, 60, C.steel) + box(-66, -146, 132, 8, C.steel, 3)
        + box(-66, -154, 54, 24, C.rubber, 11) + box(12, -154, 54, 24, C.rubber, 11) + box(-44, -102, 88, 20, C.rubber, 8);
    } else {
      const b = hand + 20, rope = s => { const p = tube([[0, b], [s * 12, b + 34], [s * 34, b + 128]], 15, C.pale, 30);
        return p + p.replace(/fill="[^"]*"/, 'fill="url(#br)"') + tube([[s * 32.5, b + 122], [s * 37, b + 142]], 25, C.rubber); };
      g += rope(-1) + rope(1) + box(-11, b - 8, 22, 15, C.steel, 4);
    }
    return {vb: [lat ? -138 : -60, -490, tx + (mode === 'big' ? 203 + wider(kg) : 152) + (lat ? 138 : 60), 490], g};
  },
  rope(kg, mode) { return DRAW.cable(kg, 12, false, mode); },
  lat(kg, mode) { return DRAW.cable(kg, 16, true, mode); },
  floor(kg, mode) {
    const ps = kg ? split(kg) : [], s = .62, W = 420, far = mode === 'big' ? 0 : mode === 'row' ? 24 : 110;
    let g = '', x = W - 30, right = W;
    const grip = x => tube([[x, -16], [x + 16, -112], [x + 144, -112], [x + 160, -16]], 16, C.frame, 34) + box(x + 36, -128, 88, 32, C.rubber, 14)
      + box(x - 19, -28, 40, 14, C.rubber, 4) + box(x + 139, -28, 40, 14, C.rubber, 4);
    ps.forEach((p, i) => { const r = P[p][0] / 2 * s, cx = i ? x + r * .9 : x + r + 14; g += face(p, cx, -14 - r, s); x = cx + r * .55; right = Math.max(right, cx + r + 14); });
    const h = Math.max(150, ...ps.map(p => P[p][0] * s + 24));
    return {vb:[-14 - far, -h - far * .3, right + 28 + far * 2, h + far * .3], g: g + box(-6, -14, right + 12, 14, C.part, 5) + grip(22) + grip(240)};
  },
  rig(kg) {
    const ps = kg ? split(kg) : [];
    const post = x => box(x, -470, 34, 470, C.frame) + Array.from({length:11}, (_, i) => `<circle cx="${x + 17}" cy="${-402 + i * 37}" r="5.5" fill="#DDDDF4"/>`).join('');
    let g = post(0) + post(426) + box(-10, -490, 480, 32, C.frame, 3);
    g += shape('M34 -458H78L34 -414Z', C.part) + shape('M426 -458H382L426 -414Z', C.part);
    g += box(142, -460, 14, 60, C.part) + box(304, -460, 14, 60, C.part);
    g += tube([[66, -352], [112, -396], [348, -396], [394, -352]], 17, C.steel, 26);
    g += tube([[62, -348], [96, -381]], 25, C.rubber) + tube([[398, -348], [364, -381]], 25, C.rubber) + box(168, -407, 46, 22, C.rubber, 9) + box(246, -407, 46, 22, C.rubber, 9);
    if (ps.length) {
      const s = .5, cy = -196;
      g += ps.map((p, i) => face(p, 230 + i * 16, cy + i * 10, s, false, 0, .66)).reverse().join('');
      g += box(222, -410, 16, 28, C.rubber, 6) + Array.from({length:9}, (_, i) => `<ellipse class="l" cx="230" cy="${-374 + i * 20.5}" rx="${i % 2 ? 2.5 : 6}" ry="12"/>`).join('') + disc(230, cy, 12, C.steel);
    }
    return {vb:[-14, -492, 488, 492], g};
  },
  bike(lv) {
    const wx = 118, wy = -122, bx = 262, by = -112, gap = (20 - lv) * .6;
    let g = box(44, -14, 112, 14, C.rubber, 5) + box(330, -14, 112, 14, C.rubber, 5);
    g += tube([[78, -24], [408, -24]], 20, C.frame);
    /* far pedal */
    g += tube([[bx, by], [bx - 32, by - 52]], 12, C.steel) + box(bx - 58, by - 62, 52, 13, C.rubber, 4);
    /* frame */
    g += tube([[wx, wy], [178, -330]], 24, C.frame) + tube([[100, -28], [wx, wy]], 20, C.frame);
    g += tube([[164, -280], [bx, by]], 30, C.frame) + tube([[bx - 4, by + 6], [372, -28]], 28, C.frame);
    g += tube([[316, -318], [326, -372]], 15, C.steel) + tube([[bx, by], [318, -326]], 28, C.frame) + disc(331, -318, 8, C.rubber);
    /* flywheel */
    g += disc(wx, wy, 96, C.steel) + ring(wx, wy, 82) + ring(wx, wy, 50);
    for (let i = 0; i < 6; i++) { const a = i * Math.PI / 3 + .3; g += disc(+(wx + 66 * Math.cos(a)).toFixed(1), +(wy + 66 * Math.sin(a)).toFixed(1), 8, '#DDDDF4'); }
    /* magnet shoe, closer to the wheel at a higher level */
    const r1 = 98 + gap, r2 = r1 + 18, arc = (r, a) => [(wx + r * Math.cos(a)).toFixed(1), (wy + r * Math.sin(a)).toFixed(1)].join(' ');
    g += shape(`M${arc(r1, -2.75)}A${r1} ${r1} 0 0 1 ${arc(r1, -1.75)}L${arc(r2, -1.75)}A${r2} ${r2} 0 0 0 ${arc(r2, -2.75)}Z`, C.part);
    /* belt cover and crank */
    g += shape(`M${wx} ${wy - 34}L${bx} ${by - 25}A25 25 0 0 1 ${bx} ${by + 25}L${wx} ${wy + 34}A34 34 0 0 1 ${wx} ${wy - 34}Z`, C.pale) + disc(wx, wy, 12, C.steel);
    g += tube([[bx, by], [bx + 32, by + 52]], 13, C.steel) + disc(bx, by, 14, C.steel) + disc(bx, by, 5, C.rubber) + box(bx + 6, by + 48, 54, 14, C.rubber, 4);
    /* saddle */
    g += shape('M252 -384q4 -9 22 -8l52 1q22 -11 46 -13q17 0 18 14q0 16 -22 18q-32 5 -60 0q-22 -2 -46 -3q-12 -1 -10 -9z', C.rubber);
    /* handlebar and display */
    g += tube([[176, -322], [190, -384]], 16, C.steel) + tube([[208, -386], [142, -386], [112, -420], [92, -420]], 17, C.rubber, 22);
    g += tube([[186, -388], [192, -412]], 12, C.steel);
    g += box(138, -490, 108, 80, C.frame, 10) + box(147, -481, 90, 62, C.pale, 4) + txt(192, -432, num(lv), 60, 'mid');
    return {vb:[0, -492, 450, 492], g};
  },
  run(inc) {
    const px = 452, py = -46, a = Math.atan(inc / 100), deg = a * 180 / Math.PI, front = py - (px - 84) * Math.sin(a);
    let g = box(64, -18, 392, 12, C.frame, 2) + box(70, -8, 46, 8, C.rubber, 2) + box(404, -8, 46, 8, C.rubber, 2);
    g += box(78, front, 14, -14 - front, C.steel, 2);
    g += `<g transform="rotate(${deg.toFixed(3)} ${px} ${py})">` + box(40, -60, 420, 30, C.rubber, 15) + disc(445, -45, 9, C.steel)
      + box(96, -56, 338, 17, C.part, 3) + shape('M14 -32V-58Q16 -84 44 -86L92 -88Q112 -86 124 -62L128 -32Z', C.pale) + wire('M34 -62h52M34 -52h52', 'thin') + '</g>';
    g += tube([[96, -14], [84, -330]], 26, C.frame);
    g += tube([[88, -226], [214, -226], [236, -196]], 18, C.rubber, 24);
    g += box(52, -420, 148, 96, C.frame, 10) + box(62, -410, 128, 76, C.pale, 4) + txt(126, -356, `${num(inc)} %`, String(num(inc)).length > 3 ? 36 : 50, 'mid');
    return {vb:[4, -424, 470, 424], g};
  },
  erg(lv) {
    const fx = 92, fy = -124;
    let g = tube([[146, -78], [70, -8]], 18, C.frame) + box(44, -12, 62, 12, C.rubber, 4);
    g += tube([[446, -84], [466, -10]], 18, C.frame) + box(432, -12, 68, 12, C.rubber, 4);
    g += box(128, -100, 366, 18, C.steel, 3) + box(486, -106, 12, 30, C.rubber, 3);
    g += tube([[104, -186], [132, -244], [176, -256]], 12, C.frame, 18) + box(160, -304, 78, 62, C.frame, 8) + box(168, -296, 62, 46, C.pale, 3) + txt(199, -258, num(lv), 46, 'mid');
    g += wire(`M${fx + 30} -150H232`) + box(226, -164, 13, 28, C.rubber, 6);
    g += disc(fx, fy, 84, C.part) + ring(fx, fy, 74);
    for (let i = 0; i < 12; i++) { const a = i * Math.PI / 6, c = Math.cos(a), s = Math.sin(a); g += wire(`M${(fx + 28 * c).toFixed(1)} ${(fy + 28 * s).toFixed(1)}L${(fx + 66 * c).toFixed(1)} ${(fy + 66 * s).toFixed(1)}`, 'thin'); }
    g += disc(fx, fy, 24, C.pale);
    const d = (-150 - lv * 11) * Math.PI / 180;
    g += tube([[fx + 62 * Math.cos(d), fy + 62 * Math.sin(d)], [fx + 96 * Math.cos(d), fy + 96 * Math.sin(d)]], 11, C.pale) + disc(fx, fy, 8, C.rubber);
    g += tube([[196, -92], [172, -158]], 12, C.rubber) + box(176, -134, 40, 9, C.steel, 3);
    g += disc(318, -102, 7, C.rubber) + disc(366, -102, 7, C.rubber) + box(306, -116, 72, 10, C.steel, 2) + shape('M298 -118q0 -16 18 -16h44q20 -4 26 2q4 14 -10 14z', C.rubber);
    return {vb:[2, -308, 500, 308], g};
  },
  press(kg) {
    const ps = split(kg / 2), slope = -42 * Math.PI / 180;
    let g = box(10, -16, 470, 16, C.frame, 3) + tube([[436, -300], [436, -14]], 24, C.frame) + tube([[210, -84], [210, -14]], 18, C.frame) + tube([[54, -140], [54, -14]], 18, C.frame) + tube([[432, -120], [300, -14]], 14, C.part);
    /* back rest and seat */
    g += tube([[30, -182], [162, -50]], 12, C.steel) + tube([[26, -204], [150, -80]], 30, C.rubber) + tube([[144, -70], [196, -92]], 26, C.rubber) + tube([[150, -46], [190, -62]], 10, C.steel);
    /* rails, sled and plates along the slope */
    g += '<g transform="translate(168 -62) rotate(-42)">' + box(24, 10, 366, 10, C.steel, 2) + box(24, 34, 366, 10, C.steel, 2) + box(376, 2, 16, 50, C.frame, 2)
      + box(150, -14, 178, 34, C.part, 4) + box(134, -104, 20, 158, C.frame, 4) + box(122, -100, 13, 150, C.rubber, 3) + shape('M154 -82L232 -14H154Z', C.part) + '</g>';
    const at = u => [168 + u * Math.cos(slope) - 3 * Math.sin(slope), -62 + u * Math.sin(slope) + 3 * Math.cos(slope)].map(n => +n.toFixed(1));
    const gap = ps.length > 1 ? Math.min(44, 120 / (ps.length - 1)) : 0, s0 = 252 - gap * (ps.length - 1) / 2;
    if (!ps.length) g += disc(...at(252), 9, C.steel);
    ps.forEach((p, i) => { g += face(p, ...at(s0 + i * gap), .29, true, -.5, .46, gap > 24 || i === ps.length - 1); });
    return {vb:[2, -336, 486, 336], g};
  },
  machine(kg, mode) {
    const tx = 216, sx = tx + 62, {g: stack, topY} = tower(kg, 16, tx), py = -442;
    let g = box(-6, -18, 226, 18, C.frame, 3) + stack;
    /* cable from the stack over the top beam to the lever */
    g += wire(`M${sx} ${topY - 12}V${py}A16 16 0 0 0 ${sx - 16} ${py - 16}H152A16 16 0 0 0 136 ${py}V-372`);
    g += shape(`M${tx} -466H${tx - 40}L${tx} -422Z`, C.part) + box(96, -488, tx + 36, 22, C.frame, 3);
    for (const px of [152, sx - 16]) g += disc(px, py, 15, C.pale) + ring(px, py, 10) + box(px - 5, -470, 10, 32, C.part, 3) + disc(px, py, 3.5, C.rubber);
    /* upright, back rest and seat */
    g += box(168, -440, 20, 424, C.frame) + tube([[70, -18], [70, -112]], 20, C.frame) + box(60, -122, 116, 12, C.steel, 3);
    g += box(148, -320, 26, 176, C.rubber, 11) + box(38, -146, 124, 26, C.rubber, 11);
    /* lever with its handle */
    g += tube([[178, -366], [66, -366], [44, -250]], 18, C.part, 34) + disc(178, -366, 13, C.steel) + disc(178, -366, 4, C.rubber) + disc(136, -366, 7, C.rubber);
    g += tube([[46, -262], [38, -214]], 25, C.rubber) + tube([[44, -250], [4, -242]], 17, C.rubber);
    return {vb: [-14, -490, tx + (mode === 'big' ? 217 + wider(kg) : 166), 490], g};
  },
  mat(kg, mode) {
    const ps = kg ? split(kg) : [], s = .62, W = 400, far = mode === 'big' ? 0 : mode === 'row' ? 24 : 110;
    let g = box(40, -16, W - 40, 16, C.part, 7) + disc(44, -46, 46, C.part);
    g += wire('M44 -46m-34 0a34 34 0 1 1 34 34M44 -46m-22 0a22 22 0 1 1 22 22M44 -46m-10 0a10 10 0 1 1 10 10', 'thin');
    let x = W - 20, right = W;
    ps.forEach((p, i) => { const r = P[p][0] / 2 * s, cx = i ? x + r * .9 : x - r; g += face(p, cx, -16 - r, s); x = cx + r * .55; right = Math.max(right, cx + r + 14); });
    const h = Math.max(150, ...ps.map(p => P[p][0] * s + 30));
    return {vb: [-14 - far, -h - far * .3, right + 28 + far * 2, h + far * .3], g};
  },
  ell(lv) {
    let g = box(30, -14, 108, 14, C.rubber, 5) + box(398, -14, 92, 14, C.rubber, 5) + tube([[70, -24], [460, -24]], 20, C.frame);
    /* far pedal bar and handle */
    g += tube([[84, -84], [372, -92], [398, -258]], 13, C.steel, 18) + box(196, -108, 96, 16, C.rubber, 5);
    /* drive wheel at the back */
    g += disc(108, -122, 88, C.steel) + ring(108, -122, 74) + ring(108, -122, 44);
    for (let i = 0; i < 6; i++) { const a = i * Math.PI / 3 + .3; g += disc(+(108 + 59 * Math.cos(a)).toFixed(1), +(-122 + 59 * Math.sin(a)).toFixed(1), 7, '#DDDDF4'); }
    g += disc(108, -122, 13, C.pale);
    /* mast with the display */
    g += tube([[420, -26], [396, -400]], 26, C.frame) + box(338, -486, 108, 80, C.frame, 10) + box(347, -477, 90, 62, C.pale, 4) + txt(392, -428, num(lv), 60, 'mid');
    /* near pedal bar, moving handle */
    g += tube([[108, -122], [140, -168]], 15, C.part) + tube([[140, -168], [380, -116]], 17, C.part) + shape('M210 -176L318 -152L314 -134L206 -158Z', C.rubber) + shape('M312 -164L324 -190L334 -187L326 -150Z', C.rubber);
    g += tube([[380, -116], [404, -272], [352, -392]], 17, C.part, 46) + tube([[373, -342], [346, -404]], 25, C.rubber) + disc(404, -262, 12, C.steel) + disc(404, -262, 4, C.rubber) + disc(140, -168, 9, C.steel) + disc(380, -116, 9, C.steel);
    return {vb: [4, -490, 496, 490], g};
  }
};

/** The SVG for one piece of equipment, and where the plates end on a bar (x) */
export function drawing(kind, value, mode, formatNumber) {
  num = formatNumber;
  if (mode === 'big' && kind !== 'bar') before = null;
  const d = DRAW[kind](value, mode);
  return {x: d.x ?? 0, viewBox: d.vb.map(Math.round).join(' '), markup: d.g};
}
/** Call when another exercise opens, so its plates don't slide in */
export const forgetPlates = () => { before = null; };
/** A typical number for a kind, for pictures where nothing is logged yet */
export const sample = kind => kind === 'bar' ? 60 : shown(kind, startOf(kind));
