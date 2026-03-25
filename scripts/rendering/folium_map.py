"""Generate interactive Folium HTML map."""

import html as html_mod

import folium
import geopandas as gpd
import numpy as np
import branca.colormap as cm

from utils import SPECIES_LABELS, SPECIES_GRADIENTS

# Study area center coordinates (WGS84) — Alsace + Franche-Comté nord
ALSACE_CENTER = [47.8, 7.0]
ALSACE_ZOOM = 8

SPECIES_TIPS = {
    'morilles_blondes': {
        'where': 'Au pied des frênes, ormes et noisetiers, dans un rayon de 2-3m autour du tronc.',
        'how': 'Soulevez doucement les feuilles mortes. Les morilles percent souvent encore cachées sous la litière.',
        'indicators': 'Anémones des bois et ficaires en fleur = morilles dans 10-15 jours.',
        'soil': 'Sol humifère, limoneux, bien drainé. Couleur gris-beige.',
        'exposure': 'Exposition est ou sud-est préférée.',
        'weather': 'Après 10-15mm de pluie suivis de nuits >7°C et journées >12°C.',
    },
    'morilles_coniques': {
        'where': 'Sous les sapins et épicéas, dans les clairières et les lisières.',
        'how': 'Cherchez dans la mousse et les aiguilles décomposées, souvent sur les pentes.',
        'indicators': 'Fonte des neiges + premiers bourgeons des hêtres en altitude.',
        'soil': 'Sol acide, gréseux ou granitique. Sous-bois frais et humide.',
        'exposure': 'Versants nord et est, zones ombragées et fraîches.',
        'weather': 'Après la fonte des neiges, quand le sol atteint 8-10°C.',
    },
    'cepes': {
        'where': 'Lisières, clairières, bords de chemins moussus. Souvent en groupes.',
        'how': 'Regardez sous les feuilles mortes dans les sous-bois aérés. Les cèpes poussent souvent en rond ou en ligne.',
        'indicators': 'Amanites tue-mouches (rouge à points blancs) = même habitat mycorhizien.',
        'soil': 'Sol acide, bien drainé, pas trop humide. Humus forestier.',
        'exposure': 'Versants ombragés, sous-bois lumineux avec trouées.',
        'weather': '30-50mm de forte pluie puis refroidissement à ~15°C. Sortie 12 jours après le choc.',
    },
}


def _build_popup_html(feature, species, color):
    """Build a rich popup HTML for a zone."""
    props = feature['properties']
    score = props.get('score', 0)
    forest_score = props.get('forest_score', 0)
    geology_score = props.get('geology_score', 0)
    forest_label = html_mod.escape(props.get('forest_label', ''))
    geology_label = html_mod.escape(props.get('geology_label', ''))
    is_lisiere = props.get('is_lisiere', False)

    bar_width = int(score * 100)

    lisiere_html = ''
    if is_lisiere:
        lisiere_html = '<span style="background:#ECFDF5;color:#065F46;padding:2px 6px;border-radius:4px;font-size:10px;font-weight:600;">Lisière</span>'

    html = f'''
    <div style="font-family:-apple-system,sans-serif;min-width:220px;max-width:280px;">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
            <span style="font-size:18px;font-weight:700;color:{color};">{score:.0%}</span>
            {lisiere_html}
        </div>
        <div style="background:#F3F4F6;border-radius:4px;height:6px;margin-bottom:10px;">
            <div style="background:{color};width:{bar_width}%;height:100%;border-radius:4px;"></div>
        </div>
        <table style="width:100%;font-size:11px;border-collapse:collapse;">
            <tr><td style="color:#6B7280;padding:2px 0;">Forêt</td>
                <td style="text-align:right;font-weight:600;">{forest_score:.0%}</td></tr>'''

    if forest_label:
        html += f'''
            <tr><td colspan="2" style="color:#9CA3AF;font-size:10px;padding:0 0 4px 8px;font-style:italic;">{forest_label[:60]}</td></tr>'''

    html += f'''
            <tr><td style="color:#6B7280;padding:2px 0;">Géologie</td>
                <td style="text-align:right;font-weight:600;">{geology_score:.0%}</td></tr>'''

    if geology_label:
        html += f'''
            <tr><td colspan="2" style="color:#9CA3AF;font-size:10px;padding:0 0 4px 8px;font-style:italic;">{geology_label[:80]}</td></tr>'''

    html += '''
        </table>
    </div>'''

    return html


