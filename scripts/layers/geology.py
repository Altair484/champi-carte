"""Load and process geology data from BD Charm-50."""
from utils import load_and_clip


def load_geology(filepath, boundaries):
    """Load geology data and clip to study area."""
    return load_and_clip(filepath, boundaries, 'geology')
