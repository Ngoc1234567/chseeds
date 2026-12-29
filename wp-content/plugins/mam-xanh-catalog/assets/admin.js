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
