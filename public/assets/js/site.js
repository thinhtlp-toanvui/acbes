document.documentElement.classList.add('js');

const menuButton = document.querySelector('.menu-button');
menuButton?.addEventListener('click', () => {
  const open = document.getElementById('site-nav').classList.toggle('is-open');
  menuButton.setAttribute('aria-expanded', open);
  menuButton.textContent = open ? 'Close' : 'Menu';
});

// Keynote banner: one panel open at a time. It advances by itself until the visitor takes over.
const lineup = document.querySelector('[data-lineup]');
if (lineup) {
  const panels = [...lineup.children];
  const pause = document.querySelector('.lineup-pause');
  let current = 0;
  let timer = null;

  const open = (index) => {
    current = index;
    panels.forEach((panel, i) => {
      panel.classList.toggle('is-open', i === index);
      panel.querySelector('button').setAttribute('aria-expanded', i === index);
    });
  };
  const stop = () => {
    clearInterval(timer);
    timer = null;
    pause.textContent = 'Play';
  };
  const start = () => {
    timer = setInterval(() => open((current + 1) % panels.length), 6000);
    pause.textContent = 'Pause';
  };

  panels.forEach((panel, i) => panel.querySelector('button').addEventListener('click', () => { stop(); open(i); }));
  lineup.addEventListener('focusin', stop);
  pause.addEventListener('click', () => (timer ? stop() : start()));

  // On phones a panel changing height would push the page around while someone reads.
  const still = matchMedia('(prefers-reduced-motion: reduce), (max-width: 40rem)').matches;
  if (panels.length > 1 && !still) {
    pause.hidden = false;
    start();
  }
}
