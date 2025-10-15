// Simple counters + donut + sparkline (vanilla)
document.addEventListener('DOMContentLoaded', () => {
  // Animate counters
  document.querySelectorAll('[data-count]').forEach(el=>{
    const target = parseInt(el.dataset.count || '0',10);
    const dur = 700, start = performance.now();
    function tick(t){
      const k = Math.min(1, (t - start)/dur);
      el.textContent = Math.round(target * (0.15 + 0.85*Math.pow(k, 0.85)));
      if(k<1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  });

  // Donut chart
  const donut = document.getElementById('donut');
  if(donut){
    const ctx = donut.getContext('2d');
    const {pending=0,approved=0,issued=0,rejected=0} = JSON.parse(donut.dataset.values || '{}');
    const vals = [pending, approved, issued, rejected];
    const total = Math.max(1, vals.reduce((a,b)=>a+b,0));
    const colors = ['#ffb868','#69e087','#8ab5ff','#ff7b7b'];

    const cx = donut.width/2, cy = donut.height/2, r=80, t=20;
    let ang = -Math.PI/2;
    ctx.lineWidth = t; ctx.lineCap='butt';
    vals.forEach((v,i)=>{
      const seg = (v/total) * (Math.PI*2);
      ctx.beginPath();
      ctx.strokeStyle = colors[i];
      ctx.arc(cx, cy, r, ang, ang+seg);
      ctx.stroke();
      ang += seg;
    });
    // inner label
    ctx.fillStyle='#e9f1f7';
    ctx.font='bold 16px system-ui, -apple-system, Segoe UI, Roboto, Arial';
    ctx.textAlign='center';
    ctx.fillText(total + ' Total', cx, cy+6);
  }

  // Sparkline
  const spark = document.getElementById('spark');
  if(spark){
    const ctx = spark.getContext('2d');
    const data = JSON.parse(spark.dataset.points || '[]'); // e.g., [2,3,1,0,5,4,6]
    const W = spark.width, H = spark.height, pad = 6;
    const max = Math.max(1, ...data);
    const step = (W - pad*2) / Math.max(1, data.length-1);

    // line
    ctx.beginPath();
    ctx.lineWidth = 2;
    ctx.strokeStyle = '#3dd9b6';
    data.forEach((v,i)=>{
      const x = pad + i*step;
      const y = H - pad - (v/max)*(H - pad*2);
      if(i===0) ctx.moveTo(x,y); else ctx.lineTo(x,y);
    });
    ctx.stroke();

    // last dot
    const x = pad + (data.length-1)*step;
    const y = H - pad - (data[data.length-1]/max)*(H - pad*2);
    ctx.fillStyle='#8ab5ff'; ctx.beginPath(); ctx.arc(x,y,3,0,Math.PI*2); ctx.fill();
  }
});
