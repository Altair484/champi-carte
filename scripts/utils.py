"""Utility functions for CRS handling and file I/O."""

import geopandas as gpd

CRS_LAMBERT93 = 'EPSG:2154'
CRS_WGS84 = 'EPSG:4326'


def ensure_crs(gdf, target_crs=CRS_LAMBERT93):
    """Ensure GeoDataFrame is in the target CRS."""
    if gdf.crs is None:
        return gdf.set_crs(target_crs)
    if gdf.crs.to_epsg() != int(target_crs.split(':')[1]):
        return gdf.to_crs(target_crs)
    return gdf


def get_text_cols(gdf):
    """Get text columns from a GeoDataFrame, handling Pandas 3 str dtype."""
    return [c for c in gdf.columns
            if c != 'geometry' and (
                gdf[c].dtype == 'object'
                or str(gdf[c].dtype) in ('string', 'str')
                or str(gdf[c].dtype).startswith('str')
            )]


def load_and_clip(filepath, boundaries, layer_name, encoding=None):
    """Load a vector file, reproject, and clip to study area."""
    kwargs = {}
    if encoding:
        kwargs['encoding'] = encoding
    gdf = gpd.read_file(filepath, **kwargs)
    gdf = ensure_crs(gdf)
    boundary_union = boundaries.union_all()
    gdf = gdf[gdf.intersects(boundary_union)].copy()
    if len(gdf) == 0:
        print(f"  Warning: No {layer_name} features intersect the study area")
        return gdf
    gdf = gpd.clip(gdf, boundary_union)
    gdf = gdf.reset_index(drop=True)
    print(f"  Loaded {len(gdf)} {layer_name} features")
    return gdf


SPECIES_LABELS = {
    'morilles_blondes': 'Morilles blondes (Morchella esculenta)',
    'morilles_coniques': 'Morilles coniques (Morchella elata)',
    'cepes': 'Cèpes (Boletus edulis)',
}

SPECIES_GRADIENTS = {
    'morilles_blondes': ['#FFF7ED', '#FDBA74', '#F97316', '#C2410C', '#7C2D12'],
    'morilles_coniques': ['#F5F3FF', '#C4B5FD', '#8B5CF6', '#6D28D9', '#4C1D95'],
    'cepes': ['#FFFBEB', '#FDE68A', '#D97706', '#92400E', '#451A03'],
}


def detect_file_format(filepath):
    """Detect the format of a geo file."""
    lower = filepath.lower()
    if lower.endswith('.gpkg'):
        return 'GPKG'
    elif lower.endswith('.geojson') or lower.endswith('.json'):
        return 'GeoJSON'
    elif lower.endswith('.shp'):
        return 'ESRI Shapefile'
    elif lower.endswith('.tif') or lower.endswith('.tiff'):
        return 'GeoTIFF'
    elif lower.endswith('.asc'):
        return 'AAIGrid'
    else:
        return None
