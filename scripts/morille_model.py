"""
Ecological model for morel mushroom habitat probability.

Approach: spatial overlay of forest and geology polygons instead of
a grid-based approach. This is both faster and more precise since it
uses the native resolution of the source data.

Scoring hierarchy (validated by field observations):
- Tree species matter: frêne > noisetier > chêne > feuillu générique
- Forest edges (lisière feuillus/résineux) are prime habitat
- Geology: calcaire/alluvion >> colluvion >> everything else
- Altitude: 180-420m for blondes, 420-900m for coniques

Morilles blondes (Morchella esculenta):
- Deciduous forests: ash, elm, hazel, maple, poplar
- Calcareous/alluvial soils
- 180-420m altitude (Vosgian piedmont)
- Rhine plain alluvial forests, wine route area
- Forest edges (transition deciduous/coniferous)

Morilles coniques (Morchella conica/elata):
- Coniferous forests: fir, spruce, pine
- Siliceous soils: Vosgian sandstone, granite, gneiss
- 420-900m altitude (High Vosges)
- Forest edges (transition coniferous/deciduous)
"""

import re

import geopandas as gpd
import numpy as np
import pandas as pd
import warnings
warnings.filterwarnings('ignore')

from utils import get_text_cols

# Scoring weights per species
WEIGHTS = {
    'morilles_blondes': {
        'forest': 0.40,
        'geology': 0.35,
        'altitude': 0.25,
    },
    'morilles_coniques': {
        'forest': 0.35,
        'geology': 0.30,
        'altitude': 0.35,
    },
    'cepes': {
        'forest': 0.40,
        'geology': 0.35,
        'altitude': 0.25,
    },
}

# Lisière (forest edge) bonus per species
LISIERE_BONUS = {
    'morilles_blondes': 0.10,
    'morilles_coniques': 0.08,
    'cepes': 0.12,  # cèpes love forest edges and clearings
}
LISIERE_BUFFER_M = 100  # Buffer distance for edge detection (meters)

# 3-level tree species scoring (validated by field observations)
FAVORABLE_TREES = {
    'morilles_blondes': {
        'excellent': ['frene', 'frêne', 'orme', 'noisetier'],
        'good': ['peuplier', 'noyer', 'pommier', 'tilleul'],
        'moderate': ['feuillu', 'feuillus', 'chêne', 'chene', 'hêtre', 'hetre',
                     'érable', 'erable', 'charme', 'mélangé', 'melange', 'mixte'],
    },
    'morilles_coniques': {
        'excellent': ['sapin', 'épicéa', 'epicea'],
        'good': ['pin', 'douglas'],
        'moderate': ['mélèze', 'meleze', 'résineux', 'resineux',
                     'conifère', 'conifere'],
    },
    'cepes': {
        'excellent': ['hêtre', 'hetre', 'chêne', 'chene', 'châtaignier', 'chataignier'],
        'good': ['épicéa', 'epicea', 'sapin', 'pin'],
        'moderate': ['feuillu', 'feuillus', 'mixte', 'mélangé', 'melange',
                     'résineux', 'resineux', 'bouleau'],
    },
}

# Keywords identifying the "other" forest type (for edge detection)
OPPOSITE_FOREST = {
    'morilles_blondes': ['sapin', 'épicéa', 'epicea', 'pin', 'douglas', 'résineux',
                         'resineux', 'conifère', 'conifere', 'mélèze', 'meleze'],
    'morilles_coniques': ['frene', 'frêne', 'orme', 'noisetier', 'feuillu', 'feuillus',
                          'chêne', 'chene', 'hêtre', 'hetre', 'érable', 'erable',
                          'charme', 'peuplier', 'noyer', 'tilleul'],
    'cepes': ['sapin', 'épicéa', 'epicea', 'pin', 'résineux', 'resineux',
              'conifère', 'conifere', 'feuillu', 'feuillus', 'chêne', 'chene',
              'hêtre', 'hetre'],
}

