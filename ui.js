// Apply saved theme ASAP (avoid FOUC)
(function(){
  const saved = localStorage.getItem('theme') || 'dark';
  document.documentElement.setAttribute('data-theme', saved);
})();

const UI = (()=>{

  // Theme toggle
  function toggleTheme(){
    const cur = document.documentElement.getAttribute('data-theme') || 'dark';
    const next = cur === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
    toast(`Switched to ${next} mode`, 'success');
  }

  // Toasts
  function toast(msg, type='success', timeout=2500){
    let root = document.querySelector('.toast');
    if(!root){ root = document.createElement('div'); root.className = 'toast'; document.body.appendChild(root); }
    const el = document.createElement('div');
    el.className = `item ${type}`;
    el.textContent = msg;
    root.appendChild(el);
    setTimeout(()=>{ el.style.opacity='0'; el.style.transform='translateY(6px)'; }, timeout-300);
    setTimeout(()=> el.remove(), timeout);
  }

  // Modal (simple)
  function modalOpen(id){ const m = document.getElementById(id); if(m) m.classList.add('show'); }
  function modalClose(id){ const m = document.getElementById(id); if(m) m.classList.remove('show'); }

  // DataTable: search + sort + client pagination
  class DataTable {
    constructor(table, opts={}){
      this.table = table;
      this.tbody = table.tBodies[0];
      this.rows = Array.from(this.tbody.querySelectorAll('tr'));
      this.page = 1; this.perPage = opts.perPage || 10;
      this.searchBox = document.querySelector(table.dataset.tableSearch || '');
      this.footer = table.closest('.table-wrap')?.querySelector('.table-footer');
      this.bind();
      this.render();
    }
    bind(){
      // sort on th click
      Array.from(this.table.tHead?.rows[0]?.cells || []).forEach((th, i) => {
        th.addEventListener('click', () => {
          const cur = th.classList.contains('sort-asc') ? 'asc' : th.classList.contains('sort-desc') ? 'desc' : null;
          Array.from(this.table.tHead.rows[0].cells).forEach(c=>c.classList.remove('sort-asc','sort-desc'));
          const next = cur === 'asc' ? 'desc' : 'asc';
          th.classList.add(next === 'asc' ? 'sort-asc' : 'sort-desc');
          const dir = next === 'asc' ? 1 : -1;
          this.rows.sort((a,b)=>{
            const A = (a.cells[i]?.textContent || '').trim().toLowerCase();
            const B = (b.cells[i]?.textContent || '').trim().toLowerCase();
            return A.localeCompare(B, undefined, {numeric:true}) * dir;
          });
          this.page = 1; this.render();
        });
      });
      // search
      if(this.searchBox){
        this.searchBox.addEventListener('input', ()=>{
          const q = this.searchBox.value.toLowerCase();
          this.rows.forEach(r=>{
            const txt = r.textContent.toLowerCase();
            r.dataset.match = txt.includes(q) ? '1' : '0';
          });
          this.page = 1; this.render();
        });
      }
    }
    get filtered(){
      return this.rows.filter(r => r.dataset.match !== '0');
    }
    render(){
      const list = this.filtered;
      const total = list.length;
      const pages = Math.max(1, Math.ceil(total / this.perPage));
      if(this.page > pages) this.page = pages;
      const start = (this.page - 1) * this.perPage;
      const slice = list.slice(start, start + this.perPage);
      this.tbody.innerHTML = '';
      slice.forEach(r => this.tbody.appendChild(r));
      // footer pager
      if(this.footer){
        this.footer.innerHTML = '';
        const info = document.createElement('span');
        info.className = 'pill'; info.textContent = `Showing ${start+1}-${Math.min(start+this.perPage,total)} of ${total}`;
        const prev = document.createElement('button'); prev.className='pill'; prev.textContent='Prev';
        const next = document.createElement('button'); next.className='pill'; next.textContent='Next';
        prev.disabled = this.page<=1; next.disabled = this.page>=pages;
        prev.onclick = ()=>{ this.page--; this.render(); };
        next.onclick = ()=>{ this.page++; this.render(); };
        this.footer.append(info, prev, next);
      }
    }
  }

  // Auto-init tables
  function initTables(){
    document.querySelectorAll('[data-table]').forEach(t=>{
      const per = parseInt(t.dataset.perPage || '10', 10);
      new DataTable(t, {perPage: per});
    });
  }

  function init(){
    // theme toggle button
    const themeBtn = document.getElementById('theme-toggle');
    if(themeBtn) themeBtn.addEventListener('click', toggleTheme);
    initTables();
  }

  return { init, toast, modalOpen, modalClose, toggleTheme };
})();

document.addEventListener('DOMContentLoaded', UI.init);
