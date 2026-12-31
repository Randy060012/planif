/* Planning RH : comportements communs. Aucune dépendance. Tout reste utilisable sans JavaScript. */
(() => {
  const all = (selector, root = document) => [...root.querySelectorAll(selector)];

  // Menu : déplié ou replié sur grand écran (gardé dans un cookie), tiroir sur petit écran.
  const nav = document.querySelector('[data-nav]');
  const shell = document.querySelector('[data-shell]');
  const drawer = document.querySelector('[data-menu]');
  const setDrawer = open => {
    shell.classList.toggle('is-open', open);
    drawer.setAttribute('aria-expanded', String(open));
    if (open) nav.classList.remove('rh-nav--rail');
  };
  document.querySelector('[data-nav-toggle]')?.addEventListener('click', event => {
    if (shell.classList.contains('is-open')) { setDrawer(false); drawer.focus(); return; }
    const rail = nav.classList.toggle('rh-nav--rail');
    event.currentTarget.setAttribute('aria-label', rail ? 'Déplier le menu' : 'Replier le menu');
    document.cookie = `menu=${rail ? 'rail' : 'large'}; path=/; max-age=31536000; samesite=lax`;
  });
  drawer?.addEventListener('click', () => { setDrawer(!shell.classList.contains('is-open')); nav.querySelector('a')?.focus(); });

  document.addEventListener('click', event => {
    all('[data-dropdown][open]').forEach(menu => { if (!menu.contains(event.target)) menu.open = false; });
    if (shell?.classList.contains('is-open') && !nav.contains(event.target) && !drawer.contains(event.target)) setDrawer(false);
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    all('[data-dropdown][open]').forEach(menu => { menu.open = false; menu.querySelector('summary').focus(); });
    if (shell?.classList.contains('is-open')) { setDrawer(false); drawer.focus(); }
  });

  all('[data-toast]').forEach(toast => setTimeout(() => toast.remove(), 6000));

  // Lien à copier.
  all('[data-copy]').forEach(button => button.addEventListener('click', async () => {
    const field = document.getElementById(button.dataset.copy);
    field.select();
    try { await navigator.clipboard.writeText(field.value); button.textContent = 'Copié'; } catch { button.textContent = 'Appuyez sur Ctrl+C'; }
  }));

  // Filtres envoyés dès qu'ils changent.
  document.addEventListener('change', event => {
    const form = event.target.closest('form[data-autosubmit]');
    if (form) form.requestSubmit();
  });
  all('[data-autosubmit] [data-nojs]').forEach(button => { button.hidden = true; });

  all('[data-print]').forEach(button => button.addEventListener('click', () => window.print()));

  // Confirmation : <form data-confirm="Question ?" data-confirm-button="Annuler l'affectation">.
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.dataset.confirm || form.dataset.confirmed) return;
    event.preventDefault();
    const dialog = document.createElement('dialog');
    dialog.className = 'rh-card rh-dialog app-dialog';
    const title = document.createElement('h2');
    title.className = 'rh-section'; title.textContent = form.dataset.confirm; title.id = 'confirmation-titre';
    dialog.setAttribute('aria-labelledby', title.id);
    const text = document.createElement('p');
    text.textContent = form.dataset.confirmText || 'Cette action est enregistrée dans le journal d’audit.';
    const row = document.createElement('div');
    row.className = 'rh-row';
    const button = (label, kind, action) => {
      const element = document.createElement('button');
      element.type = 'button'; element.className = 'rh-btn rh-btn--' + kind; element.textContent = label;
      element.addEventListener('click', action);
      return element;
    };
    row.append(
      button('Retour', 'secondary', () => dialog.close()),
      button(form.dataset.confirmButton || 'Confirmer', 'danger', () => { form.dataset.confirmed = '1'; dialog.close(); form.requestSubmit(); }),
    );
    dialog.append(title, text, row);
    dialog.addEventListener('close', () => dialog.remove());
    document.body.append(dialog);
    dialog.showModal();
  });

  // Formulaire court : <a data-modal href="/contrats/creer"> ouvre la page du formulaire dans une fenêtre.
  // Sans JavaScript, ou si la page ne se charge pas, le lien reste un lien.
  document.addEventListener('click', async event => {
    const link = event.target.closest('a[data-modal]');
    if (!link || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (link.getAttribute('aria-busy')) return;
    link.setAttribute('aria-busy', 'true');
    let form;
    try {
      const response = await fetch(link.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
      if (response.ok) form = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('form.app-form');
    } catch { /* le lien s'ouvre normalement */ }
    link.removeAttribute('aria-busy');
    if (form) openModal(document.adoptNode(form)); else location.href = link.href;
  });

  const openModal = form => {
    const dialog = document.createElement('dialog');
    dialog.className = 'rh-card app-dialog app-modal';
    const title = document.createElement('h2');
    title.className = 'rh-title'; title.id = 'fenetre-titre'; title.textContent = form.querySelector('h1').textContent;
    form.querySelector('h1').replaceWith(title);
    dialog.setAttribute('aria-labelledby', title.id);
    const back = form.querySelector('.rh-actions a');
    const close = document.createElement('button');
    close.type = 'button'; close.className = back.className; close.textContent = 'Fermer';
    close.addEventListener('click', () => dialog.close());
    back.replaceWith(close);
    form.addEventListener('submit', event => { event.preventDefault(); sendModal(form); });
    dialog.append(form);
    dialog.addEventListener('close', () => dialog.remove());
    document.body.append(dialog);
    dialog.showModal();
    form.querySelector('.rh-input')?.focus();
  };

  const sendModal = async form => {
    const button = form.querySelector('button[type=submit]');
    if (button.disabled) return;
    all('[data-modal-error]', form).forEach(error => error.remove());
    all('[aria-invalid]', form).forEach(field => { field.removeAttribute('aria-invalid'); field.removeAttribute('aria-errormessage'); });
    button.disabled = true;
    let message = 'L’envoi a échoué. Vérifiez votre connexion, puis réessayez.';
    try {
      const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin', redirect: 'manual' });
      // Enregistré : la liste se recharge, avec sa recherche, ses filtres et le message du serveur.
      if (response.type === 'opaqueredirect' || response.ok) { location.reload(); return; }
      message = 'Rien n’a été enregistré. Rechargez la page, puis réessayez.';
      if (response.status === 422) {
        for (const [name, texts] of Object.entries((await response.json()).errors)) showError(form, name, texts[0]);
        const first = form.querySelector('[aria-invalid]');
        if (first) { first.focus(); message = null; }
      }
    } catch { /* message de connexion */ }
    if (message) {
      const alert = document.createElement('p');
      alert.className = 'rh-error'; alert.dataset.modalError = ''; alert.setAttribute('role', 'alert'); alert.textContent = message;
      form.querySelector('.rh-actions').before(alert);
    }
    button.disabled = false;
  };

  const showError = (form, name, text) => {
    const field = form.elements[name];
    const input = field instanceof RadioNodeList ? field[0] : field;
    if (!input) return;
    const error = document.createElement('p');
    error.className = 'rh-error'; error.dataset.modalError = ''; error.id = `${name}-erreur`; error.setAttribute('role', 'alert'); error.textContent = text;
    input.setAttribute('aria-invalid', 'true'); input.setAttribute('aria-errormessage', error.id);
    (input.closest('fieldset') || input.closest('.rh-field')).append(error);
  };

  // Un formulaire n'est envoyé qu'une fois.
  document.addEventListener('submit', event => {
    if (event.defaultPrevented || event.target.method !== 'post') return;
    setTimeout(() => all('button[type=submit]', event.target).forEach(button => { button.disabled = true; button.setAttribute('aria-busy', 'true'); }));
  });
  window.addEventListener('pageshow', event => {
    if (event.persisted) all('button[aria-busy]').forEach(button => { button.disabled = false; button.removeAttribute('aria-busy'); });
  });
})();
