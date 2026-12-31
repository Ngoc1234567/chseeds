/* global wp, mxcMedia */
document.addEventListener('click', (event) => {
  const pick = event.target.closest('.mxc-pick');
  const clear = event.target.closest('.mxc-clear');
  if (!pick && !clear) return;
  const wrapper = event.target.closest('.mxc-media');
  const input = wrapper.querySelector('input');
  const preview = wrapper.querySelector('.mxc-preview');
  if (clear) { input.value = ''; preview.replaceChildren(); return; }
  const frame = wp.media({ title: mxcMedia.title, button: { text: mxcMedia.button }, library: { type: 'image' }, multiple: input.dataset.multiple === '1' });
  frame.on('select', () => {
    const selected = frame.state().get('selection').toJSON();
    input.value = selected.map(item => item.id).join(','); preview.replaceChildren();
    selected.forEach(item => { const image = document.createElement('img'); image.src = item.sizes?.thumbnail?.url || item.url; image.width = 80; image.height = 80; image.alt = item.alt || ''; preview.append(image); });
  });
  frame.open();
});

// Page-owned banner rows: names follow visual order when adding/removing/reordering.
document.addEventListener('click', (event) => {
  const button = event.target.closest('.mxc-add-home-slide,.mxc-remove-home-slide,.mxc-slide-up,.mxc-slide-down');
  if (!button) return;
  const list = document.querySelector('.mxc-home-slides');
  const row = button.closest('.mxc-home-slide');
  if (button.matches('.mxc-add-home-slide')) {
    if (list.children.length >= 10) return;
    const fragment = document.querySelector('#mxc-home-slide-template').content.cloneNode(true);
    fragment.querySelector('details').open = true;
    list.append(fragment);
  } else if (button.matches('.mxc-remove-home-slide')) {
    row.remove();
  } else if (button.matches('.mxc-slide-up') && row.previousElementSibling) {
    list.insertBefore(row, row.previousElementSibling);
  } else if (button.matches('.mxc-slide-down') && row.nextElementSibling) {
    list.insertBefore(row.nextElementSibling, row);
  }
  [...list.children].forEach((item, index) => {
    item.querySelector('summary').textContent = `Banner ${index + 1}`;
    item.querySelectorAll('[name]').forEach(input => {
      input.name = input.name.replace(/mxc_home_slides\[[^\]]+\]/, `mxc_home_slides[${index}]`);
    });
    item.querySelector('.mxc-slide-up').disabled = index === 0;
    item.querySelector('.mxc-slide-down').disabled = index === list.children.length - 1;
  });
  document.querySelector('.mxc-add-home-slide').disabled = list.children.length >= 10;
});
