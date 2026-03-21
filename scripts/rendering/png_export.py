"""Generate high-resolution PNG map with Matplotlib."""

import matplotlib
matplotlib.use('Agg')

import matplotlib.pyplot as plt
import matplotlib.colors as mcolors
import geopandas as gpd
import numpy as np

from utils import SPECIES_LABELS, SPECIES_GRADIENTS


def generate_png_map(scored_grid, boundaries, species, color, output_path):
    """Generate a high-resolution PNG map."""

    gradient = SPECIES_GRADIENTS.get(species, SPECIES_GRADIENTS['morilles_blondes'])
    cmap = mcolors.LinearSegmentedColormap.from_list('morille', gradient, N=256)

    fig, ax = plt.subplots(1, 1, figsize=(12, 16), dpi=300)

    # Plot boundaries
    boundaries.plot(ax=ax, facecolor='#F9FAFB', edgecolor='#374151',
                    linewidth=1.5, linestyle='--')

    # Plot scored grid
    scored_grid.plot(
        ax=ax,
        column='score',
        cmap=cmap,
        vmin=0,
        vmax=1,
        alpha=0.75,
        legend=True,
        legend_kwds={
            'label': 'Score de probabilit\u00e9',
            'orientation': 'horizontal',
            'fraction': 0.03,
            'pad': 0.02,
        },
    )

    # Plot boundary outline on top
    boundaries.plot(ax=ax, facecolor='none', edgecolor='#374151',
                    linewidth=1.5, linestyle='--')

    # Title
    label = SPECIES_LABELS.get(species, species)
    ax.set_title(
        f'{label}\nCarte de probabilit\u00e9 \u2014 Alsace (67/68)',
        fontsize=16,
        fontweight='bold',
        color=color,
        pad=20,
    )

    ax.set_axis_off()

    # Attribution
    fig.text(0.5, 0.02,
             'Donn\u00e9es : IGN Admin Express, BD For\u00eat v2, BRGM BD Charm-50, IGN RGE Alti',
             ha='center', fontsize=8, color='#9CA3AF')

    plt.tight_layout()
    plt.savefig(output_path, dpi=300, bbox_inches='tight',
                facecolor='white', edgecolor='none')
    plt.close()

    print(f"  PNG map saved to {output_path}")
