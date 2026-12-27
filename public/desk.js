// The app works without this file. It only adds shortcuts and small comforts.
for (const el of document.querySelectorAll('[data-autosubmit]')) {
  el.addEventListener('change', () => el.form.requestSubmit());
}

for (const form of document.querySelectorAll('form')) {
  form.addEventListener('submit', (event) => {
    const file = form.querySelector('input[type=file]')?.files[0];
    const max = Number(form.dataset.maxMb);
    if (file && max && file.size > max * 1024 * 1024) {
      event.preventDefault();
      alert(`That file is too big. The limit is ${max} MB.`);
      return;
    }
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) {
      event.preventDefault();
      return;
    }
    // Wait a tick so the clicked button's value is still sent.
    setTimeout(() => {
      for (const button of form.querySelectorAll('button')) button.disabled = true;
      const main = form.querySelector('button');
      if (form.dataset.busy && main) main.textContent = form.dataset.busy;
    });
  });
}
// Coming back with the browser's Back button should not leave dead buttons.
addEventListener('pageshow', (event) => event.persisted && location.reload());

const list = document.querySelector('.list');
const active = list?.querySelector('[aria-current]');
if (active) {
  list.scrollTop = active.offsetTop - list.clientHeight / 3;

  addEventListener('keydown', (event) => {
    if (event.ctrlKey || event.metaKey || event.altKey || event.repeat) return;
    if (event.target.closest('input, select, textarea, video')) return;
    const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
    if (step) {
      const links = [...list.querySelectorAll('a')];
      const next = links[links.indexOf(active) + step];
      if (next) { event.preventDefault(); next.click(); }
      return;
    }
    document.querySelector(`[data-key="${CSS.escape(event.key.toLowerCase())}"]`)?.click();
  });
}

for (const button of document.querySelectorAll('[data-copy]')) {
  button.addEventListener('click', async () => {
    await navigator.clipboard.writeText(button.dataset.copy);
    button.textContent = 'Copied';
  });
}

const pay = document.querySelector('[data-pay]');
if (pay) {
  const boxes = [...pay.querySelectorAll('[name="payouts[]"]:not(:disabled)')];
  const all = pay.querySelector('[data-pay-all]');
  const total = pay.querySelector('[data-pay-total]');
  const money = (cents) => (cents / 100).toLocaleString('en-US', { minimumFractionDigits: cents % 100 ? 2 : 0 });
  const symbol = pay.dataset.symbol;
  const update = () => {
    const on = boxes.filter((box) => box.checked);
    const cents = on.reduce((sum, box) => sum + Number(box.dataset.cents), 0);
    total.textContent = on.length ? `${on.length} ticked, ${symbol}${money(cents)}` : 'Tick the creators you have paid.';
    all.checked = on.length > 0 && on.length === boxes.length;
    all.indeterminate = on.length > 0 && on.length < boxes.length;
  };
  all.addEventListener('change', () => { boxes.forEach((box) => { box.checked = all.checked; }); update(); });
  boxes.forEach((box) => box.addEventListener('change', update));
  update();
}
