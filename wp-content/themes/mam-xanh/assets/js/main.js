/* global mxLabels */
(() => {
  'use strict';
  const $ = (selector, parent = document) => parent.querySelector(selector);
  const $$ = (selector, parent = document) => [...parent.querySelectorAll(selector)];
  const nav = $('#primary-nav');
  const menuButton = $('.menu-toggle');
  const closeMenu = () => { nav?.classList.remove('is-open'); menuButton?.setAttribute('aria-expanded', 'false'); };
  menuButton?.addEventListener('click', () => { const open = menuButton.getAttribute('aria-expanded') !== 'true'; nav.classList.toggle('is-open', open); menuButton.setAttribute('aria-expanded', String(open)); });
  $$('.menu-item-has-children', nav || document.createElement('div')).forEach((item, i) => {
    const submenu = [...item.children].find(child => child.matches('ul'));
    if (!submenu) return;
    submenu.id = `submenu-${i}`;
    const toggle = document.createElement('button');
    toggle.type = 'button'; toggle.className = 'submenu-toggle'; toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-controls', submenu.id); toggle.setAttribute('aria-label', mxLabels.submenu + ': ' + item.querySelector('a').textContent); toggle.textContent = '⌄';
    item.insertBefore(toggle, submenu);
    toggle.addEventListener('click', () => { const open = toggle.getAttribute('aria-expanded') !== 'true'; toggle.setAttribute('aria-expanded', String(open)); item.classList.toggle('submenu-open', open); });
    item.addEventListener('keydown', e => { if (e.key === 'Escape') { item.classList.remove('submenu-open'); toggle.setAttribute('aria-expanded', 'false'); toggle.focus(); e.stopPropagation(); } });
    item.addEventListener('focusout', () => { setTimeout(() => { if (!item.contains(document.activeElement)) { item.classList.remove('submenu-open'); toggle.setAttribute('aria-expanded', 'false'); } }, 0); });
  });
  document.addEventListener('click', e => { if (!nav?.contains(e.target) && !menuButton?.contains(e.target)) closeMenu(); });
  const search = $('.search-dialog');
  $('[data-open-search]')?.addEventListener('click', () => { closeMenu(); search.showModal(); $('input[type="search"]', search).focus(); });
  $$('[data-close-dialog]').forEach(button => button.addEventListener('click', () => button.closest('dialog').close()));
  $$('dialog').forEach(dialog => dialog.addEventListener('keydown', event => { if (event.key === 'Escape') { event.preventDefault(); dialog.close(); } }));
  $$('dialog').forEach(dialog => dialog.addEventListener('click', event => { if (event.target === dialog) { const box = dialog.getBoundingClientRect(); if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close(); } }));
  const filter = $('#catalog-filter');
  const filterButton = $('.filter-open');
  const closeFilter = () => { filter?.classList.remove('is-open'); filter?.removeAttribute('role'); filter?.removeAttribute('aria-modal'); filterButton?.setAttribute('aria-expanded', 'false'); };
  filterButton?.addEventListener('click', () => { filter.classList.add('is-open'); filter.setAttribute('role', 'dialog'); filter.setAttribute('aria-modal', 'true'); filterButton.setAttribute('aria-expanded', 'true'); $('.filter-close').focus(); });
  $('.filter-close')?.addEventListener('click', () => { closeFilter(); filterButton.focus(); });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { if (nav?.classList.contains('is-open')) { closeMenu(); menuButton.focus(); } if (filter?.classList.contains('is-open')) { closeFilter(); filterButton.focus(); } }
    if (e.key === 'Tab' && filter?.classList.contains('is-open')) {
      const focusable = $$('a, button, input, summary', filter).filter(el => el.getClientRects().length);
      const first = focusable[0], last = focusable[focusable.length - 1];
      if (e.shiftKey && document.activeElement === first) { last.focus(); e.preventDefault(); }
      if (!e.shiftKey && document.activeElement === last) { first.focus(); e.preventDefault(); }
    }
  });
  window.matchMedia('(min-width: 768px)').addEventListener('change', e => { if (e.matches) { closeFilter(); closeMenu(); } });
  $$('[data-slider]').forEach(slider => {
    const slides = $$('[data-slide]', slider), dots = $$('[data-slide-to]', slider), pause = $('[data-pause]', slider);
    if (slides.length < 2) return;
    let current = 0, timer, touchStart, manualPause = false, hovered = false;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const stop = () => clearInterval(timer);
    const show = index => { current = (index + slides.length) % slides.length; slides.forEach((slide, i) => { slide.hidden = i !== current; }); dots.forEach((dot, i) => dot.setAttribute('aria-pressed', String(i === current))); };
    const sync = () => {
      stop(); const paused = manualPause || reduced.matches;
      pause.setAttribute('aria-label', paused ? mxLabels.play : mxLabels.pause); pause.textContent = paused ? '▷' : 'Ⅱ';
      if (!paused && !hovered && !slider.contains(document.activeElement) && !document.hidden) timer = setInterval(() => show(current + 1), 5500);
    };
    $('[data-prev]', slider).addEventListener('click', () => { show(current - 1); sync(); });
    $('[data-next]', slider).addEventListener('click', () => { show(current + 1); sync(); });
    dots.forEach(dot => dot.addEventListener('click', () => { show(Number(dot.dataset.slideTo)); sync(); }));
    pause.addEventListener('click', () => { manualPause = !manualPause; sync(); });
    slider.addEventListener('mouseenter', () => { hovered = true; sync(); });
    slider.addEventListener('mouseleave', () => { hovered = false; sync(); });
    slider.addEventListener('focusin', stop); slider.addEventListener('focusout', () => setTimeout(sync, 0));
    slider.addEventListener('touchstart', e => { touchStart = e.changedTouches[0].clientX; }, { passive: true });
    slider.addEventListener('touchend', e => { const delta = e.changedTouches[0].clientX - touchStart; if (Math.abs(delta) > 50) { show(current + (delta < 0 ? 1 : -1)); sync(); } }, { passive: true });
    document.addEventListener('visibilitychange', sync); reduced.addEventListener('change', sync); sync();
  });
  $$('[data-gallery-src]').forEach(button => button.addEventListener('click', () => {
    const img = $('#main-product-image'); img.src = button.dataset.gallerySrc; img.removeAttribute('srcset'); img.alt = button.dataset.galleryAlt;
    $('[data-gallery-main]').href = button.dataset.galleryFull;
    $$('[data-gallery-src]').forEach(item => item.setAttribute('aria-pressed', String(item === button)));
  }));
  $('[data-gallery-main]')?.addEventListener('click', e => { e.preventDefault(); const dialog = $('.image-dialog'); const img = $('img', dialog); img.src = e.currentTarget.href; img.alt = $('#main-product-image').alt; dialog.showModal(); });
  const top = $('.back-top');
  const updateTop = () => { if (top) top.hidden = window.scrollY < 600; };
  window.addEventListener('scroll', updateTop, { passive: true }); updateTop();
  top?.addEventListener('click', () => { window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' }); $('.skip-link')?.focus({ preventScroll: true }); });
  if ($('.floating-contact')) document.body.classList.add('has-floating-contact');
})();
