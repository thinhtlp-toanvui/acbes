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

// Photos of previous conferences open in place. Without this script they are plain links to the image.
const lightbox = document.querySelector('.lightbox');
if (lightbox) {
  let photos = [];
  let index = 0;
  const show = (next) => {
    index = (next + photos.length) % photos.length;
    const image = lightbox.querySelector('img');
    image.src = photos[index].href;
    image.alt = photos[index].querySelector('img').alt;
    lightbox.querySelector('p').textContent = photos[index].dataset.caption;
  };
  document.querySelectorAll('[data-gallery]').forEach((gallery) => gallery.addEventListener('click', (event) => {
    const link = event.target.closest('a');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    photos = [...gallery.querySelectorAll('a')];
    lightbox.querySelectorAll('[data-step]').forEach((button) => { button.hidden = photos.length < 2; });
    show(photos.indexOf(link));
    lightbox.showModal();
  }));
  lightbox.addEventListener('click', (event) => {
    if (event.target === lightbox || 'close' in event.target.dataset) lightbox.close();
    else if (event.target.dataset.step) show(index + Number(event.target.dataset.step));
  });
  lightbox.addEventListener('keydown', (event) => {
    if (photos.length > 1 && event.key === 'ArrowLeft') show(index - 1);
    if (photos.length > 1 && event.key === 'ArrowRight') show(index + 1);
  });
}
