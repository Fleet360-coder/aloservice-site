'use strict';
/* Recherche d'adresses et de lieux (entreprises, agences, parkings…) :
   - Photon (OpenStreetMap) pour les noms de lieux : « Rent A Car Nanterre », « Gare de Lyon », « Ikea Thiais »…
   - Base Adresse Nationale (data.gouv.fr) pour les adresses postales précises.
   Gratuit, sans clé. Les adresses déjà utilisées (favoris) sont proposées en premier. */
window.AloAdresse = (() => {
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const norm = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  async function photon(q) {
    try {
      const r = await fetch('https://photon.komoot.io/api/?lang=fr&limit=6&lat=48.86&lon=2.35&bbox=-5.5,41.2,9.8,51.3&q=' + encodeURIComponent(q));
      const j = await r.json();
      return (j.features || []).filter((f) => f.properties.countrycode === 'FR' || !f.properties.countrycode).map((f) => {
        const p = f.properties, rue = [p.housenumber, p.street].filter(Boolean).join(' '), ville = [p.postcode, p.city || p.town || p.village].filter(Boolean).join(' ');
        const lieu = p.name && p.osm_key !== 'place' && p.osm_key !== 'highway' && p.type !== 'street' && p.type !== 'city' ? p.name : '';
        const adr = [rue, ville].filter(Boolean).join(' ') || p.name || '';
        return { lieu, adresse: adr, label: lieu ? `${lieu} — ${adr}` : adr, lat: f.geometry.coordinates[1], lng: f.geometry.coordinates[0], type: lieu ? 'lieu' : 'adresse' };
      }).filter((x) => x.adresse);
    } catch { return []; }
  }
  async function ban(q) {
    try {
      const r = await fetch('https://api-adresse.data.gouv.fr/search/?limit=5&q=' + encodeURIComponent(q)); const j = await r.json();
      return (j.features || []).map((f) => ({ lieu: '', adresse: f.properties.label, label: f.properties.label, lat: f.geometry.coordinates[1], lng: f.geometry.coordinates[0], type: 'adresse' }));
    } catch { return []; }
  }
  async function chercher(q, favoris = []) {
    const nq = norm(q), fav = favoris.filter((f) => norm(f.label).includes(nq)).slice(0, 3).map((f) => ({ ...f, type: 'favori' }));
    const [a, b] = await Promise.all([photon(q), ban(q)]);
    const out = [...fav], vus = new Set(fav.map((x) => norm(x.label)));
    for (const x of [...a.filter((y) => y.type === 'lieu'), ...b, ...a.filter((y) => y.type !== 'lieu')]) { const k = norm(x.label); if (!vus.has(k)) { vus.add(k); out.push(x); } }
    return out.slice(0, 8);
  }
  // Champ avec suggestions : input + conteneur, callback à chaque choix ou modification.
  function brancher(inp, box, { favoris = () => [], onChange = () => {} } = {}) {
    let tm = null, n = 0;
    inp.setAttribute('autocomplete', 'off');
    inp.addEventListener('input', () => {
      inp.dataset.lat = ''; inp.dataset.lng = ''; onChange(); clearTimeout(tm);
      const q = inp.value.trim(); if (q.length < 3) { box.innerHTML = ''; return; }
      const k = ++n;
      tm = setTimeout(async () => {
        const L = await chercher(q, favoris()); if (k !== n) return;
        box.innerHTML = L.map((x, i) => `<button type="button" data-i="${i}"><span class="sg-ic">${x.type === 'favori' ? '★' : x.type === 'lieu' ? '📍' : '🏠'}</span><span>${x.lieu ? `<b>${esc(x.lieu)}</b><small>${esc(x.adresse)}</small>` : esc(x.label)}</span></button>`).join('')
          || '<div class="sg-vide">Aucun résultat : saisissez l\'adresse complète (n°, rue, ville).</div>';
        box.querySelectorAll('button').forEach((bt) => (bt.onclick = () => { const x = L[Number(bt.dataset.i)]; inp.value = x.label; inp.dataset.lat = x.lat; inp.dataset.lng = x.lng; box.innerHTML = ''; onChange(); }));
      }, 280);
    });
    inp.addEventListener('blur', () => setTimeout(() => { box.innerHTML = ''; }, 250));
  }
  return { chercher, brancher };
})();
