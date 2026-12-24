// Menu, dialogs and a guard against sending a form twice.
document.addEventListener('click', (e) => {
  const el = e.target.closest('[data-open],[data-close],[data-copy],[data-print],[data-dismiss-note]');
  if (!el) return;
  if ('dismissNote' in el.dataset) el.parentElement.classList.add('gone');
  if (el.dataset.open) {
    const box = document.getElementById(el.dataset.open);
    // data-fill='{"name":"value"}' puts the clicked row into a shared dialog.
    if (el.dataset.fill) for (const [name, value] of Object.entries(JSON.parse(el.dataset.fill))) {
      if (name === '_action') { box.querySelector('form').action = value; continue; }
      box.querySelectorAll(`[name="${name}"],[name="${name}[]"]`).forEach((input) => {
        if (input.type === 'checkbox') input.checked = Array.isArray(value) ? value.includes(input.value) : !!value;
        else if (input.type !== 'hidden' || name === 'item_id') input.value = value ?? '';
      });
      box.querySelectorAll(`[data-text="${name}"]`).forEach((n) => { n.textContent = value ?? ''; });
    }
    box.showModal();
  }
  if ('close' in el.dataset) el.closest('dialog').close();
  if (el.dataset.copy) { const i = document.getElementById(el.dataset.copy); i.select(); navigator.clipboard?.writeText(i.value); }
  if ('print' in el.dataset) window.print();
});
document.addEventListener('submit', (e) => {
  const form = e.target;
  if (form.dataset.sure && !confirm(form.dataset.sure)) { e.preventDefault(); return; }
  if (form.method === 'dialog' || form.method === 'get') return;
  if (form.dataset.sent) { e.preventDefault(); return; }
  form.dataset.sent = '1';
});
window.addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach((f) => delete f.dataset.sent));
document.addEventListener('change', (e) => { if ('auto' in e.target.dataset) e.target.form.requestSubmit(); });
document.querySelectorAll('.talk').forEach((t) => { t.scrollTop = t.scrollHeight; });
document.querySelector('dialog[data-failed]')?.showModal();

const toastNote = document.querySelector('.toast-note');
if (toastNote) setTimeout(() => toastNote.classList.add('gone'), 6000);
