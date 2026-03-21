"""Load and process forest type data from BD Forêt v2."""
from utils import load_and_clip


def load_forest(filepath, boundaries):
    """Load forest data and clip to study area."""
    return load_and_clip(filepath, boundaries, 'forest')
