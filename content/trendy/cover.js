/* Thumbnails: big faces, few big Bengali words. V.thumb = {split:[[pic,sx,sy,scale,x,y],[…]], a, b} or {one:[…], bg, a:[…], b}
   sx,sy = centre of the face in the source picture, x,y = where it goes on 1920x1080. */
async function makeCover(x, V) {
  const W = 1920, H = 1080, c = V.thumb, F = '"Baloo Da 2"', im = k => new Promise((r, j) => { const i = new Image(); i.onload = () => r(i); i.onerror = j; i.src = `img/${k}.jpg`; });
  const pic = async ([k, sx, sy, s, px, py]) => { const i = await im(k); x.filter = 'contrast(1.12) saturate(1.2) brightness(1.06)'; x.drawImage(i, px - sx * s, py - sy * s, i.width * s, i.height * s); x.filter = 'none'; };
  const poly = p => { x.beginPath(); p.forEach(([a, b], i) => i ? x.lineTo(a, b) : x.moveTo(a, b)); x.closePath(); };
  const size = (t, max, s) => { x.font = `800 ${s}px ${F}`; const w = x.measureText(t).width; if (w > max) s = Math.floor(s * max / w); x.font = `800 ${s}px ${F}`; return x.measureText(t).width; };
  const big = (t, X, Y, col, lw = 34) => { x.textAlign = 'left'; x.lineJoin = 'round'; x.shadowColor = 'rgba(0,0,0,.8)'; x.shadowBlur = 30; x.strokeStyle = '#05080f'; x.lineWidth = lw; x.strokeText(t, X, Y); x.shadowBlur = 0; x.fillStyle = col; x.fillText(t, X, Y); };
  const band = (t, X, Y, max, s) => { const w = size(t, max, s), h = s * 1.22; x.save(); x.shadowColor = 'rgba(0,0,0,.6)'; x.shadowBlur = 30; x.fillStyle = '#e3122d'; poly([[X, Y], [X + w + 110, Y], [X + w + 70, Y + h], [X - 0, Y + h]]); x.fill(); x.restore(); x.fillStyle = '#fff'; x.textAlign = 'left'; x.fillText(t, X + 36, Y + h * .72); };
  x.fillStyle = '#0a1222'; x.fillRect(0, 0, W, H);
  if (c.split) {
    const L = [[0, 0], [1030, 0], [890, H], [0, H]], R = [[1030, 0], [W, 0], [W, H], [890, H]];
    x.save(); poly(L); x.clip(); await pic(c.split[0]); x.restore(); x.save(); poly(R); x.clip(); await pic(c.split[1]); x.restore();
    x.strokeStyle = '#e3122d'; x.lineWidth = 22; x.beginPath(); x.moveTo(1030, -10); x.lineTo(890, H + 10); x.stroke(); x.strokeStyle = '#fff'; x.lineWidth = 6; x.stroke();
    const g = x.createLinearGradient(0, 480, 0, H); g.addColorStop(0, 'rgba(5,8,15,0)'); g.addColorStop(.45, 'rgba(5,8,15,.82)'); g.addColorStop(1, 'rgba(5,8,15,.97)'); x.fillStyle = g; x.fillRect(0, 480, W, 600);
    size(c.a, 1800, 230); big(c.a, 60, 850, '#ffd21f'); band(c.b, 60, 905, 1300, 116);
  } else {
    const b = await im(c.bg); x.filter = 'blur(14px) brightness(.45) saturate(1.2)'; x.drawImage(b, -60, -60, W + 120, (W + 120) * b.height / b.width); x.filter = 'none';
    { const g = x.createLinearGradient(0, 0, 0, H); g.addColorStop(0, 'rgba(20,40,95,.75)'); g.addColorStop(1, 'rgba(8,12,30,.9)'); x.fillStyle = g; x.fillRect(0, 0, W, H); }
    const R = [[1190, 0], [W, 0], [W, H], [1050, H]]; x.save(); poly(R); x.clip(); await pic(c.one); x.restore();
    x.strokeStyle = '#e3122d'; x.lineWidth = 22; x.beginPath(); x.moveTo(1190, -10); x.lineTo(1050, H + 10); x.stroke(); x.strokeStyle = '#fff'; x.lineWidth = 6; x.stroke();
    c.a.forEach((t, i) => { size(t, i ? 1010 : 960, i ? 250 : 190); big(t, 60, 235 + i * 265, i ? '#ffd21f' : '#fff'); }); band(c.b, 60, 880, 860, 112);
  }
  x.font = `600 32px ${F}`; x.textAlign = 'left'; x.fillStyle = 'rgba(5,8,15,.65)'; x.fillRect(W - 190, 24, 166, 54); x.fillStyle = '#fff'; x.fillText('ফাইল ছবি', W - 172, 62);
}