# Favorable geology keywords per morel species
FAVORABLE_GEOLOGY = {
    'morilles_blondes': {
        'excellent': ['calcaire', 'alluvion', 'alluvial', 'marne'],
        'good': ['loess', 'colluvion', 'limon'],
        'moderate': ['molasse', 'travertin'],
    },
    'morilles_coniques': {
        'excellent': ['grès', 'gres', 'granite', 'granit', 'gneiss'],
        'good': ['schiste', 'siliceux'],
        'moderate': ['volcanique', 'porphyre', 'migmatite'],
    },
    'cepes': {
        'excellent': ['grès', 'gres', 'granite', 'granit', 'gneiss'],
        'good': ['schiste', 'siliceux', 'colluvion'],
        'moderate': ['volcanique', 'porphyre', 'migmatite'],
    },
}

# Altitude ranges (meters)
ALTITUDE_RANGES = {
    'morilles_blondes': (180, 420),
    'morilles_coniques': (420, 900),
    'cepes': (200, 1100),
}


def _match_keywords(gdf, keywords_dict, text_cols=None):
    """Score features by keyword matching. 3-level: excellent=1.0, good=0.7, moderate=0.4"""
    scores = np.zeros(len(gdf))
    if text_cols is None:
        text_cols = get_text_cols(gdf)

    for col in text_cols:
        col_vals = gdf[col].astype(str).str.lower()
        for tier, tier_score in [('excellent', 1.0), ('good', 0.7), ('moderate', 0.4)]:
            keywords = keywords_dict.get(tier, [])
            if not keywords:
                continue
            pattern = '|'.join(re.escape(kw) for kw in keywords)
            match = col_vals.str.contains(pattern, na=False)
            scores[(match) & (scores < tier_score)] = tier_score

    return scores


def _detect_label(gdf, label_cols=None):
    """Extract the best descriptive label from a GeoDataFrame row."""
    if label_cols is None:
        # Prefer LIBELLE, DESCR, NOM columns
        candidates = ['LIBELLE', 'DESCR', 'NOM', 'LIBELLE2', 'NOM_TYPN',
                      'NOTATION', 'CODE_LEG']
        label_cols = [c for c in candidates if c in gdf.columns]
    if not label_cols:
        label_cols = get_text_cols(gdf)[:1]
    return label_cols[0] if label_cols else None


def score_forest(forest_gdf, species):
    """Score forest polygons based on tree species."""
    if forest_gdf is None or len(forest_gdf) == 0:
        return forest_gdf

    keywords = FAVORABLE_TREES[species]
    scores = _match_keywords(forest_gdf, keywords)

    # Keep only polygons with some score
    mask = scores > 0
    scored = forest_gdf[mask].copy()
    scored['forest_score'] = scores[mask]

    # Preserve the forest label for popup display
    label_col = _detect_label(scored)
    if label_col:
        scored['forest_label'] = scored[label_col].astype(str)

    print(f"  {mask.sum()} / {len(forest_gdf)} forest polygons matched", flush=True)
    return scored


def score_geology(geology_gdf, species):
    """Score geology polygons based on substrate type."""
    if geology_gdf is None or len(geology_gdf) == 0:
        return geology_gdf

    keywords = FAVORABLE_GEOLOGY[species]
    scores = _match_keywords(geology_gdf, keywords)

    mask = scores > 0
    scored = geology_gdf[mask].copy()
    scored['geology_score'] = scores[mask]

    # Preserve the geology label for popup display
    label_col = _detect_label(scored)
    if label_col:
        scored['geology_label'] = scored[label_col].astype(str)

    print(f"  {mask.sum()} / {len(geology_gdf)} geology polygons matched", flush=True)
    return scored


