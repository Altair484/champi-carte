#!/usr/bin/env python3
"""
Carte des Coins a Morilles — Alsace
Generates probability maps for morel mushroom habitats.
"""

import argparse
import json
import os
import sys
import traceback

def parse_args():
    parser = argparse.ArgumentParser(description='Generate morel probability map')
    parser.add_argument('--species', required=True, choices=['morilles_blondes', 'morilles_coniques', 'cepes'])
    parser.add_argument('--boundaries', required=True, help='Path to departmental boundaries file')
    parser.add_argument('--forest', required=True, help='Path to forest types file')
    parser.add_argument('--geology', required=True, help='Path to geology file')
    parser.add_argument('--altitude', default=None, help='Path to altitude/DEM file (optional)')
    parser.add_argument('--output-dir', required=True, help='Output directory for generated maps')
    parser.add_argument('--color', default='#F97316', help='Primary color for the species')
    return parser.parse_args()

def main():
    args = parse_args()

    os.makedirs(args.output_dir, exist_ok=True)

    try:
        from layers.boundaries import load_boundaries
        from layers.forest import load_forest
        from layers.geology import load_geology
        from layers.altitude import load_altitude
        from morille_model import compute_scores
        from rendering.folium_map import generate_folium_map
        from rendering.png_export import generate_png_map

        print(f"[1/6] Loading boundaries...", flush=True)
        boundaries_gdf = load_boundaries(args.boundaries)

        print(f"[2/6] Loading forest data...", flush=True)
        forest_gdf = load_forest(args.forest, boundaries_gdf)

        print(f"[3/6] Loading geology data...", flush=True)
        geology_gdf = load_geology(args.geology, boundaries_gdf)

        print(f"[4/6] Loading altitude data...", flush=True)
        altitude_data = load_altitude(args.altitude, boundaries_gdf) if args.altitude else None

        print(f"[5/6] Computing probability scores for {args.species}...", flush=True)
        scored_grid = compute_scores(
            species=args.species,
            boundaries=boundaries_gdf,
            forest=forest_gdf,
            geology=geology_gdf,
            altitude=altitude_data,
        )

        print(f"[6/6] Rendering maps...", flush=True)
        html_path = os.path.join(args.output_dir, 'carte.html')
        png_path = os.path.join(args.output_dir, 'carte.png')

        generate_folium_map(scored_grid, boundaries_gdf, args.species, args.color, html_path)
        generate_png_map(scored_grid, boundaries_gdf, args.species, args.color, png_path)

        result = {
            'success': True,
            'html_map': html_path,
            'png_map': png_path,
            'grid_cells': len(scored_grid),
            'score_range': [float(scored_grid['score'].min()), float(scored_grid['score'].max())],
        }
        print(json.dumps(result))
        sys.exit(0)

    except Exception as e:
        error_result = {
            'success': False,
            'error': str(e),
            'traceback': traceback.format_exc(),
        }
        print(json.dumps(error_result), file=sys.stderr)
        sys.exit(1)

if __name__ == '__main__':
    main()
