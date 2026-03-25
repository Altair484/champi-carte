"""Load altitude/DEM raster data."""

import numpy as np
from rasterio.crs import CRS

# BD ALTI / RGE ALTI are always in Lambert-93
LAMBERT93 = CRS.from_epsg(2154)


def load_altitude(filepath, boundaries):
    """Load DEM raster and return (array, transform, crs)."""
    if filepath is None:
        return None

    import rasterio
    from rasterio.mask import mask as rasterio_mask

    with rasterio.open(filepath) as src:
        # Use embedded CRS if available, otherwise assume Lambert-93
        crs = src.crs if src.crs else LAMBERT93

        boundaries_reproj = boundaries.to_crs(crs)
        shapes = boundaries_reproj.geometry.values

        try:
            out_image, out_transform = rasterio_mask(src, shapes, crop=True, nodata=-9999)
            out_image = out_image[0]  # First band
        except Exception:
            out_image = src.read(1)
            out_transform = src.transform

    valid = out_image[(out_image != -9999) & (out_image > -100)]
    if len(valid) > 0:
        print(f"  Loaded DEM: {out_image.shape}, range [{np.min(valid):.0f}, {np.max(valid):.0f}]m")
    else:
        print(f"  Loaded DEM: {out_image.shape}, no valid data")

    return out_image, out_transform, crs
