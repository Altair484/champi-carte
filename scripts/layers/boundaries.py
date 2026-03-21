"""Load and filter departmental boundaries for the study area."""

import geopandas as gpd
from utils import ensure_crs

ALSACE_DEPS = ['25', '67', '68', '70', '90']


def load_boundaries(filepath):
    """Load departmental boundaries and filter for Alsace."""
    gdf = gpd.read_file(filepath)

    # Reproject to Lambert-93 if needed
    gdf = ensure_crs(gdf)

    # Try to find department code column
    dep_col = None
    for col in gdf.columns:
        col_lower = col.lower()
        if col_lower in ['dep', 'code_dep', 'insee_dep', 'cod_dep', 'departement']:
            dep_col = col
            break
        if 'dep' in col_lower and gdf[col].dtype == 'object':
            # Check if values look like department codes
            sample = gdf[col].dropna().head()
            if any(str(v) in ALSACE_DEPS for v in sample):
                dep_col = col
                break

    if dep_col:
        # Filter by department code
        gdf = gdf[gdf[dep_col].astype(str).isin(ALSACE_DEPS)].copy()
        if len(gdf) == 0:
            raise ValueError(f"No features found for departments {ALSACE_DEPS} in column '{dep_col}'")
    else:
        # If we can't find a dep column, use all features
        # (user should have pre-filtered the file)
        print(f"  Warning: Could not identify department column. Using all {len(gdf)} features.")

    gdf = gdf.reset_index(drop=True)
    print(f"  Loaded {len(gdf)} boundary features for Alsace")

    return gdf
