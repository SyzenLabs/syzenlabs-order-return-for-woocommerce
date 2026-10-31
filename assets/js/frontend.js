/* Progressive form validation and private photo previews. No transport or payment logic. */
(() => {
 'use strict';
 const form = document.querySelector('.syzerma form[enctype="multipart/form-data"]');
 if (!form) return;
 const input = form.querySelector('input[type="file"]');
 let urls = [];
 if (input) {
  const previews = form.querySelector('.syzerma-previews');
  const error = document.createElement('p'); error.id = 'syzerma-photo-error'; error.setAttribute('role', 'alert');
  input.after(error); input.setAttribute('aria-describedby', 'syzerma-photo-help syzerma-photo-error');
  const render = () => {
   urls.forEach(URL.revokeObjectURL); urls = []; previews.replaceChildren(); error.textContent = ''; input.setCustomValidity('');
   if (input.files.length > 3 || [...input.files].some(f => f.size > Number(input.dataset.maxBytes || 2097152))) {
    error.textContent = input.dataset.limitMessage || 'Choose up to three photos within the upload limit.'; input.setCustomValidity(error.textContent);
   }
   [...input.files].forEach((file, index) => {
    const figure = document.createElement('figure'); const img = document.createElement('img'); const url = URL.createObjectURL(file); urls.push(url); img.src = url; img.alt = file.name;
    figure.append(img);
    if (typeof DataTransfer === 'function') {
     const remove = document.createElement('button'); remove.type = 'button'; remove.textContent = syzermaText.remove + ' ' + (index + 1);
     remove.addEventListener('click', () => { const list = new DataTransfer(); [...input.files].filter((_, i) => i !== index).forEach(f => list.items.add(f)); input.files = list.files; render(); input.focus(); }); figure.append(remove);
    }
    previews.append(figure);
   });
  };
  input.addEventListener('change', render); window.addEventListener('pagehide', () => urls.forEach(URL.revokeObjectURL));
 }
 form.addEventListener('submit', event => {
  const boxes = [...form.querySelectorAll('input[name="items[]"]')];
  if (boxes.length && !boxes.some(b => b.checked)) {
   event.preventDefault(); let summary = form.querySelector('.syzerma-error');
   if (!summary) { summary = document.createElement('div'); summary.className = 'syzerma-notice syzerma-error'; summary.tabIndex = -1; summary.setAttribute('role', 'alert'); form.prepend(summary); }
   summary.textContent = form.dataset.selectionError || 'Select at least one product line.'; summary.focus(); return;
  }
  if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); return; }
  form.setAttribute('aria-busy', 'true'); const button = form.querySelector('button[type="submit"]'); if (button) button.disabled = true;
 });
})();
