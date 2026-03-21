# Design System — Carte des Coins à Morilles

## Direction

**Naturalist Field Guide** — warm, earthy, refined. The interface feels like a premium foraging handbook crossed with modern cartography. Every element should evoke the forest: warm parchment tones, organic shapes, typographic elegance.

## Typography

- **Display / Headings**: `DM Serif Display` — elegant serif with character, evokes naturalist journals
- **Body / UI**: `Source Sans 3` — clean, highly legible, warm humanist sans-serif
- **Mono / Data**: `JetBrains Mono` — for scores, coordinates, technical data

Loaded via Google Fonts in the layout.

## Color Palette

### Base
| Token | Value | Usage |
|-------|-------|-------|
| `--color-parchment` | `#FAF6F1` | Page background |
| `--color-parchment-dark` | `#F0EBE3` | Card backgrounds, subtle surfaces |
| `--color-bark` | `#3D2B1F` | Primary text, headings |
| `--color-bark-light` | `#6B5744` | Secondary text |
| `--color-bark-muted` | `#A89279` | Tertiary text, borders |
| `--color-cream` | `#FFFDF9` | Cards, elevated surfaces |

### Species
| Token | Value | Usage |
|-------|-------|-------|
| `--color-blonde` | `#D97706` | Morilles blondes — warm amber |
| `--color-blonde-light` | `#FEF3C7` | Blondes backgrounds |
| `--color-conique` | `#7C3AED` | Morilles coniques — deep violet |
| `--color-conique-light` | `#EDE9FE` | Coniques backgrounds |

### Accents
| Token | Value | Usage |
|-------|-------|-------|
| `--color-forest` | `#365314` | Success, positive states |
| `--color-forest-light` | `#ECFCCB` | Success backgrounds |
| `--color-clay` | `#9A3412` | Warning, attention |
| `--color-clay-light` | `#FFF7ED` | Warning backgrounds |
| `--color-stone` | `#78716C` | Neutral, disabled |

## Spacing & Layout

- Max content width: `72rem` (1152px)
- Card border-radius: `0.75rem` (12px)
- Section spacing: `3rem` (48px)
- Card padding: `1.5rem` (24px)

## Visual Texture

- Subtle grain overlay on the page background (CSS noise)
- Topographic contour lines as decorative accents (SVG)
- Dashed borders evoke trail maps
- Organic, rounded corners on all containers

## Interaction

- Hover transitions: `200ms ease`
- Cards lift slightly on hover (`translateY(-2px)`, subtle shadow increase)
- Buttons have a pressed state (`translateY(1px)`)
- Status indicators pulse subtly when processing

## Component Patterns

- **Status badges**: Pill-shaped, muted background + colored text (via `MapGenerationStatus::cssClasses()`)
- **Weather banner**: Full-width, species-colored left border, emoji + verdict + data
- **File cards**: Icon + label + status, green tint when uploaded
- **Species cards**: Colored top border, centered layout
