/* Import des employés : champs obligatoires de l'étape 2 et suivi d'un traitement en file d'attente. */
(() => {
  const columns = [...document.querySelectorAll('[data-import-column]')];
  if (columns.length) {
    const next = document.querySelector('[data-import-next]');
    const check = () => {
      const chosen = columns.map(select => select.value).filter(Boolean);
      let ready = new Set(chosen).size === chosen.length;
      for (const line of document.querySelectorAll('[data-import-required]')) {
        const found = chosen.includes(line.dataset.importRequired);
        line.querySelector('[data-found]').hidden = !found;
        line.querySelector('[data-missing]').hidden = found;
        ready &&= found;
      }
      next.disabled = !ready;
    };
    // Un champ ne sert qu'à une colonne : le choisir ici le libère ailleurs.
    columns.forEach(select => select.addEventListener('change', () => {
      columns.forEach(other => { if (other !== select && select.value && other.value === select.value) other.value = ''; });
      check();
    }));
    check();
  }

  const box = document.querySelector('[data-import-progress]');
  if (box) {
    const poll = async () => {
      try {
        const response = await fetch(box.dataset.importProgress, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response.ok) return location.reload();
        const { done, percent } = await response.json();
        if (done) return location.reload();
        box.querySelector('progress').value = percent;
      } catch { /* coupure passagère : prochain essai dans deux secondes */ }
      setTimeout(poll, 2000);
    };
    setTimeout(poll, 2000);
  }
})();
