(() => {
  const toggle = document.querySelector('.sidebar-toggle');
  if (toggle) {
    const setCollapsed = collapsed => {
      document.body.classList.toggle('sidebar-collapsed', collapsed);
      toggle.setAttribute('aria-expanded', String(!collapsed));
      toggle.setAttribute('aria-label', collapsed ? 'Développer le menu' : 'Réduire le menu');
    };
    try { setCollapsed(localStorage.getItem('sillage-sidebar') === 'collapsed'); } catch {}
    toggle.addEventListener('click', () => {
      const collapsed = !document.body.classList.contains('sidebar-collapsed');
      setCollapsed(collapsed);
      try { localStorage.setItem('sillage-sidebar', collapsed ? 'collapsed' : 'open'); } catch {}
    });
  }
  const board = document.querySelector('.pipeline-board');
  if (board) {
    let card = null;
    board.addEventListener('dragstart', e => {
      card = e.target.closest('.pipeline-card');
      if (!card || e.target.closest('select,button,form')) { e.preventDefault(); return; }
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/plain', card.querySelector('a').textContent);
      card.classList.add('dragging');
    });
    const clear = () => {
      card?.classList.remove('dragging');
      board.querySelectorAll('.drop-target').forEach(el => el.classList.remove('drop-target'));
      card = null;
    };
    board.addEventListener('dragover', e => {
      const column = e.target.closest('.pipeline-column');
      if (!card || !column) return;
      e.preventDefault();
      board.querySelectorAll('.drop-target').forEach(el => el.classList.remove('drop-target'));
      column.classList.add('drop-target');
    });
    board.addEventListener('drop', e => {
      const column = e.target.closest('.pipeline-column');
      if (!card || !column) return;
      e.preventDefault();
      const form = card.querySelector('form');
      const index = [...board.querySelectorAll('.pipeline-column')].indexOf(column);
      if (form && column !== card.closest('.pipeline-column')) {
        form.querySelector('select').value = String(index);
        form.requestSubmit();
      }
      clear();
    });
    board.addEventListener('dragend', clear);
  }
  const chat = document.querySelector('.chat-form');
  if (chat) {
    const suggestions = document.createElement('div');
    suggestions.className = 'chat-suggestions';
    for (const text of ['Qui relancer aujourd’hui ?', 'Quels leads sont inactifs depuis 30 jours ?', 'Résume les conversions de l’équipe']) {
      const button = document.createElement('button');
      button.type = 'button';
      button.textContent = text;
      button.addEventListener('click', () => {
        chat.querySelector('textarea').value = text;
        chat.requestSubmit();
        suggestions.remove();
      });
      suggestions.append(button);
    }
    chat.before(suggestions);
  }
})();
