(function(){
  const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if(prefersReduced) return; // অ্যানিমেশন অফ

  const canvas = document.getElementById('confetti-canvas');
  if(!canvas) return;
  const ctx = canvas.getContext('2d');

  let W, H, raf, particles = [];
  const colors = ['#3dd9b6','#8ab5ff','#e9f1f7','#ffb868','#ff7b7b','#69e087','#7c3aed'];

  function resize(){
    W = canvas.width = window.innerWidth;
    H = canvas.height = window.innerHeight;
  }
  window.addEventListener('resize', resize); resize();

  function rand(a,b){ return a + Math.random()*(b-a); }
  function pick(arr){ return arr[(Math.random()*arr.length)|0]; }

  function spawnBurst(x, y, n=120, power=10){
    for(let i=0;i<n;i++){
      const ang = Math.random()*Math.PI*2;
      const spd = rand(4, power);
      particles.push({
        x, y,
        vx: Math.cos(ang)*spd,
        vy: Math.sin(ang)*spd - rand(1,4),
        g: rand(0.15,0.35),
        drag: rand(0.985,0.995),
        rot: rand(0, Math.PI*2),
        vr: rand(-0.25, 0.25),
        size: rand(6,12),
        shape: pick(['rect','tri','circ']),
        color: pick(colors),
        life: rand(1.4, 2.2)
      });
    }
  }

  function draw(){
    ctx.clearRect(0,0,W,H);
    particles.forEach(p=>{
      p.vx *= p.drag; p.vy = p.vy*p.drag + p.g;
      p.x += p.vx; p.y += p.vy; p.rot += p.vr; p.life -= 0.016;

      ctx.save();
      ctx.translate(p.x, p.y);
      ctx.rotate(p.rot);
      ctx.fillStyle = p.color;

      if(p.shape==='rect'){
        ctx.fillRect(-p.size/2, -p.size/2, p.size, p.size);
      }else if(p.shape==='tri'){
        ctx.beginPath();
        ctx.moveTo(0, -p.size/1.2);
        ctx.lineTo(p.size/1.2, p.size/1.2);
        ctx.lineTo(-p.size/1.2, p.size/1.2);
        ctx.closePath(); ctx.fill();
      }else{
        ctx.beginPath(); ctx.arc(0,0,p.size/2,0,Math.PI*2); ctx.fill();
      }
      ctx.restore();
    });
    // remove dead / out of bounds
    particles = particles.filter(p => p.life>0 && p.y < H+40);
    raf = requestAnimationFrame(draw);
  }

  // Initial celebration bursts (center & a few offsets)
  const cx = W/2, cy = window.innerHeight*0.35;
  spawnBurst(cx, cy, 150, 12);
  setTimeout(()=>spawnBurst(cx-180, cy+40, 90, 10), 120);
  setTimeout(()=>spawnBurst(cx+180, cy+10, 90, 10), 220);
  setTimeout(()=>spawnBurst(cx, cy-80, 80, 9), 320);

  // Re-fire small burst when user clicks Download Slip button
  document.addEventListener('click', (e)=>{
    const trg = e.target.closest('[data-confetti]');
    if(!trg) return;
    const rect = trg.getBoundingClientRect();
    const x = rect.left + rect.width/2;
    const y = rect.top + window.scrollY;
    spawnBurst(x, y, 60, 9);
  });

  draw();
})();
