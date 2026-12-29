// Théâtrez-vous : petits comportements du site (rideau, abonnement sans rechargement, visionneuse de photos).
{
  // Le rideau s'ouvre une seule fois par visite (la classe « rideau-vu » est posée dans l'entête, avant l'affichage).
  const scene = document.querySelector('.scene');
  const immobile = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const rideauFerme = scene?.classList.contains('avec-rideau') && !document.documentElement.classList.contains('rideau-vu') && !immobile;
  if (scene) try { sessionStorage.setItem('rideau-vu', '1'); } catch (e) { /* stockage indisponible : le rideau s'ouvre à chaque fois */ }

  // Menu repliable sur téléphone.
  const menuBouton = document.querySelector('.menu-bouton');
  if (menuBouton) {
    const entete = menuBouton.closest('.entete');
    const basculer = (ouvert) => { entete.classList.toggle('menu-ouvert', ouvert); menuBouton.setAttribute('aria-expanded', String(ouvert)); };
    menuBouton.addEventListener('click', () => basculer(!entete.classList.contains('menu-ouvert')));
    entete.querySelector('.menu').addEventListener('click', (e) => { if (e.target.closest('a')) basculer(false); });
    document.addEventListener('click', (e) => { if (!entete.contains(e.target)) basculer(false); });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && entete.classList.contains('menu-ouvert')) { basculer(false); menuBouton.focus(); }
    });
  }

  // La poursuite : le rond de lumière suit la souris sur les planches et le projecteur pivote pour l'éclairer.
  const poursuite = scene?.querySelector('.poursuite');
  if (poursuite) {
    const faisceau = poursuite.querySelector('.faisceau');
    const rond = poursuite.querySelector('.rond');
    const lampe = poursuite.querySelector('.projecteur');
    let x = rideauFerme ? 0.78 : 0.5, cible = 0.5, image = 0;
    // Le projecteur pivote vers le rond, et le faisceau relie les bords de sa lentille aux bords du rond.
    // Dans le dessin (60 × 70) : pivot en (30, 32), lentille 27 unités plus bas, large de 2 × 19 unités.
    const placer = () => {
      const e = parseFloat(getComputedStyle(lampe).width) / 60;
      const px = lampe.parentElement.clientWidth * parseFloat(getComputedStyle(poursuite).getPropertyValue('--lampe')) / 100;
      const py = 34 + 32 * e;
      const sx = scene.clientWidth * x, sy = faisceau.offsetHeight, r = rond.offsetWidth / 2;
      const a = Math.atan2(sx - px, sy - py), cos = Math.cos(a), sin = Math.sin(a);
      const lx = px + 27 * e * sin, ly = py + 27 * e * cos, l = 19 * e;
      const point = (nom, X, Y) => poursuite.style.setProperty(nom, `${X.toFixed(1)}px ${Y.toFixed(1)}px`);
      point('--g', lx - l * cos, ly + l * sin);
      point('--d', lx + l * cos, ly - l * sin);
      point('--sg', sx - r, sy);
      point('--sd', sx + r, sy);
      point('--sg2', sx - r * 0.56, sy);
      point('--sd2', sx + r * 0.56, sy);
      poursuite.style.setProperty('--angle', `${-a}rad`);
      rond.style.transform = `translateX(${scene.clientWidth * (x - 0.5)}px)`;
    };
    const avancer = () => {
      x += (cible - x) * 0.045;
      if (Math.abs(cible - x) < 0.0005) x = cible;
      placer();
      image = x === cible ? 0 : requestAnimationFrame(avancer);
    };
    const viser = (v) => { cible = Math.min(0.8, Math.max(0.2, v)); if (!image) image = requestAnimationFrame(avancer); };
    placer();
    addEventListener('resize', placer);
    if (!immobile) {
      setTimeout(() => {
        viser(0.5);
        scene.addEventListener('pointermove', (e) => { if (e.pointerType === 'mouse') viser((e.clientX - scene.getBoundingClientRect().left) / scene.clientWidth); });
        scene.addEventListener('pointerleave', () => viser(0.5));
      }, rideauFerme ? 1700 : 0);
    }
  }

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

  // Galerie : photo agrandie dans une visionneuse, avec passage de l'une à l'autre (boutons ou flèches du clavier).
  const vision = document.querySelector('dialog.visionneuse');
  if (vision && vision.showModal) {
    const img = vision.querySelector('img');
    const legende = vision.querySelector('figcaption');
    const liens = [...document.querySelectorAll('a[data-agrandir]')];
    let rang = 0;
    const montrer = (i) => {
      rang = (i + liens.length) % liens.length;
      img.src = liens[rang].href;
      img.alt = liens[rang].querySelector('img')?.alt || '';
      legende.textContent = liens[rang].closest('figure')?.querySelector('figcaption')?.textContent || '';
    };
    vision.classList.toggle('photo-seule', liens.length < 2);
    document.addEventListener('click', (e) => {
      const lien = e.target.closest('a[data-agrandir]');
      if (!lien) return;
      e.preventDefault();
      montrer(liens.indexOf(lien));
      vision.showModal();
    });
    vision.addEventListener('click', (e) => {
      if (e.target.closest('.tourner-avant')) montrer(rang - 1);
      else if (e.target.closest('.tourner-apres')) montrer(rang + 1);
      else if (!e.target.closest('img, figcaption')) vision.close();
    });
    vision.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') montrer(rang - 1);
      if (e.key === 'ArrowRight') montrer(rang + 1);
    });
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
