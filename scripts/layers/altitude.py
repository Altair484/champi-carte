"""Load altitude/DEM raster data."""

import numpy as np


def load_altitude(filepath, boundaries):
    """Load DEM raster and return (array, transform, crs)."""
    if filepath is None:
        return None

    import rasterio
    from rasterio.mask import mask as rasterio_mask

    with rasterio.open(filepath) as src:
        # Reproject boundaries to raster CRS for masking
        boundaries_reproj = boundaries.to_crs(src.crs)
        shapes = boundaries_reproj.geometry.values

        try:
            out_image, out_transform = rasterio_mask(src, shapes, crop=True, nodata=-9999)
            out_image = out_image[0]  # First band
        except Exception:
            out_image = src.read(1)
            out_transform = src.transform

        crs = src.crs

    print(f"  Loaded DEM: {out_image.shape}, range [{np.nanmin(out_image[out_image != -9999]):.0f}, {np.nanmax(out_image[out_image != -9999]):.0f}]m")

    return out_image, out_transform, crs