def generate_folium_map(scored_grid, boundaries, species, color, output_path):
    """Generate an interactive Folium map."""

    # Convert to WGS84 for Folium
    grid_wgs84 = scored_grid.to_crs('EPSG:4326')
    boundaries_wgs84 = boundaries.to_crs('EPSG:4326')

    # Simplify geometries to reduce file size
    grid_wgs84 = grid_wgs84.copy()
    grid_wgs84['geometry'] = grid_wgs84['geometry'].simplify(0.002, preserve_topology=True)

    # Round scores for smaller JSON
    for col in ['score', 'forest_score', 'geology_score', 'altitude_score']:
        if col in grid_wgs84.columns:
            grid_wgs84[col] = grid_wgs84[col].round(3)

    # Truncate labels to save space
    for col in ['forest_label', 'geology_label']:
        if col in grid_wgs84.columns:
            grid_wgs84[col] = grid_wgs84[col].astype(str).str[:80]

    # Create map
    m = folium.Map(
        location=ALSACE_CENTER,
        zoom_start=ALSACE_ZOOM,
        tiles='OpenStreetMap',
    )

    # Add boundary outline (thin, subtle)
    folium.GeoJson(
        boundaries_wgs84,
        name='Limites départementales',
        style_function=lambda x: {
            'fillColor': 'transparent',
            'color': '#9CA3AF',
            'weight': 1.5,
            'dashArray': '6, 4',
        },
    ).add_to(m)

    # Color map
    gradient = SPECIES_GRADIENTS.get(species, SPECIES_GRADIENTS['morilles_blondes'])
    colormap = cm.LinearColormap(
        colors=gradient,
        vmin=0,
        vmax=1,
        caption=f'Score de probabilité — {SPECIES_LABELS.get(species, species)}',
    )

    # Style: NO borders on polygons, just fill color based on score
    def style_function(feature):
        score = feature['properties'].get('score', 0)
        return {
            'fillColor': colormap(score),
            'fillOpacity': 0.55,
            'color': 'transparent',
            'weight': 0,
        }

    # Build popup HTML and store in GeoJSON properties
    geojson_data = grid_wgs84.__geo_interface__
    for feature in geojson_data['features']:
        feature['properties']['_popup'] = _build_popup_html(feature, species, color)

    # Add scored zones — NO tooltip (avoids marker pins), just polygons
    geojson_layer = folium.GeoJson(
        geojson_data,
        name='Zones favorables',
        style_function=style_function,
        highlight_function=lambda x: {
            'fillOpacity': 0.85,
            'color': '#374151',
            'weight': 1.5,
        },
    )
    geojson_layer.add_to(m)

    # JavaScript: bind popups, remove markers, add opacity + score filter controls
    custom_js = '''
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            var map;
            for (var k in window) {
                try { if (window[k] && window[k]._leaflet_id && window[k].getCenter) { map = window[k]; break; } } catch(e) {}
            }
            if (!map) return;

            var scoredLayers = [];
            var currentOpacity = 0.55;
            var currentMinScore = 0;

            map.eachLayer(function(layer) {
                if (layer.feature && layer.feature.properties && layer.feature.properties._popup) {
                    layer.bindPopup(layer.feature.properties._popup, {maxWidth: 300});
                    scoredLayers.push(layer);
                }
                if (layer instanceof L.Marker) {
                    map.removeLayer(layer);
                }
            });

            function applyFilters() {
                scoredLayers.forEach(function(layer) {
                    var score = layer.feature.properties.score || 0;
                    if (score < currentMinScore) {
                        layer.setStyle({fillOpacity: 0, opacity: 0});
                    } else {
                        layer.setStyle({fillOpacity: currentOpacity, opacity: currentOpacity});
                    }
                });
            }

            // Control panel
            var panel = L.control({position: 'bottomleft'});
            panel.onAdd = function() {
                var div = L.DomUtil.create('div', 'leaflet-control');
                div.style.cssText = 'background:white;padding:12px 16px;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.2);font-family:-apple-system,sans-serif;font-size:12px;min-width:180px;';
                div.innerHTML =
                    '<div style="margin-bottom:10px;">' +
                        '<label style="display:flex;justify-content:space-between;margin-bottom:4px;color:#374151;font-weight:600;">' +
                            '<span>Score minimum</span><span id="score-val" style="font-family:monospace;color:#92400E;">0%</span>' +
                        '</label>' +
                        '<input type="range" min="0" max="100" value="0" step="10" id="score-slider" ' +
                            'style="width:100%;cursor:pointer;accent-color:#92400E;">' +
                        '<div style="display:flex;justify-content:space-between;color:#9CA3AF;font-size:9px;margin-top:2px;">' +
                            '<span>Tout</span><span>Top spots</span>' +
                        '</div>' +
                    '</div>' +
                    '<div>' +
                        '<label style="display:flex;justify-content:space-between;margin-bottom:4px;color:#374151;font-weight:600;">' +
                            '<span>Opacité</span><span id="opacity-val" style="font-family:monospace;color:#6B7280;">55%</span>' +
                        '</label>' +
                        '<input type="range" min="0" max="100" value="55" id="opacity-slider" ' +
                            'style="width:100%;cursor:pointer;">' +
                    '</div>';
                L.DomEvent.disableClickPropagation(div);
                L.DomEvent.disableScrollPropagation(div);
                return div;
            };
            panel.addTo(map);

            document.getElementById('score-slider').addEventListener('input', function() {
                currentMinScore = this.value / 100;
                document.getElementById('score-val').textContent = this.value + '%';
                applyFilters();
            });

            document.getElementById('opacity-slider').addEventListener('input', function() {
                currentOpacity = this.value / 100;
                document.getElementById('opacity-val').textContent = this.value + '%';
                applyFilters();
            });

        }, 500);
    });
    </script>
    '''
    m.get_root().html.add_child(folium.Element(custom_js))

    # Add colormap legend
    colormap.add_to(m)

    # Add layer control
    folium.LayerControl().add_to(m)

    # Title
    label = SPECIES_LABELS.get(species, species)
    title_html = f'''
    <div style="position: fixed; top: 10px; left: 60px; z-index: 1000;
                background: white; padding: 12px 20px; border-radius: 10px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.25); font-family: -apple-system, sans-serif;
                max-width: 320px;">
        <h3 style="margin: 0; color: {color}; font-size: 15px;">
            {label}
        </h3>
        <p style="margin: 4px 0 0; font-size: 11px; color: #6B7280;">
            Alsace &amp; Franche-Comté (67, 68, 25, 70, 90)
        </p>
    </div>
    '''
    m.get_root().html.add_child(folium.Element(title_html))

    # Tips panel
    tips = SPECIES_TIPS.get(species, {})
    tips_html = f'''
    <div style="position: fixed; bottom: 30px; right: 10px; z-index: 1000;
                background: white; padding: 14px 18px; border-radius: 10px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.25); font-family: -apple-system, sans-serif;
                max-width: 300px; font-size: 11px; line-height: 1.5; color: #374151;">
        <h4 style="margin: 0 0 8px; font-size: 13px; color: {color};">Conseils terrain</h4>
        <p style="margin:0 0 4px;"><strong>Où chercher :</strong> {tips.get('where', '')}</p>
        <p style="margin:0 0 4px;"><strong>Comment :</strong> {tips.get('how', '')}</p>
        <p style="margin:0 0 4px;"><strong>Indicateurs :</strong> {tips.get('indicators', '')}</p>
        <p style="margin:0 0 4px;"><strong>Météo :</strong> {tips.get('weather', '')}</p>
        <p style="margin:0;"><strong>Exposition :</strong> {tips.get('exposure', '')}</p>
    </div>
    '''
    m.get_root().html.add_child(folium.Element(tips_html))

    m.save(output_path)
    print(f"  Folium map saved to {output_path}")
