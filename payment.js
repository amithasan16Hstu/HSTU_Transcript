(function(){
  const $ = (q,ctx=document)=>ctx.querySelector(q);
  const $$ = (q,ctx=document)=>Array.from(ctx.querySelectorAll(q));

  // Checkout: provider select -> show number -> enable Send OTP
  const chips = $$('.provider-chip');
  if(chips.length){
    const msisdnWrap = $('#msisdn-wrap');
    const msisdn = $('#msisdn');
    const sendBtn = $('#send-otp-btn');
    chips.forEach(chip=>{
      chip.addEventListener('click', ()=>{
        chips.forEach(c=>c.classList.remove('active'));
        chip.classList.add('active');
        const r = chip.querySelector('input[type=radio]'); if(r) r.checked = true;
        if(msisdnWrap){ msisdnWrap.style.display = 'grid'; }
        if(msisdn){ msisdn.required = true; msisdn.focus(); }
        if(sendBtn){ sendBtn.disabled = true; sendBtn.classList.add('btn-disabled'); }
      });
    });
    if(msisdn && sendBtn){
      msisdn.addEventListener('input', ()=>{
        msisdn.value = msisdn.value.replace(/\D/g,'');
        const ok = /^01\d{9}$/.test(msisdn.value);
        sendBtn.disabled = !ok;
        sendBtn.classList.toggle('btn-disabled', !ok);
      });
    }
  }

  // OTP page: 6 boxes + merge to hidden
  const otpWrap = $('.otp-wrap');
  if(otpWrap){
    const inputs = $$('.otp-wrap input');
    const hidden = $('#otp-merged');
    inputs.forEach((inp,i)=>{
      inp.addEventListener('input', ()=>{
        inp.value = inp.value.replace(/\D/g,'').slice(0,1);
        if(inp.value && i<inputs.length-1) inputs[i+1].focus();
      });
      inp.addEventListener('keydown', e=>{
        if(e.key==='Backspace' && !inp.value && i>0) inputs[i-1].focus();
      });
      inp.addEventListener('paste', e=>{
        const t = (e.clipboardData||window.clipboardData).getData('text');
        if(/^\d{6}$/.test(t)){
          e.preventDefault();
          t.split('').forEach((d,idx)=>{ if(inputs[idx]) inputs[idx].value=d; });
          inputs[inputs.length-1].focus();
        }
      });
    });
    const form = otpWrap.closest('form');
    if(form && hidden){ form.addEventListener('submit', ()=>{ hidden.value = inputs.map(x=>x.value).join(''); }); }
    const timer = $('.otp-timer');
    if(timer){
      const end = Date.now() + 300000; // 5m
      const tick = ()=>{
        const left = Math.max(0, end - Date.now());
        const mm = String(Math.floor(left/60000)).padStart(2,'0');
        const ss = String(Math.floor((left%60000)/1000)).padStart(2,'0');
        timer.textContent = `OTP expires in ${mm}:${ss}`;
        if(left>0) requestAnimationFrame(tick);
        else timer.textContent = 'OTP expired. Please resend.';
      };
      tick();
    }
  }

  // PIN page enable
  const pin = $('#pin-input');
  const btn = $('#pin-submit');
  if(pin && btn){
    pin.addEventListener('input', ()=>{
      pin.value = pin.value.replace(/\D/g,'').slice(0,8);
      const ok = pin.value.length >= 4;
      btn.disabled = !ok;
      btn.classList.toggle('btn-disabled', !ok);
    });
  }
})();
