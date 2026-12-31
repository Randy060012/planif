/* Planning RH : tables interactives, au-dessus de DataTables 3 (MIT, sans jQuery).
   <table class="rh-table" data-table> ; <th data-filter="Site"> ajoute un filtre ;
   <th data-orderable="false"> retire le tri ; <td data-order="42" data-search="Dépassement"> fixe la valeur.
   <table data-url="/employes/donnees"> confie recherche, tri et pagination au serveur. */
(() => {
  const langue = {
    search: 'Rechercher', searchPlaceholder: 'Rechercher', lengthMenu: '_MENU_ par page',
    info: '_START_ à _END_ sur _TOTAL_', infoEmpty: 'Aucun résultat', infoFiltered: '(_MAX_ au total)',
    zeroRecords: 'Aucun résultat. Modifiez la recherche ou les filtres.', emptyTable: 'Aucune donnée pour le moment.',
    loadingRecords: 'Chargement…', processing: 'Chargement…', thousands: ' ', decimal: ',',
    lengthLabels: { '-1': 'Tout' },
    paginate: { first: '«', previous: '‹', next: '›', last: '»' },
    aria: { orderable: ' : trier', orderableReverse: ' : inverser le tri', orderableRemove: ' : retirer le tri',
      paginate: { first: 'Première page', previous: 'Page précédente', next: 'Page suivante', last: 'Dernière page', number: 'Page ' } }
  };
  const valeur = td => (td.dataset.search ?? td.textContent).trim();
  const liste = (nom, valeurs, change) => {
    const s = document.createElement('select');
    s.className = 'rh-input'; s.setAttribute('aria-label', 'Filtrer : ' + nom);
    s.append(new Option(nom + ' : tous', ''), ...valeurs.map(v => new Option(v, v)));
    s.addEventListener('change', () => { s.classList.toggle('is-active', !!s.value); change(s.value); });
    return s;
  };
  // Filtres gardés d'une période à l'autre (data-memoire), le temps de l'onglet.
  const lire = cle => { try { return JSON.parse(sessionStorage.getItem(cle)) || {}; } catch { return {}; } };
  const garder = (cle, nom, x) => { if (cle) try { sessionStorage.setItem(cle, JSON.stringify({ ...lire(cle), [nom]: x })); } catch {} };
  const choisir = (s, x) => { if (x && [...s.options].some(o => o.value === x)) { s.value = x; s.dispatchEvent(new Event('change')); } };
  const creer = table => {
    if (table.dataset.ready) return;
    table.dataset.ready = '1';
    const filtres = [...table.tHead.rows[0].cells].map((th, i) => [th.dataset.filter, i]).filter(f => f[0]);
    const url = table.dataset.url;
    return new DataTable(table, {
      autoWidth: false, order: [], pageLength: +(table.dataset.page || 10), lengthMenu: url ? [10, 25, 50] : [10, 25, 50, -1],
      language: { ...langue, searchPlaceholder: table.dataset.recherche || langue.searchPlaceholder },
      layout: { topStart: 'search', topEnd: 'pageLength', bottomStart: 'info', bottomEnd: { paging: { firstLast: false } } },
      ...(url ? {
        serverSide: true, processing: true, ajax: url,
        // le serveur renvoie des cellules déjà échappées ; l'en-tête fixe leur format
        createdRow: (ligne, donnees, index, cellules) => cellules.forEach((td, i) => {
          const th = table.tHead.rows[0].cells[i];
          for (const classe of ['is-num', 'app-wrap']) td.classList.toggle(classe, th.classList.contains(classe));
          td.dataset.label = th.dataset.label ?? th.textContent.trim();
        })
      } : {}),
      // les lignes se partagent la hauteur seulement quand la page est pleine
      drawCallback() { const p = this.api().page.info(); const n = p.end - p.start; table.classList.toggle('is-full', n >= 6 && n >= Math.min(p.length < 0 ? p.recordsTotal : p.length, p.recordsTotal)); },
      initComplete() {
        const api = this.api(), barre = document.createElement('div'), cle = table.dataset.memoire, memoire = cle ? lire(cle) : {};
        barre.className = 'rh-filters';
        for (const [nom, i] of filtres) {
          const col = api.column(i);
          // data-multiple : la cellule contient plusieurs valeurs, « |Site Nord|Site Sud| »
          const th = col.header(), multiple = 'multiple' in th.dataset;
          const v = th.dataset.values ? th.dataset.values.split('|') : [...new Set(col.nodes().toArray().flatMap(td => multiple ? valeur(td).split('|') : [valeur(td)]))].filter(Boolean).sort((a, b) => a.localeCompare(b, 'fr'));
          const s = liste(nom, v, x => { garder(cle, nom, x); (multiple ? col.search(x && '|' + x + '|', { smart: false }) : col.search(x, { exact: !!x })).draw(); });
          barre.append(s);
          choisir(s, th.dataset.initial ?? memoire[nom]);
          // compteurs cliquables : <button data-table-filter="Résultat" data-value="Erreur" aria-controls="lignes">
          const boutons = [...document.querySelectorAll(`[data-table-filter="${nom}"][aria-controls="${table.id}"]`)];
          boutons.forEach(b => b.addEventListener('click', () => { s.value = s.value === b.dataset.value ? '' : b.dataset.value; s.dispatchEvent(new Event('change')); }));
          s.addEventListener('change', () => boutons.forEach(b => b.setAttribute('aria-pressed', b.dataset.value === s.value)));
        }
        if (table.matches('.rh-week')) {
          const s = liste('Statut', ['Validée', 'Brouillon', 'Annulée'], x => { garder(cle, 'Statut', x); table.dataset.statut = x; });
          barre.append(s); choisir(s, memoire.Statut);
        }
        if (cle) {
          api.on('search', () => garder(cle, 'recherche', api.search()));
          if (memoire.recherche) api.search(memoire.recherche).draw();
        }
        api.table().container().querySelector('.dt-search')?.after(barre);
      }
    });
  };
  window.PlanningRH = { tables: (racine = document) => [...racine.querySelectorAll('table[data-table]')].map(creer) };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => window.PlanningRH.tables());
  else window.PlanningRH.tables();
})();
