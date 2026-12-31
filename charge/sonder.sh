#!/bin/sh
# Mesures sans charge, une requête à la fois, pour éprouver les hypothèses du rapport (section 6).
# Usage : docker run --rm --network serval-net -v .../charge:/scripts curlimages/curl sh /scripts/sonder.sh
B=${BASE_URL:-http://serval-app:8080}/index.php
t() { curl -s -o /dev/null -w '%{time_total}' "$@"; }

echo "H2 - page Services, cache vide      : $(t "$B?page=services&annee=2024-2025") s"
echo "H2 - page Services, cache rempli    : $(t "$B?page=services&annee=2024-2025") s"
echo "H2 - une saisie                     : $(t -X POST -d 'teacher_id=E001&annee=2024-2025&ue=SONDE&type=TD&heures=1&groupes=1&part=1&commentaire=sonde' "$B?page=ajouter") s"
echo "H2 - page Services après la saisie  : $(t "$B?page=services&annee=2024-2025") s"
echo "H3 - fiche enseignant (1)           : $(t "$B?page=enseignant&id=E005-050&annee=2024-2025") s"
echo "H3 - fiche enseignant (2)           : $(t "$B?page=enseignant&id=E010-090&annee=2024-2025") s"
echo "     accueil                        : $(t "$B") s"

echo "H1 - 5 fiches envoyées en même temps, délai de chacune :"
for i in 1 2 3 4 5; do
  ( echo "     requête $i : $(t "$B?page=enseignant&id=E00$i-001&annee=2024-2025") s" ) &
done
wait
