// Avatar preview + auto submit, animated counters
document.addEventListener('DOMContentLoaded', () => {
  // Animate counters
  document.querySelectorAll('[data-count]').forEach(el=>{
    const target = parseInt(el.dataset.count || '0',10);
    const dur = 600, start = performance.now();
    function tick(t){
      const k = Math.min(1, (t - start)/dur);
      el.textContent = Math.round(target * (0.1 + 0.9*Math.pow(k, 0.8)));
      if(k<1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  });

  // Avatar upload
  const input = document.getElementById('avatar-input');
  const btn = document.getElementById('avatar-btn');
  const form = document.getElementById('avatar-form');
  if(btn && input && form){
    btn.addEventListener('click', ()=> input.click());
    input.addEventListener('change', ()=>{
      if(!input.files || !input.files[0]) return;
      // quick preview
      const img = document.querySelector('.avatar img');
      const ph  = document.querySelector('.avatar .ph');
      if(img){
        const fr = new FileReader();
        fr.onload = e => { img.src = e.target.result; if(ph) ph.style.display='none'; };
        fr.readAsDataURL(input.files[0]);
      }
      form.submit();
    });
  }
});
