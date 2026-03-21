# Carte des Coins à Morilles — Alsace & Franche-Comté

Carte de probabilité de présence des morilles. Overlay spatial forêt × géologie + météo temps réel.

## Stack

- **Laravel 13** (PHP 8.3), DDEV (MariaDB 10.11, nginx-fpm), queue database
- **Python 3.11** dans `/opt/geo-venv/` (GeoPandas, Folium, Matplotlib, Rasterio)
- **Tailwind CSS v4** via Vite
- **Open-Meteo API** (gratuite, sans clé) pour la météo temps réel

## Commandes

```bash
ddev start
ddev exec npm run build                 # Obligatoire après modif CSS/JS
ddev exec php artisan migrate
ddev exec php artisan queue:work        # Nécessaire pour générer les cartes
```

## Architecture

### Modèle écologique (`scripts/morille_model.py`)

Overlay spatial direct (pas de grille) :
1. Score les polygones forestiers (3 niveaux : excellent/good/moderate)
2. Score les polygones géologiques (idem)
3. Intersection spatiale `gpd.overlay(forest, geology)`
4. Bonus lisière (+10%) aux transitions feuillus/résineux
5. Filtre : >5 ha, score >0.2

Les zones géologie-only (sans forêt) sont exclues pour éviter de couvrir les zones urbaines.

### Deux espèces

| Espèce | Couleur | Arbres-clés | Géologie | Altitude |
|--------|---------|-------------|----------|----------|
| Blondes | `#F97316` | Frêne > noisetier > chêne | Calcaire, alluvions, loess | 180–420m |
| Coniques | `#8B5CF6` | Sapin > épicéa > pin | Grès, granite, gneiss | 420–900m |

### Météo temps réel (`app/Services/WeatherService.php`)

- API Open-Meteo : température du sol (6cm), min/max air, précipitations
- Cache 2h, par espèce × ville de référence
- Verdict adapté à l'espèce (seuils différents blondes vs coniques)
- 10 villes de référence (Strasbourg, Colmar, Mulhouse, Belfort, Besançon, etc.)

### Départements couverts

67, 68, 25, 70, 90. Pour ajouter : BD Forêt + BD Charm-50 du département, fusionner dans les GeoPackages, mettre à jour `ALSACE_DEPS` dans `scripts/layers/boundaries.py`.

### Données source (`storage/app/private/geodata/`)

- `boundaries/alsace_departements.gpkg` — IGN Admin Express COG
- `forest/alsace_foret.gpkg` — IGN BD Forêt v1
- `geology/alsace_geologie.gpkg` — BRGM BD Charm-50
- `altitude/` — vide (optionnel, IGN RGE Alti 25m)

Pas dans le repo git. Téléchargés depuis les portails publics IGN/BRGM.

### Fichiers clés

| Fichier | Rôle |
|---------|------|
| `scripts/utils.py` | Constantes partagées (CRS, labels espèces, gradients), `ensure_crs()`, `load_and_clip()`, `get_text_cols()` |
| `scripts/morille_model.py` | Scoring par overlay spatial + bonus lisière |
| `scripts/rendering/folium_map.py` | Carte HTML interactive (popups, slider opacité, conseils terrain) |
| `scripts/rendering/png_export.py` | PNG haute résolution |
| `app/Jobs/ProcessMapGeneration.php` | Job queue → script Python via `Symfony\Process` |
| `app/Services/WeatherService.php` | Météo Open-Meteo, verdict par espèce/ville |
| `config/champi.php` | Config espèces, types de fichiers, chemins Python |

### Routes

```
GET  /                           — Dashboard + bandeau météo
GET  /fichiers                   — Import des fichiers géo
POST /fichiers                   — Upload
GET  /cartes                     — Liste des cartes générées
POST /cartes/generer             — Lancer la génération
GET  /cartes/{id}                — Carte + avis météo par espèce + conseils terrain
GET  /cartes/{id}/status         — Polling AJAX
GET  /cartes/{id}/meteo/{ville}  — Météo JSON par ville
```

## Pièges connus

- **Vite build obligatoire** : page blanche sans `npm run build`
- **Encodage shapefile** : BD Forêt/BRGM en Latin-1, pas UTF-8
- **Pandas 3 dtype `str`** : détection colonnes texte via `str(dtype).startswith('str')` — encapsulé dans `utils.get_text_cols()`
- **Taille HTML Folium** : `simplify(0.002)` + seuil >5 ha obligatoires pour garder le HTML <30 Mo
- **Timeout Python** : overlay 5 départements = 3-5 min. Job timeout 1200s, Process 1100s
- **Clé GPG Sury** : contournement dans `.ddev/web-build/Dockerfile`
- **Queue worker** : lancement manuel requis (`ddev exec php artisan queue:work`)
- **Pas de geology-only** : les zones sans forêt sont exclues (évite de couvrir les zones urbaines)
