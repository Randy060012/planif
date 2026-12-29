/* Page d'affectation : le serveur recalcule durée, total et alertes pendant la saisie. */
(() => {
  const form = document.getElementById('affectation');
  const field = name => form.elements[name];
  const templates = [...form.querySelectorAll('input[name=template_id]')];
  let timer, request;

  const refresh = async () => {
    request?.abort();
    request = new AbortController();
    const query = new URLSearchParams();
    for (const [name, value] of new FormData(form)) if (value !== '' && !['_token', '_method', 'business_id', 'notes', 'template_id'].includes(name)) query.append(name, value);
    if (form.dataset.shift) query.set('shift', form.dataset.shift);
    try {
      const response = await fetch(form.dataset.preview + '?' + query, { signal: request.signal, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (!response.ok) return;
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const focused = document.activeElement?.id;
      for (const part of page.querySelectorAll('[data-part]')) form.querySelector(`[data-target=${part.dataset.part}]`).replaceChildren(...part.childNodes);
      if (focused?.startsWith('jour-')) document.getElementById(focused)?.focus();
    } catch (error) { if (error.name !== 'AbortError') console.warn(error); }
  };
  const later = () => { clearTimeout(timer); timer = setTimeout(refresh, 250); };

  form.addEventListener('change', event => {
    const { name, dataset, value } = event.target;
    if (name === 'employee_id') field('site_id').value = event.target.selectedOptions[0].dataset.site || '';
    if (name === 'template_id' && value) {
      field('starts_at_time').value = dataset.start;
      field('ends_at_time').value = dataset.end;
      field('break_minutes').value = dataset.break;
    }
    if (name === 'week') {
      // Les mêmes jours de la semaine choisie.
      const monday = new Date(value + 'T00:00:00Z');
      [...form.querySelectorAll('input[name="days[]"]')].forEach((day, index) => { day.value = new Date(+monday + index * 864e5).toISOString().slice(0, 10); });
    }
    if (name !== 'notes') later();
  });
  form.addEventListener('input', event => {
    // Un horaire retouché n'est plus celui du modèle.
    if (['starts_at_time', 'ends_at_time', 'break_minutes'].includes(event.target.name)) { templates.at(-1).checked = true; later(); }
  });
})();
