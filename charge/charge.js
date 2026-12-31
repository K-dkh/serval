// Test de charge : 150 utilisateurs simultanés (ticket n° 11), tenus 5 minutes.
import { parcours } from './commun.js';

export const options = {
  summaryTrendStats: ['avg', 'min', 'med', 'max', 'p(90)', 'p(95)', 'p(99)'],
  stages: [
    { duration: '1m', target: 150 },  // montée
    { duration: '5m', target: 150 },  // charge nominale
    { duration: '30s', target: 0 },   // descente
  ],
  thresholds: {
    http_req_duration: ['p(95)<1000'], // 95 % des pages en moins d'une seconde
    http_req_failed: ['rate<0.01'],    // moins de 1 % d'erreurs
    checks: ['rate>0.99'],             // contenu vérifié, pas seulement le code HTTP
  },
};

export default parcours;
