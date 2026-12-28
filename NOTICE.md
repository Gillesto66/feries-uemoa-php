# Sources des données

- **Règles par pays** : textes de loi et décrets cités dans `docs/sources.md`. Seuls des faits (dates, noms des fêtes) en sont tirés.
- **Dates constatées au Bénin** : communiqués du gouvernement et articles de presse. Les adresses sont dans `donnees/benin-observe.json`. Les articles de presse ont été consultés dans l'Islam West Africa Collection (islam.zmo.de) ; aucun texte n'est repris.
- **Astronomie** : coefficients des principaux termes de Jean Meeus, *Astronomical Algorithms*. Critère de visibilité de B. D. Yallop, 1997.
- **Table d'Umm al-Qura** utilisée dans les tests : `System.Globalization.UmAlQuraCalendar` de .NET.
- **python-holidays** (licence MIT) a servi de point de comparaison, notamment pour le Togo. Son code n'est pas repris.
