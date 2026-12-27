// The "Write a prescription" page: a picked medicine becomes a line for the doctor's own dose and directions.
const form = document.getElementById('prescription');

// textContent only: nothing from an answer is read as HTML.
const el = (tag, props = {}, ...children) => {
  const node = Object.assign(document.createElement(tag), props);
  node.append(...children);
  return node;
};

if (form) {
  const lines = document.getElementById('lines');
  const status = document.getElementById('save-status');
  const search = document.getElementById('medicine');
  let count = 0;

  search.required = true; // until there is a line

  const field = (name, label, required) => {
    const id = `${name}-${count}`;
    return el('div', { className: 'field' }, el('label', { htmlFor: id, textContent: label }), el('input', { id, name, maxLength: 500, required, autocomplete: 'off' }));
  };

  document.getElementById('search').addEventListener('pick', ({ detail }) => {
    count += 1;
    const remove = el('button', { className: 'button quiet', type: 'button', textContent: 'Remove', ariaLabel: `Remove ${detail.product_name}` });
    const line = el(
      'fieldset',
      {},
      el('legend', { textContent: detail.product_name }),
      el('p', { className: 'hint', textContent: [detail.generic_name, detail.manufacturer].filter(Boolean).join(', ') }),
      field('dose', 'Dose, in your words', true),
      field('directions', 'Directions', false),
      remove,
    );
    line.dataset.uuid = detail.uuid;
    line.dataset.name = detail.product_name;
    remove.addEventListener('click', () => {
      line.remove();
      search.required = !lines.children.length;
      search.focus();
    });
    lines.append(line);
    search.value = '';
    search.required = false;
    status.textContent = '';
    line.querySelector('input').focus();
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!lines.children.length) {
      status.textContent = 'Pick a medicine from the list first.';
      return;
    }
    const button = form.querySelector('[type=submit]');
    button.disabled = true;
    try {
      const res = await fetch('/prescriptions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          patient_ref: document.getElementById('patient').value,
          lines: [...lines.children].map((line) => ({
            uuid: line.dataset.uuid,
            product_name: line.dataset.name,
            dose: line.querySelector('[name=dose]').value,
            directions: line.querySelector('[name=directions]').value,
          })),
        }),
      });
      const data = await res.json();
      if (res.ok) location.assign(`/prescriptions/${data.id}/page`);
      else status.textContent = `Not saved: ${data.error}`;
    } catch {
      status.textContent = 'Not saved: there was no answer. Try again.';
    }
    button.disabled = false;
  });
}
