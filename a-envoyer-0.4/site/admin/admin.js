// La Régie : demande de confirmation avant les actions qui suppriment ou envoient, et petits automatismes.
{
  document.addEventListener('click', (e) => {
    const b = e.target.closest('button[data-confirmer]');
    if (b && !window.confirm(b.dataset.confirmer)) e.preventDefault();
  });
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.matches('form[data-confirmer]') && !(e.submitter && e.submitter.dataset.confirmer) && !window.confirm(f.dataset.confirmer)) e.preventDefault();
  });
  // Listes qui s'appliquent dès qu'on change de choix (période des statistiques).
  for (const choix of document.querySelectorAll('select[data-envoi-auto]')) {
    choix.addEventListener('change', () => choix.form.submit());
  }
}
