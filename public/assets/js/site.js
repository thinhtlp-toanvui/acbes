document.documentElement.classList.add('js');

const menuButton = document.querySelector('.menu-button');
menuButton?.addEventListener('click', () => {
  const open = document.getElementById('site-nav').classList.toggle('is-open');
  menuButton.setAttribute('aria-expanded', open);
  menuButton.textContent = open ? 'Close' : 'Menu';
});

// Menu groups open on hover with a mouse, and on click or Enter for touch and keyboard.
const groups = [...document.querySelectorAll('.nav-group')];
const wide = matchMedia('(min-width: 52.01rem)');
const setGroup = (group, open) => {
  group.classList.toggle('is-open', open);
  group.querySelector('button').setAttribute('aria-expanded', open);
};
const closeGroups = (except) => groups.forEach((group) => group !== except && setGroup(group, false));
groups.forEach((group) => {
  const button = group.querySelector('button');
  group.addEventListener('pointerenter', (event) => {
    if (event.pointerType !== 'mouse' || !wide.matches) return;
    closeGroups(group);
    setGroup(group, true);
  });
  group.addEventListener('pointerleave', (event) => {
    if (event.pointerType === 'mouse' && wide.matches) setGroup(group, false);
  });
  button.addEventListener('click', (event) => {
    if (wide.matches) {
      closeGroups(group);
      // Hover has already opened it; closing on click would feel like a miss.
      if (event.pointerType === 'mouse') return setGroup(group, true);
    }
    setGroup(group, !group.classList.contains('is-open'));
  });
  group.addEventListener('focusout', (event) => {
    if (wide.matches && !group.contains(event.relatedTarget)) setGroup(group, false);
  });
  group.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !group.classList.contains('is-open')) return;
    setGroup(group, false);
    button.focus();
  });
  if (!wide.matches && group.classList.contains('is-current')) setGroup(group, true);
});
document.addEventListener('pointerdown', (event) => {
  if (wide.matches && !event.target.closest('.nav-group')) closeGroups();
});
wide.addEventListener('change', () => closeGroups());

// Keynote banner: one speaker at a time. It advances by itself until the visitor takes over.
const lineup = document.querySelector('[data-lineup]');
if (lineup) {
  const pace = 7000;
  const banner = lineup.closest('.hero-speakers');
  const stage = banner.querySelector('.slides');
  const slides = [...banner.querySelectorAll('.slide')];
  const buttons = [...lineup.querySelectorAll('button')];
  const pause = banner.querySelector('.lineup-pause');
  let current = 0;
  let timer = null;

  const open = (index, back = index < current) => {
    if (index === current) return;
    stage.classList.add('has-moved');
    stage.classList.toggle('is-back', back);
    slides.forEach((slide, i) => {
      slide.classList.toggle('is-leaving', i === current);
      slide.classList.toggle('is-open', i === index);
    });
    current = index;
    buttons.forEach((button, i) => (i === index ? button.setAttribute('aria-current', 'true') : button.removeAttribute('aria-current')));
  };
  const stop = () => {
    clearInterval(timer);
    timer = null;
    lineup.classList.remove('is-playing');
    pause.textContent = 'Play';
  };
  const start = () => {
    timer = setInterval(() => open((current + 1) % slides.length, false), pace);
    lineup.classList.add('is-playing');
    pause.textContent = 'Pause';
  };

  lineup.style.setProperty('--pace', `${pace}ms`);
  buttons.forEach((button, i) => button.addEventListener('click', () => { stop(); open(i); }));
  banner.addEventListener('focusin', (event) => { if (event.target !== pause) stop(); });
  pause.addEventListener('click', () => (timer ? stop() : start()));

  if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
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
    lightbox.querySelector('span').textContent = `${index + 1} of ${photos.length}`;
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
