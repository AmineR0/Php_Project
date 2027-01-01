(() => {
  const launch = document.querySelector('.chat-launch');
  const panel = document.querySelector('.chat-panel');
  if (!launch || !panel) return;
  const form = panel.querySelector('form'), input = panel.querySelector('textarea');
  const log = panel.querySelector('.chat-log'), send = form.querySelector('button');
  const messages = [];
  let busy = false;
  function toggle(open) {
    panel.hidden = !open;
    launch.setAttribute('aria-expanded', String(open));
    (open ? input : launch).focus();
  }
  function bubble(text, kind) {
    const p = document.createElement('p');
    p.className = 'chat-bubble ' + kind;
    p.textContent = text;
    log.append(p);
    log.scrollTop = log.scrollHeight;
    return p;
  }
  function proposalCard(proposal) {
    if (!proposal || typeof proposal !== 'object') return;
    const type = proposal.type;
    const allowedMap = {
      create: ['name','email','phone','company','stage'],
      stage: ['id','stage'],
      schedule: ['id','kind','scheduled','detail'],
      edit: ['id','name','company','email','phone','source','notes'],
      archive: ['id','archived'],
      done: ['id','aid'],
      search: ['q','stage']
    };
    if (!Object.hasOwn(allowedMap,type)) return;
    const allowed = allowedMap[type];
    const fields = {};
    for (const key of allowed) {
      const value = proposal[key];
      if (typeof value === 'string' || typeof value === 'number') fields[key] = String(value).slice(0,3000);
    }
    if (!['create','search'].includes(type) && !/^[1-9]\d*$/.test(fields.id || '')) return;
    if (type === 'create' && !fields.name) return;
    if (type === 'done' && !/^[1-9]\d*$/.test(fields.aid || '')) return;
    if (type === 'archive' && !['0','1'].includes(fields.archived)) return;
    const card = document.createElement('div');
    card.className = 'chat-proposal';
    const title = document.createElement('b');
    title.textContent = {create:'Créer un lead',stage:'Modifier le statut',schedule:'Planifier un suivi',edit:'Modifier un lead',archive:fields.archived === '1' ? 'Archiver un lead' : 'Restaurer un lead',done:'Terminer un suivi',search:'Rechercher des leads'}[type];
    card.append(title);
    const description = document.createElement('p');
    description.textContent = Object.entries(fields).map(([k,v]) => k + ': ' + v).join(' · ');
    card.append(description);
    if (type === 'search') {
      const link = document.createElement('a');
      const params = new URLSearchParams({p:'leads'});
      if (fields.q) params.set('q',fields.q);
      if (Object.hasOwn(fields,'stage')) params.set('stage',fields.stage);
      link.href = location.pathname + '?' + params.toString();
      link.textContent = 'Ouvrir les résultats';
      card.append(link); log.append(card);
      log.scrollTop = log.scrollHeight;
      return;
    }
    const submit = document.createElement('form');
    submit.method = 'post';
    submit.action = location.pathname + (type === 'create' ? '' : '?id=' + fields.id);
    function hidden(name, value) {
      const el = document.createElement('input');
      el.type = 'hidden'; el.name = name; el.value = value; submit.append(el);
    }
    hidden('token', form.elements.token.value);
    hidden('action', {create:'save',stage:'stage',schedule:'activity',edit:'chat_edit',archive:'set_archive',done:'done'}[type]);
    for (const [key,value] of Object.entries(fields)) if (key !== 'id') hidden(key,value);
    if (type === 'create') {
      hidden('owner',form.dataset.owner);
      if (!('stage' in fields)) hidden('stage','0');
    }
    const button = document.createElement('button');
    button.type = 'submit'; button.textContent = 'Confirmer';
    submit.append(button); card.append(submit); log.append(card);
    log.scrollTop = log.scrollHeight;
  }
  launch.addEventListener('click', () => toggle(panel.hidden));
  panel.querySelector('.chat-close').addEventListener('click', () => toggle(false));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) toggle(false); });
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text || busy) return;
    busy = true; send.disabled = true; input.value = '';
    bubble(text, 'mine');
    const waiting = bubble('Réponse en cours…', 'waiting');
    const pending = [...messages, {role:'user', content:text}].slice(-11);
    try {
      const body = new URLSearchParams({action:'chat', token:form.elements.token.value, messages:JSON.stringify(pending)});
      const response = await fetch(location.pathname, {method:'POST', body});
      const data = await response.json();
      if (!response.ok || !data.reply) throw new Error();
      waiting.remove();
      bubble(data.reply, 'reply');
      proposalCard(data.proposal);
      messages.splice(0, messages.length, ...pending, {role:'assistant',content:data.reply.slice(0,4000)});
      if (messages.length > 12) messages.splice(0, messages.length - 12);
    } catch {
      waiting.textContent = 'Connexion impossible. Vérifiez la configuration OpenRouter et réessayez.';
      input.value = text;
    } finally { busy = false; send.disabled = false; input.focus(); }
  });
})();
