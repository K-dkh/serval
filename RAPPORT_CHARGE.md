# Rapport de tests de charge et de stress — Dédé Kérène KANGNI

## 1. Exigences du client et critères de réussite

| Exigence (citation du ticket) | Critère mesurable | Seuil dans le scénario |
|---|---|---|
| « 95 % des pages s'affichent en moins d'une seconde » | 95ᵉ centile du délai de réponse, 150 utilisateurs | `http_req_duration: p(95)<1000` |
| « moins de 1 % d'erreurs » | part de requêtes en échec (code ≥ 400 ou délai dépassé) | `http_req_failed: rate<0.01` |
| « l'état officiel d'une année s'édite en moins de 30 secondes » | durée de `bin/export_officiel.php --annee=2024-2025` sur la base de volumétrie | < 30 s, mesuré à part |
| « aucune saisie n'est perdue » | saisies confirmées à l'utilisateur (302) = lignes enregistrées en base | compteur `saisies_acceptees` comparé à la base |
| « jusqu'à 150 utilisateurs simultanés » | 150 utilisateurs virtuels pendant 5 minutes | `charge.js` |

Les réponses sont aussi vérifiées sur leur contenu (`checks: rate>0.99`) : une page d'erreur peut renvoyer un code 200.

## 2. Conditions de mesure

| Élément | Mesure de référence (étape 10) | Seconde mesure (étape 18) |
|---|---|---|
| Version de l'application (commit) | branche `dev`, commit `640eded`, code non modifié | |
| Version de PHP, serveur web, nombre de processus | PHP 7.4.33, serveur intégré `php -S` (comme `Dockerfile.dsi`), 1 processus | |
| Machine qui subit la charge (processeurs, mémoire) | PC portable, Docker Desktop : 8 processeurs, 8,1 Go | |
| Machine qui injecte la charge (la même ?) | la même (conteneur k6 sur le même réseau Docker) | |
| Volume de données (enseignants, lignes de service) | 1 600 enseignants, 43 905 lignes (`generer_volumetrie.php`, facteur 100) | |
| État du cache au départ | vide (`generer_volumetrie.php` vide `cache_totaux`) | |
| Outil et version | k6 (image `grafana/k6`), PHP 7.4 pour l'analyse | |

Le code est copié dans le conteneur, comme dans l'image de la DSI. Une première série, faite avec le code lu depuis le dossier Windows, est conservée dans `charge/resultats/code_monte_depuis_windows/` : elle ajoutait environ 0,6 s à chaque page (voir section 6, H4) et ne sert pas de référence.

## 3. Scénarios

Fichiers: `charge/commun.js` (parcours), `charge/charge.js`, `charge/stress.js`.

- **Parcours** : 60 % fiche d'un enseignant tiré au hasard parmi les 1 600, 25 % page « Services 2024-2025 », 10 % accueil, 5 % saisie d'une ligne (formulaire).
- **Temps de réflexion** : 1 à 3 s entre deux pages.
- **Vérifications** : fiche = nom et matricule de l'enseignant demandé et page complète ; Services = page complète (contient « BERNARD Claire » et `</html>`) ; saisie = redirection 302.
- **Charge** : montée à 150 utilisateurs en 1 min, 5 min à 150, descente en 30 s.
- **Stress** : paliers de 1 min (10 s de montée, 50 s mesurées) à 10, 25, 50, 100, 150, 200, 300 et 400 utilisateurs, puis 2 min à 10 utilisateurs.

Lancement (application dans le conteneur `serval-app`, réseau Docker `serval-net`) :

```bash
docker run -d --name serval-app --network serval-net -v "$PWD:/src:ro" serval-php74 sh -c "cp -r /src /srv/serval && cd /srv/serval && php charge/generer_volumetrie.php data/serval.sqlite /tmp/volume.sqlite 100 && SERVAL_DB=/tmp/volume.sqlite php -S 0.0.0.0:8080 -t public"
docker run --rm --network serval-net -v "$PWD/charge:/scripts" grafana/k6 run --summary-export=/scripts/resultats/charge.json /scripts/charge.js
docker run --rm --network serval-net -v "$PWD/charge:/scripts" grafana/k6 run --out csv=/scripts/resultats/stress.csv /scripts/stress.js
php charge/analyser_stress.php charge/resultats/stress.csv
```

Un conteneur neuf pour chaque test, lancé une fois la ligne `started` affichée par `docker logs serval-app`.

## 4. Résultats — test de charge

| Indicateur | Référence | Seconde mesure | Exigence | Tenue ? |
|---|---:|---:|---:|---|
| Débit (requêtes par seconde) | 32,7 | | — | |
| Délai médian | 2,00 s | | — | |
| 95e centile | 2,57 s | | < 1 s | non |
| 99e centile | non relevé | | — | |
| Taux d'erreur | 0,00 % (0 sur 12 823) | | < 1 % | oui |
| Réponses incorrectes malgré un code 200 | 4 fiches sur 7 611 (0,05 %) | | 0 | non |

