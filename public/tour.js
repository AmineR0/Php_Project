(() => {
  const dialog = document.querySelector('.tour-dialog');
  if (!dialog || typeof dialog.show !== 'function') return;
  const count = dialog.querySelector('.tour-count');
  const title = dialog.querySelector('#tour-title');
  const copy = dialog.querySelector('.tour-copy');
  const next = dialog.querySelector('.tour-next');
  const back = dialog.querySelector('.tour-back');
  const progress = dialog.querySelector('progress');
  const page = document.body.dataset.page;
  const common = ['.brand', 'nav', '.tour-restart'];
  const specific = {
    home: ['.new-lead', '.profile', '.metrics', '.chart', '.dashboard-today', '.lead-list'],
    leads: ['.new-lead', '.filters', '.lead-list'],
    archive: ['.filters', '.lead-list'],
    agenda: ['.agenda-panel'],
    board: ['.pipeline-board'],
    detail: ['.lead-form', '.activity-history'],
    users: ['.user-list']
  };
  let steps = [], index = 0, target = null, opener = null;
  const key = 'sillage-tour-v3-done';
  function stored() { try { return localStorage.getItem(key) === '1'; } catch { return false; } }
  function remember() { try { localStorage.setItem(key, '1'); } catch {} }
  function clear() {
    target?.classList.remove('tour-target');
    target = null;
  }
  function collect() {
    let definitions;
    try { definitions = JSON.parse(dialog.dataset.steps || '[]'); } catch { return []; }
    const selectors = [...common, ...(specific[page] || [])];
    return selectors.flatMap(selector => {
      const definition = definitions.find(row => row[0] === selector);
      const element = [...document.querySelectorAll(selector)].find(el => el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden');
      return definition && element ? [{ element, heading: definition[1], text: definition[2] }] : [];
    });
  }
  function place() {
    if (!target || !dialog.open) return;
    const rect = target.getBoundingClientRect();
    const panel = dialog.getBoundingClientRect();
    const gap = 12;
    const overlaps = (x, y) => Math.max(0, Math.min(x + panel.width, rect.right) - Math.max(x, rect.left)) *
      Math.max(0, Math.min(y + panel.height, rect.bottom) - Math.max(y, rect.top));
    const right = Math.max(gap, innerWidth - panel.width - gap);
    const bottom = Math.max(gap, innerHeight - panel.height - gap);
    const candidates = [[right,bottom],[right,gap],[gap,bottom],[gap,gap]];
    candidates.sort((a,b) => overlaps(...a) - overlaps(...b));
    const [x,y] = candidates[0];
    dialog.style.left = x + 'px';
    dialog.style.top = y + 'px';
    dialog.style.right = 'auto';
    dialog.style.bottom = 'auto';
  }
  function showStep() {
    clear();
    const step = steps[index];
    target = step.element;
    target.classList.add('tour-target');
    count.textContent = `Étape ${index + 1} sur ${steps.length}`;
    title.textContent = step.heading;
    copy.textContent = step.text;
    progress.max = steps.length;
    progress.value = index + 1;
    back.disabled = index === 0;
    next.textContent = index === steps.length - 1 ? 'Terminer' : 'Suivant';
    target.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'instant' });
    place();
  }
  function finish() {
    if (!dialog.open) return;
    dialog.close();
    clear();
    remember();
    opener?.focus({ preventScroll: true });
  }
  function start(button) {
    if (dialog.open) return;
    steps = collect();
    if (!steps.length) return;
    opener = button || document.querySelector('.tour-restart');
    index = 0;
    dialog.show();
    showStep();
    next.focus({ preventScroll: true });
  }
  document.querySelector('.tour-restart')?.addEventListener('click', e => start(e.currentTarget));
  next.addEventListener('click', () => {
    if (index === steps.length - 1) finish();
    else { index++; showStep(); }
  });
  back.addEventListener('click', () => { if (index > 0) { index--; showStep(); } });
  dialog.querySelector('.tour-skip').addEventListener('click', finish);
  document.addEventListener('keydown', e => {
    if (!dialog.open) return;
    if (e.key === 'Escape') { e.preventDefault(); finish(); }
  });
  window.addEventListener('resize', place);
  window.addEventListener('scroll', place, { passive: true });
  if (page === 'home' && !stored()) start();
})();