def compute_lisiere_bonus(result, forest_gdf, species):
    """Detect forest edge zones and apply a score bonus.

    Forest edges (lisières) between deciduous and coniferous forests
    are prime morel habitat. We detect them by buffering the "opposite"
    forest type and finding intersections with scored zones.
    """
    bonus = LISIERE_BONUS.get(species, 0)
    if bonus == 0:
        return result

    opposite_kw = OPPOSITE_FOREST.get(species, [])
    if not opposite_kw:
        return result

    text_cols = get_text_cols(forest_gdf)
    mask = np.zeros(len(forest_gdf), dtype=bool)
    for col in text_cols:
        col_vals = forest_gdf[col].astype(str).str.lower()
        for kw in opposite_kw:
            mask |= col_vals.str.contains(kw, na=False)

    opposite_forest = forest_gdf[mask]
    if len(opposite_forest) == 0:
        print("  No opposite forest type found for edge detection", flush=True)
        return result

    print(f"  {len(opposite_forest)} opposite-type forest polygons for edge detection", flush=True)

    # Buffer opposite forest to create edge zone
    edge_zone = opposite_forest.copy()
    edge_zone['geometry'] = edge_zone.geometry.buffer(LISIERE_BUFFER_M)
    edge_union = edge_zone.union_all()

    # Mark result polygons that touch the edge zone
    result['is_lisiere'] = result.geometry.intersects(edge_union)
    lisiere_count = result['is_lisiere'].sum()
    print(f"  {lisiere_count} zones identified as lisière (forest edge)", flush=True)

    # Apply bonus
    result.loc[result['is_lisiere'], 'score'] += bonus
    # Cap at 1.0
    result['score'] = result['score'].clip(upper=1.0)

    return result


def compute_altitude_scores(result, altitude_data, species):
    """Score each polygon by its mean altitude from the DEM raster.

    Returns a Series of scores (0-1) for each polygon.
    Score is 1.0 at the center of the ideal altitude range,
    decreasing linearly to 0 outside a buffer zone.
    """
    import rasterio

    alt_min, alt_max = ALTITUDE_RANGES[species]
    raster, transform, raster_crs = altitude_data

    # Reproject polygons to raster CRS if needed
    result_reproj = result.to_crs(raster_crs)

    scores = np.zeros(len(result))
    center = (alt_min + alt_max) / 2
    half_range = (alt_max - alt_min) / 2
    buffer_m = 150  # tolerance outside optimal range

    for i, geom in enumerate(result_reproj.geometry):
        try:
            # Get the raster window for this polygon's bounding box
            window = rasterio.windows.from_bounds(*geom.bounds, transform)
            row_off = max(0, int(window.row_off))
            row_end = min(raster.shape[0], int(window.row_off + window.height))
            col_off = max(0, int(window.col_off))
            col_end = min(raster.shape[1], int(window.col_off + window.width))

            if row_off >= row_end or col_off >= col_end:
                scores[i] = 0.5
                continue

            patch = raster[row_off:row_end, col_off:col_end]
            valid = patch[(patch != -9999) & (patch > -100)]

            if len(valid) == 0:
                scores[i] = 0.5
                continue

            mean_alt = float(np.mean(valid))

            if alt_min <= mean_alt <= alt_max:
                # Peak at center, minimum 0.5 at edges of range
                scores[i] = 1.0 - abs(mean_alt - center) / half_range * 0.5
            elif mean_alt < alt_min:
                dist = alt_min - mean_alt
                scores[i] = max(0, 1.0 - dist / buffer_m) * 0.5
            else:
                dist = mean_alt - alt_max
                scores[i] = max(0, 1.0 - dist / buffer_m) * 0.5

        except Exception:
            scores[i] = 0.5

    return scores


