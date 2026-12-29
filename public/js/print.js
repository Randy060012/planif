/* Page d'impression : la boîte de dialogue s'ouvre seule, le bouton la rouvre. */
document.querySelector('[data-print]').addEventListener('click', () => window.print());
window.addEventListener('load', () => window.print());
