/* Native, keyboard-accessible evidence dialog. Plain links remain usable without JS. */
(() => {
 'use strict';
 const links = [...document.querySelectorAll('.syzerma-photo')];
 if (!links.length || typeof HTMLDialogElement === 'undefined') return;
 const dialog = document.createElement('dialog'); dialog.className = 'syzerma syzerma-dialog'; dialog.setAttribute('aria-label', syzermaText.position);
 const header = document.createElement('div'); header.className = 'syzerma-dialog-header';
 const position = document.createElement('strong'); const close = document.createElement('button'); close.type = 'button'; close.textContent = syzermaText.close || 'Close';
 const image = document.createElement('img'); const status = document.createElement('p'); status.setAttribute('aria-live', 'polite');
 const footer = document.createElement('div'); footer.className = 'syzerma-dialog-footer';
 const previous = document.createElement('button'); previous.type = 'button'; previous.textContent = syzermaText.previous || 'Previous';
 const next = document.createElement('button'); next.type = 'button'; next.textContent = syzermaText.next || 'Next';
 header.append(position, close); footer.append(previous, next); dialog.append(header, status, image, footer); document.body.append(dialog);
 let index = 0; let origin;
 const show = value => {
  index = value; const thumbnail = links[index].querySelector('img'); position.textContent = syzermaText.position + ' ' + (index + 1) + ' / ' + links.length;
  status.textContent = syzermaText.loading; image.hidden = true; image.alt = thumbnail ? thumbnail.alt : position.textContent;
  image.onload = () => { image.hidden = false; status.textContent = ''; }; image.onerror = () => { status.textContent = syzermaText.failed; image.hidden = true; };
  image.src = links[index].href; previous.disabled = index === 0; next.disabled = index === links.length - 1;
 };
 links.forEach((link, i) => link.addEventListener('click', event => { event.preventDefault(); origin = link; show(i); dialog.showModal(); close.focus(); }));
 close.addEventListener('click', () => dialog.close()); previous.addEventListener('click', () => show(index - 1)); next.addEventListener('click', () => show(index + 1));
 dialog.addEventListener('keydown', event => { if (event.key === 'ArrowLeft' && index > 0) { event.preventDefault(); show(index - 1); } if (event.key === 'ArrowRight' && index < links.length - 1) { event.preventDefault(); show(index + 1); } });
 dialog.addEventListener('close', () => { if (origin) origin.focus(); });
})();
