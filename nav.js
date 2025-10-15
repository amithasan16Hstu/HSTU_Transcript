(function(){
  const html   = document.documentElement;
  const toggle = document.getElementById('theme-toggle') || document.getElementById('themeToggle');
  const burger = document.getElementById('navToggle');
  const drawer = document.getElementById('navDrawer');
  const close  = document.getElementById('navClose');
  const drawerTheme = document.getElementById('themeToggleDrawer');

  // Theme (persist)
  const saved = localStorage.getItem('theme');
  if (saved === 'light' || saved === 'dark') html.setAttribute('data-theme', saved);
  function swapTheme(){
    const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
    html.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
  }
  toggle && toggle.addEventListener('click', swapTheme);
  drawerTheme && drawerTheme.addEventListener('click', swapTheme);

  // Drawer
  function open(){ drawer && drawer.classList.add('open'); burger && burger.setAttribute('aria-expanded','true'); }
  function hide(){ drawer && drawer.classList.remove('open'); burger && burger.setAttribute('aria-expanded','false'); }
  burger && burger.addEventListener('click', open);
  close  && close.addEventListener('click', hide);
  drawer && drawer.addEventListener('click', (e)=>{ if(e.target===drawer) hide(); });

  // Elevation on scroll (subtle shadow boost)
  const header = document.querySelector('.site-header');
  function onScroll(){ if(window.scrollY>6) header?.classList.add('elevated'); else header?.classList.remove('elevated'); }
  window.addEventListener('scroll', onScroll, {passive:true}); onScroll();
})();
