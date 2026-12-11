// Théâtrez-vous : petits comportements du site (rideau, abonnement sans rechargement, visionneuse de photos).
{
  // Le rideau s'ouvre une seule fois par visite.
  try {
    if (sessionStorage.getItem('rideau-vu')) document.documentElement.classList.add('rideau-vu');
    sessionStorage.setItem('rideau-vu', '1');
  } catch (e) { /* stockage indisponible : le rideau s'ouvre à chaque fois */ }

  // Abonnement : envoi en arrière-plan, message affiché sous le bouton.
  for (const form of document.querySelectorAll('form[data-abonnement]')) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const retour = form.querySelector('.abonnement-retour');
      const bouton = form.querySelector('button[type=submit]');
      bouton.disabled = true;
      try {
        const rep = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const json = await rep.json();
        retour.textContent = json.message;
        if (json.ok) form.querySelector('input[type=email]').value = '';
      } catch (err) {
        retour.textContent = 'Oups, la connexion a échoué. Réessayez dans un instant.';
      } finally {
        bouton.disabled = false;
      }
    });
  }

  // Galerie : photo agrandie dans une visionneuse.
  const vision = document.querySelector('dialog.visionneuse');
  if (vision && vision.showModal) {
    const img = vision.querySelector('img');
    document.addEventListener('click', (e) => {
      const lien = e.target.closest('a[data-agrandir]');
      if (!lien) return;
      e.preventDefault();
      img.src = lien.href;
      img.alt = lien.querySelector('img')?.alt || '';
      vision.showModal();
    });
    vision.addEventListener('click', (e) => { if (e.target === vision || e.target.closest('.fermer')) vision.close(); });
  }

  // Statistiques : un clic vers un autre site (billetterie, inscription, réseaux, courriel) est noté
  // en arrière-plan, sans témoin. Rien n'est envoyé si le navigateur demande « Ne pas me suivre ».
  if (navigator.sendBeacon && navigator.doNotTrack !== '1' && !navigator.globalPrivacyControl) {
    document.addEventListener('click', (e) => {
      const a = e.target.closest('a[href]');
      if (!a || a.closest('[data-sans-stat]')) return;
      const lien = a.getAttribute('href');
      const externe = /^(mailto|tel):/i.test(lien) || (a.host && a.host !== location.host && /^https?:$/.test(a.protocol));
      if (!externe) return;
      const donnees = new FormData();
      donnees.append('lien', lien);
      donnees.append('page', (location.pathname.split('/').pop() || 'index').replace(/\.php$/, ''));
      donnees.append('p', new URLSearchParams(location.search).get('p') || '');
      navigator.sendBeacon('stat.php', donnees);
    });
  }
}
