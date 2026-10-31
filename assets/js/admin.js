/* Enhancements only; server-side authorization, versioning and operation claims govern actions. */
(() => {
 'use strict';
 document.querySelectorAll('.syzerma form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
  if (!window.confirm(form.dataset.confirm || syzermaText.confirm)) { event.preventDefault(); return; }
  if (form.checkValidity()) { form.setAttribute('aria-busy', 'true'); }
 }));
})();
