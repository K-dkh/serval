// Test de stress : paliers d'une minute jusqu'à la rupture, puis retour au calme.
import { parcours } from './commun.js';

const PALIERS = [10, 25, 50, 100, 150, 200, 300, 400];
const stages = [];
for (const n of PALIERS) {
  stages.push({ duration: '10s', target: n }); // montée vers le palier
  stages.push({ duration: '50s', target: n }); // palier tenu
}
stages.push({ duration: '10s', target: 10 });  // retour au calme
stages.push({ duration: '2m', target: 10 });

export const options = { stages };

export default parcours;
