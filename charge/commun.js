// Parcours d'un utilisateur de SERVAL pendant la campagne de validation (ticket n° 11).
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter } from 'k6/metrics';

const BASE = __ENV.BASE_URL || 'http://serval-app:8080';
const ANNEE = '2024-2025';

// Les 16 matricules de la base fournie, et leurs 99 copies créées par generer_volumetrie.php (-001 à -099).
const BASES = ['000872', '001245', '1245', 'E001', 'E002', 'E003', 'E004', 'E005', 'E006', 'E007',
               'E008', 'E009', 'E010', 'E011', 'E012', 'E013'];
const MATRICULES = [];
for (const m of BASES) {
  MATRICULES.push(m);
  for (let k = 1; k < 100; k++) {
    MATRICULES.push(m + '-' + String(k).padStart(3, '0'));
  }
}

export const saisiesAcceptees = new Counter('saisies_acceptees');

function auHasard(liste) {
  return liste[Math.floor(Math.random() * liste.length)];
}

// Répartition des requêtes : 60 % fiche enseignant, 25 % page « Services », 10 % accueil, 5 % saisie.
export function parcours() {
  const tirage = Math.random();
  if (tirage < 0.60) {
    const id = auHasard(MATRICULES);
    const r = http.get(`${BASE}/index.php?page=enseignant&id=${encodeURIComponent(id)}&annee=${ANNEE}`, { tags: { page: 'enseignant' } });
    check(r, {
      'fiche : 200': (x) => x.status === 200,
      'fiche : page complète, bon enseignant': (x) => (x.body || '').includes('(' + id + ')') && (x.body || '').includes('</html>'),
    });
  } else if (tirage < 0.85) {
    const r = http.get(`${BASE}/index.php?page=services&annee=${ANNEE}`, { tags: { page: 'services' } });
    check(r, {
      'services : 200': (x) => x.status === 200,
      'services : page complète': (x) => (x.body || '').includes('BERNARD Claire') && (x.body || '').includes('</html>'),
    });
  } else if (tirage < 0.95) {
    const r = http.get(`${BASE}/index.php`, { tags: { page: 'accueil' } });
    check(r, { 'accueil : 200': (x) => x.status === 200 && (x.body || '').includes('</html>') });
  } else {
    const id = auHasard(MATRICULES);
    const r = http.post(`${BASE}/index.php?page=ajouter`, {
      teacher_id: id, annee: ANNEE, ue: 'CHARGE-TEST', type: 'TD', heures: '1', groupes: '1', part: '1',
      commentaire: 'test de charge',
    }, { redirects: 0, tags: { page: 'saisie' } });
    const ok = check(r, { 'saisie : redirigée vers la fiche (302)': (x) => x.status === 302 });
    if (ok) {
      saisiesAcceptees.add(1);
    }
  }
  sleep(1 + Math.random() * 2); // temps de réflexion : 1 à 3 s
}