Saisies : 633 confirmées, 633 en base. État officiel 2024-2025 : 2,4 à 2,8 s (exigence < 30 s : tenue).

## 5. Résultats — test de stress

| Palier (utilisateurs) | Débit | 95e centile | Taux d'erreur | Observations |
|---:|---:|---:|---:|---|
| 10 | 2,2 | 30,5 s | 0 % | médiane 25 ms ; le premier affichage de « Services » (cache vide) bloque tout pendant ~24 s |
| 25 | 11,8 | 0,13 s | 0 % | |
| 50 | 23,6 | 0,28 s | 0 % | |
| 100 | 36,2 | 1,20 s | 0 % | exigence d'1 s dépassée |
| 150 | 37,3 | 2,68 s | 0 % | |
| 200 | 36,8 | 4,05 s | 0 % | |
| 300 | 36,6 | 6,86 s | 0 % | |
| 400 | 34,8 | 10,38 s | 0 % | |
| retour à 10 | 5,6 | 7,99 s | 0 % | médiane 57 ms |

Palier où les délais décrochent : entre 50 et 100 utilisateurs.        Palier où les erreurs apparaissent : aucun jusqu'à 400 (délai maximal de k6 : 60 s).
Comportement au-delà de la limite (lenteur, erreurs, données perdues ou corrompues) : le débit plafonne vers 37 requêtes par seconde ; au-delà, les requêtes attendent leur tour et le délai augmente avec le nombre d'utilisateurs (≈ 10 s à 400). Pas d'erreur, pas de saisie perdue (697 lignes en base).
Rétablissement au retour au calme : en quelques secondes, le temps d'écouler la file (médiane 57 ms, 95ᵉ centile tiré par les premières secondes).

## 6. Ce qui limite l'application

| Hypothèse | Preuve (mesure, profil, requête, lecture du code) | Confirmée ? |
|---|---|---|
| H1 : le serveur ne traite qu'une requête à la fois | 5 fiches envoyées ensemble répondent à 15, 27, 38, 50 et 61 ms : l'une après l'autre (`charge/sonder.sh`) ; `php -S` sans `PHP_CLI_SERVER_WORKERS` ; débit plafonné à ~37 req/s quel que soit le nombre d'utilisateurs | oui |
| H2 : chaque saisie vide tout le cache | après une saisie, « Services » reste à 0,07 s ; le trigger `trg_services_ai_cache` ne supprime que la ligne de l'enseignant concerné | non |
| H2 bis : le premier affichage de « Services », cache vide, est très lent | 23,7 s cache vide contre 0,06 s cache rempli ; `ReportService.php:52-61` calcule et enregistre les 1 600 totaux un par un, chacun dans sa propre écriture ; pendant ce temps, à cause de H1, tout le monde attend (palier 10 : 95ᵉ centile 30,5 s) | oui |
| H3 : la fiche est lente car elle parcourt les 1 600 enseignants (`public/index.php`, page `enseignant`) | fiche 13 ms, accueil 11 ms : coût négligeable | non |
| H4 : lire le code depuis le dossier Windows (Docker Desktop) ralentit chaque page | accueil 0,62 s avec le code monté, 0,011 s avec le code copié dans le conteneur ; premiers essais : 2 req/s et 88 % d'erreurs | oui (propre à notre poste, pas à la production) |

## 7. Actions et effet mesuré

| Action | Étape ou ticket | Effet attendu | Effet mesuré |
|---|---|---|---|
| Plusieurs processus PHP, ou un vrai serveur web (PHP-FPM) | 17 | débit multiplié par le nombre de processus (H1) | |
| Remplir le cache en une seule transaction, ou à l'avance | 12 ou 15 | premier affichage de « Services » en quelques secondes (H2 bis) | |

## 8. Réponse au client (dix lignes, sans jargon)

Avec 1 600 enseignants, l'application actuelle répond sans erreur et ne perd aucune saisie, même à 400 utilisateurs.
En revanche, elle est trop lente pour 150 utilisateurs: 95 % des pages s'affichent en 2,6 s, au lieu d'une seconde demandée.
Elle tient l'exigence jusqu'à 50 utilisateurs environ et vers 100 utilisateurs, elle la dépasse.
Au-delà, elle ne plante pas mais elle ralentit et chaque utilisateur attend son tour.
La cause principale: le serveur ne traite qu'une demande à la fois.
Une seconde cause: la première consultation de la liste des services après une remise à zéro prend une vingtaine de secondes et bloque tout le monde.
L'édition de l'état officiel prend moins de 3 s : cette exigence est tenue.
Les deux causes sont connues et corrigeables ; nous referons les mêmes mesures après les modifications.
