// Theme quick apply
(() => {
  const saved = localStorage.getItem('theme') || 'dark';
  document.documentElement.setAttribute('data-theme', saved);
})();

document.addEventListener('DOMContentLoaded', () => {
  const video = document.getElementById('bgVideo');
  const canvas = document.getElementById('fxCanvas');
  const themeBtn = document.getElementById('themeToggle');

  // Theme toggle
  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const cur = document.documentElement.getAttribute('data-theme') || 'dark';
      const next = cur === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('theme', next);
    });
  }

  // Try autoplay programmatically (iOS/Safari)
  let videoOk = false;
  if (video) {
    video.muted = true;
    const playPromise = video.play();
    if (playPromise !== undefined) {
      playPromise.then(() => { videoOk = true; }).catch(() => { videoOk = false; showCanvas(); });
    }
    // if stalled/error
    video.addEventListener('error', showCanvas, { once: true });
    // if no data for a while, fallback
    setTimeout(() => { if (!videoOk || video.readyState < 2) showCanvas(); }, 1500);
  } else {
    showCanvas();
  }

  // Optional: typewriter effect on subtitle
  const sub = document.querySelector('.subtitle');
  if (sub) typewriter(sub, sub.textContent, 14);

  function typewriter(el, full, speed) {
    el.textContent = '';
    el.classList.add('typewriter');
    let i = 0;
    const tick = () => {
      el.textContent = full.slice(0, i++);
      if (i <= full.length) setTimeout(tick, speed);
      else setTimeout(() => el.classList.remove('typewriter'), 1200);
    };
    tick();
  }

  function showCanvas() {
    if (!canvas) return;
    canvas.style.display = 'block';
    if (video) video.style.display = 'none';
    runBlobs(canvas);
  }

  // Lightweight animated "liquid blobs" background (GPU-friendly)
  function runBlobs(cvs) {
    const ctx = cvs.getContext('2d');
    let w, h, t = 0, rid;

    const colorsDark = ['#0a1a26', '#103049', '#193d4a', '#1b2c2a'];
    const colorsLight = ['#dff5ff', '#eaf3ff', '#e8fff6', '#f6fffb'];

    function resize() {
      w = cvs.width = window.innerWidth;
      h = cvs.height = window.innerHeight;
    }
    window.addEventListener('resize', resize); resize();

    function lerp(a,b,x){ return a+(b-a)*x; }

    function draw() {
      t += 0.006;
      const isLight = (document.documentElement.getAttribute('data-theme') || 'dark') === 'light';
      const colors = isLight ? colorsLight : colorsDark;
      // Background gradient
      const g = ctx.createLinearGradient(0,0,w,h);
      g.addColorStop(0, colors[0]);
      g.addColorStop(1, colors[1]);
      ctx.fillStyle = g;
      ctx.fillRect(0,0,w,h);

      // 3 animated blobs with additive blend
      ctx.globalCompositeOperation = 'lighter';
      for (let i=0;i<3;i++){
        const r = Math.min(w,h) * (0.28 + 0.06*Math.sin(t*1.3 + i));
        const x = w/2 + Math.cos(t*(0.7+i*0.15)) * (w*0.25);
        const y = h/2 + Math.sin(t*(0.9+i*0.12)) * (h*0.22);
        const grd = ctx.createRadialGradient(x,y, r*0.1, x,y, r);
        grd.addColorStop(0, i===0 ? 'rgba(61,217,182,0.55)' : i===1 ? 'rgba(138,181,255,0.45)' : 'rgba(255,255,255,0.18)');
        grd.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = grd;
        ctx.beginPath(); ctx.arc(x,y,r,0,Math.PI*2); ctx.fill();
      }
      ctx.globalCompositeOperation = 'source-over';

      rid = requestAnimationFrame(draw);
    }
    draw();
  }
});