def compute_scores(species, boundaries, forest, geology, altitude=None):
    """Compute probability scores using spatial overlay."""

    weights = WEIGHTS[species]
    boundary_union = boundaries.union_all()

    # Step 1: Score individual layers
    print("  Scoring forest polygons...", flush=True)
    scored_forest = score_forest(forest, species)

    print("  Scoring geology polygons...", flush=True)
    scored_geology = score_geology(geology, species)

    if len(scored_forest) == 0 and len(scored_geology) == 0:
        raise ValueError("No favorable zones found for this species.")

    # Step 2: Spatial overlay — intersect forest and geology
    print("  Computing spatial overlay (forest ∩ geology)...", flush=True)

    # Keep only geometry + score + label columns for overlay
    forest_cols = ['geometry', 'forest_score']
    if 'forest_label' in scored_forest.columns:
        forest_cols.append('forest_label')
    forest_simple = scored_forest[forest_cols].copy()

    geology_cols = ['geometry', 'geology_score']
    if 'geology_label' in scored_geology.columns:
        geology_cols.append('geology_label')
    geology_simple = scored_geology[geology_cols].copy()

    # Make geometries valid
    forest_simple['geometry'] = forest_simple.geometry.buffer(0)
    geology_simple['geometry'] = geology_simple.geometry.buffer(0)

    try:
        overlay = gpd.overlay(forest_simple, geology_simple, how='intersection', keep_geom_type=True)
        print(f"  Overlay: {len(overlay)} intersection polygons", flush=True)
    except Exception as e:
        print(f"  Overlay failed ({e}), falling back to forest-only...", flush=True)
        overlay = forest_simple.copy()
        overlay['geology_score'] = 0.0

    # Forest-only zones
    try:
        forest_only = gpd.overlay(forest_simple, geology_simple, how='difference', keep_geom_type=True)
        forest_only['geology_score'] = 0.0
        if 'geology_label' not in forest_only.columns:
            forest_only['geology_label'] = ''
        print(f"  Forest-only zones: {len(forest_only)}", flush=True)
    except Exception:
        forest_only = gpd.GeoDataFrame(columns=overlay.columns, crs=overlay.crs)

    # No geology-only zones: favorable geology without forest = no morilles
    # (removes urban areas along the Rhine with alluvial soil but no trees)

    # Combine intersection + forest-only
    result = pd.concat([overlay, forest_only], ignore_index=True)
    result = gpd.GeoDataFrame(result, crs=boundaries.crs)

    # Fill missing labels
    for col in ['forest_label', 'geology_label']:
        if col not in result.columns:
            result[col] = ''
        result[col] = result[col].fillna('')

    # Step 3: Clip to study area
    print("  Clipping to study area...", flush=True)
    result = gpd.clip(result, boundary_union)
    result = result[~result.geometry.is_empty].copy()

    # Step 4: Remove tiny slivers
    result['area'] = result.geometry.area
    result = result[result['area'] > 50000].copy()  # >50000 m² (5 ha)

    # Step 5: Altitude score
    if altitude is not None:
        print("  Computing altitude scores from DEM...", flush=True)
        result['altitude_score'] = compute_altitude_scores(result, altitude, species)
        alt_used = result['altitude_score'].mean()
        print(f"  Altitude scoring done (mean score: {alt_used:.2f})", flush=True)
    else:
        result['altitude_score'] = 0.5  # neutral without DEM

    # Step 6: Compute weighted final score
    w = weights
    total_weight = w['forest'] + w['geology'] + w['altitude']
    result['score'] = (
        result['forest_score'] * w['forest'] +
        result['geology_score'] * w['geology'] +
        result['altitude_score'] * w['altitude']
    ) / total_weight

    # Normalize to 0-1
    max_score = result['score'].max()
    if max_score > 0:
        result['score'] = result['score'] / max_score

    # Step 7: Lisière (forest edge) bonus
    print("  Detecting forest edges (lisières)...", flush=True)
    result = compute_lisiere_bonus(result, forest, species)

    # Filter low scores — only keep meaningful zones
    result = result[result['score'] > 0.2].copy()
    result = result.drop(columns=['area'], errors='ignore')
    result = result.reset_index(drop=True)

    print(f"  Final: {len(result)} zones with score > 0.2", flush=True)

    return result
