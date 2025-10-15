// assets/js/home.js
(function () {
  // Respect reduced motion
  const prefersReduced =
    !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  const bot = document.getElementById('bot');
  if (!bot) return;

  const name = (bot.dataset.name || '').trim();
  const el = document.getElementById('bot-text');
  if (!el) return;

  // Typing speeds
  const TYPE_DELAY = prefersReduced ? 0 : 36;
  const AFTER_MSG_DELAY = prefersReduced ? 800 : 2600;

  // Messages
  const firstMsg = name ? `Hi ${name}! Need help?` : `Hi there! Need help?`;
  const hintMsg  = name
    ? `Start by creating a request from Dashboard.`
    : `Create an account to request your transcript.`;

  // Simple typewriter
  function typewrite(text, i = 0) {
    if (i === 0) el.textContent = '';
    if (i < text.length) {
      el.textContent += text.charAt(i);
      setTimeout(() => typewrite(text, i + 1), TYPE_DELAY);
    } else {
      // After short pause, show hint
      setTimeout(() => {
        // If user already changed text (rare), don't overwrite
        if (el.textContent === text) el.textContent = hintMsg;
      }, AFTER_MSG_DELAY);
    }
  }

  // Kick off typing after dots animate a bit
  setTimeout(() => typewrite(firstMsg), prefersReduced ? 0 : 900);

  // Re-trigger the hand wave animation safely (without removing the base class)
  if (!prefersReduced) {
    const hand = bot.querySelector('.hand');
    if (hand) {
      // Ensure a secondary animation class exists (CSS anim should target .hand.waving)
      hand.classList.add('waving');

      // Restart once after a few seconds
      setTimeout(() => {
        hand.classList.remove('waving');
        // Force reflow so the browser restarts the animation
        // eslint-disable-next-line no-unused-expressions
        hand.offsetWidth;
        hand.classList.add('waving');
      }, 4000);
    }
  }

  // Optional: pause "typing hint" update when tab is hidden (prevents weird timing)
  document.addEventListener('visibilitychange', () => {
    // No-op for now; kept here if later you want to pause animations/timers
  });
})();
