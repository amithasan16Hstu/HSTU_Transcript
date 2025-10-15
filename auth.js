(function(){
  const $ = (q,ctx=document)=>ctx.querySelector(q);
  const $$ = (q,ctx=document)=>Array.from(ctx.querySelectorAll(q));

  // floating labels + autofill safe
  $$('.input-group.floating .input').forEach(inp=>{
    const wrap = inp.closest('.input-group');
    const sync = ()=> wrap.classList.toggle('has-value', !!inp.value);
    ['input','change','blur'].forEach(e=> inp.addEventListener(e, sync));
    setTimeout(sync, 120);
  });

  // show/hide password (both login & register)
  const pw = $('#password');
  const toggle = $('#pw-toggle');
  if (toggle && pw){
    toggle.addEventListener('click', ()=>{
      const t = pw.getAttribute('type') === 'password' ? 'text' : 'password';
      pw.setAttribute('type', t);
      toggle.setAttribute('aria-pressed', t==='text' ? 'true' : 'false');
      pw.focus();
    });
  }

  // password strength (register only)
  const meter = $('#pw-strength');
  if (pw && meter){
    pw.addEventListener('input', ()=>{
      const v = pw.value || '';
      let s = 0;
      if (v.length >= 8) s++;
      if (/[A-Z]/.test(v)) s++;
      if (/\d/.test(v)) s++;
      if (/[^A-Za-z0-9]/.test(v)) s++;
      meter.dataset.score = String(s);
    });
  }

  // Caps Lock hint (login)
  const caps = $('#caps-hint');
  if (pw && caps){
    const update = (e)=>{
      const on = e.getModifierState && e.getModifierState('CapsLock');
      caps.hidden = !on;
    };
    pw.addEventListener('keyup', update);
    pw.addEventListener('keydown', update);
    pw.addEventListener('focus', ()=>{ caps.hidden = true; });
  }

  // Submit nice feedback (shake on invalid, spinner on submit)
  function attachSubmit(formId, submitBtnId){
    const form = $(formId);
    const btn  = $(submitBtnId);
    if(!form || !btn) return;

    form.addEventListener('submit', (e)=>{
      // basic required check
      const invalid = Array.from(form.querySelectorAll('.input[required]')).some(el=>!el.value);
      if (invalid){
        e.preventDefault();
        form.classList.add('shake');
        setTimeout(()=>form.classList.remove('shake'), 360);
        window.UI?.toast ? UI.toast('Please fill all required fields','error') : alert('Please fill all required fields');
        return;
      }
      btn.classList.add('loading');
    });
  }
  attachSubmit('#login-form', '#login-btn');
  attachSubmit('#register-form', '#register-btn');
})();
