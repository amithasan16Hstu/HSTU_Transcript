
(function(){
  const panel = document.getElementById('chat-panel');
  if (!panel) return;

  const base = panel.dataset.base;
  const peer = +panel.dataset.peer;
  const me   = +panel.dataset.me;
  const csrf = panel.dataset.csrf;

  const bodyEl = document.getElementById('chat-body');
  const form   = document.getElementById('chat-form');
  const input  = form.querySelector('input[name="body"]');

  let last = 0;
  let polling = null;

  function esc(s){ return s.replace(/[&<>"']/g, m=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m])); }

  function render(list){
    if (!list || !list.length) return;
    list.forEach(m => {
      const mine = (+m.sender_id === me);
      const row  = document.createElement('div');
      row.className = 'msg ' + (mine ? 'me':'peer');
      row.innerHTML = `
        <div class="b">${esc(m.body)}</div>
        <time>${m.created_at}</time>
      `;
      bodyEl.appendChild(row);
      last = Math.max(last, +m.id);
    });
    bodyEl.scrollTop = bodyEl.scrollHeight;
  }

  async function fetchNew(){
    try{
      const r = await fetch(`${base}/actions/chat_fetch.php?peer=${peer}&after=${last}`);
      const j = await r.json();
      if (j && j.ok) render(j.rows || []);
    }catch(e){}
  }

  function startPolling(){
    if (polling) clearInterval(polling);
    fetchNew();
    polling = setInterval(fetchNew, 3500);
  }

  form.addEventListener('submit', async (e)=>{
    e.preventDefault();
    const text = input.value.trim();
    if (!text) return;
    input.value = '';
    try{
      const r = await fetch(`${base}/actions/chat_send.php`, {
        method:'POST',
        headers:{ 'Content-Type':'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ csrf, peer, body:text })
      });
      const j = await r.json();
      if (j && j.ok) {
        // নিজের মেসেজটা তৎক্ষণাৎ দেখাই
        render([{ id: j.id || (last+1), sender_id: me, receiver_id: peer, body: text, created_at: j.at || new Date().toISOString().slice(0,19).replace('T',' ') }]);
        // safe side – সাথে সাথেই নতুন রিপ্লাই টানুন
        fetchNew();
      }
    }catch(e){}
  });

  startPolling();
})();

