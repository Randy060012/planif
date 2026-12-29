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

  // Un formulaire n'est envoyé qu'une fois.
  document.addEventListener('submit', event => {
    if (event.defaultPrevented || event.target.method !== 'post') return;
    setTimeout(() => all('button[type=submit]', event.target).forEach(button => { button.disabled = true; button.setAttribute('aria-busy', 'true'); }));
  });
  window.addEventListener('pageshow', event => {
    if (event.persisted) all('button[aria-busy]').forEach(button => { button.disabled = false; button.removeAttribute('aria-busy'); });
  });
})();
