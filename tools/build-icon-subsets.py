"""Rebuild a site's profile from its installed Bricks fonts (fonttools + brotli)."""
import argparse
import hashlib
import json
from pathlib import Path
import re

from fontTools import subset
from fontTools.ttLib import TTFont


def digest(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def build(bricks, directory):
    families = json.loads((Path(__file__).resolve().parents[1] / "assets/icon-font-families.json").read_text())
    profile_file = directory / "profile.json"
    profile = json.loads(profile_file.read_text(encoding="utf-8"))
    for key, item in profile.items():
        face = families[key]
        filename = item["file"]
        if not re.fullmatch(r"(?:fonts/)?[a-z0-9][a-z0-9_-]*\.woff2", filename):
            raise ValueError(f"Invalid subset filename: {filename}")
        source = bricks / "assets/fonts" / face["source"]
        target = directory / filename
        target.parent.mkdir(parents=True, exist_ok=True)
        with TTFont(source, recalcTimestamp=False) as font:
            points = set(item["codes"])
            if not points or not points <= font.getBestCmap().keys():
                raise ValueError(f"Missing glyphs in {source.name}")
            options = subset.Options()
            options.name_IDs = ["*"]
            selection = subset.Subsetter(options=options)
            selection.populate(unicodes=points)
            selection.subset(font)
            family = "KNK Icons " + key.title()
            for record in font["name"].names:
                if record.nameID in (1, 3, 4, 6, 16):
                    name = family.replace(" ", "") if record.nameID == 6 else family
                    record.string = name.encode(record.getEncoding())
            font.flavor = "woff2"
            font.save(target)
        item.update(source_sha256=digest(source), sha256=digest(target))
    profile_file.write_bytes((json.dumps(profile, indent=2) + "\n").encode())


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("bricks", type=Path, help="Bricks parent theme directory")
    parser.add_argument("directory", type=Path, help="Working copy of the site profile directory")
    args = parser.parse_args()
    build(args.bricks, args.directory)
