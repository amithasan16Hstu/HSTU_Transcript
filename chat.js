(() => {
  const launcher = document.getElementById('chat-launcher');
  const panel    = document.getElementById('chat-panel');
  if (!launcher || !panel) return;

  const base = panel.dataset.base;
  const peer = panel.dataset.peer;
  const csrf = panel.dataset.csrf;

  const bodyEl = panel.querySelector('.chat-body');
  const form   = panel.querySelector('#chat-form');
  const input  = form.querySelector('input[name="body"]');
  const badge  = launcher.querySelector('.chat-badge');

  let last = 0;
  let timer = null;
  let unseen = 0;

  function fmtTs(ts){
    return ts.replace('T',' ').slice(0,16);
  }
  function addMsg(m){
    const el = document.createElement('div');
    el.className = 'msg ' + (m.me ? 'me' : 'them');
    el.innerHTML = `${escapeHtml(m.body)}<span class="ts">${fmtTs(m.ts)}</span>`;
    bodyEl.appendChild(el);
  }
  function escapeHtml(s){
    return s.replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
  }
  function scrollBottom(){
    bodyEl.scrollTop = bodyEl.scrollHeight + 9999;
  }

  async function fetchNew(){
    try{
      const r = await fetch(`${base}/actions/chat_fetch.php?peer=${encodeURIComponent(peer)}&since=${last}`);
      const j = await r.json();
      if (!j.ok) return;
      if (j.items && j.items.length){
        j.items.forEach(addMsg);
        last = j.last || last;
        if (panel.classList.contains('open')) unseen = 0;
        else unseen += j.items.filter(m => !m.me).length;
        badge.innerText = unseen > 0 ? String(unseen) : '';
        scrollBottom();
      }
    }catch(e){}
  }

  function start(){
    if (timer) return;
    fetchNew(); // immediate
    timer = setInterval(fetchNew, 4000);
  }
  function stop(){
    clearInterval(timer); timer = null;
  }

  launcher.addEventListener('click', () => {
    const open = panel.classList.toggle('open');
    if (open){ unseen = 0; badge.innerText=''; scrollBottom(); }
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text) return;
    input.value = '';
    // optimistic render
    addMsg({me:true, body:text, ts: new Date().toISOString()});
    scrollBottom();
    try{
      await fetch(`${base}/actions/chat_send.php`, {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body: new URLSearchParams({ csrf, peer, body:text })
      });
      // fetch to get server timestamp/id & any incoming
      fetchNew();
    }catch(e){}
  });

  // kick
  start();

  // stop polling when page hidden; resume when visible
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stop(); else start();
  });
})();
