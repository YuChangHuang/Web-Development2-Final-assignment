#!/usr/bin/env python3
"""Rename a catalogue model and/or change its years everywhere the name is a key.

Usage (from the repo root):
  python3 app/database/tools/rename_catalogue_model.py Trek "Domane AL" "Domane AL (2019–2024)" 2019 2024

Updates bikes.csv, builds.csv, sources/new_models.csv (name + years), bike_photos.csv,
app/tests/reference_sizes.php, data/README.md and the affiliate-link rows in the SQL files.
Pass /tmp/bikes.orig.csv as BIKES_ORIG=... in the environment to update that copy too.
Afterwards run build_bikes_sql.py and build_builds_sql.py.
"""
import csv
import os
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
DATA = ROOT / 'database' / 'data'


def rewrite_csv(path, brand, old, new, years=None, year_cols=True):
    raw = path.read_bytes().decode('utf-8')
    crlf = '\r\n' in raw
    rows = list(csv.DictReader(raw.splitlines()))
    if not rows:
        return 0
    fields = list(rows[0].keys())
    n = 0
    for r in rows:
        if r.get('brand') == brand and r.get('model') == old:
            r['model'] = new
            if years and year_cols and 'year_to' in r and 'build_key' not in r:
                r['year'], r['year_to'] = str(years[0]), (str(years[1]) if years[1] != years[0] else '')
            n += 1
    with open(path, 'w', encoding='utf-8', newline='') as f:
        w = csv.DictWriter(f, fieldnames=fields, lineterminator='\r\n' if crlf else '\n')
        w.writeheader()
        w.writerows(rows)
    return n


def replace_text(path, pairs):
    s = path.read_text(encoding='utf-8')
    s0 = s
    for a, b in pairs:
        s = s.replace(a, b)
    if s != s0:
        path.write_text(s, encoding='utf-8')
    return s != s0


def main():
    brand, old, new = sys.argv[1:4]
    years = (int(sys.argv[4]), int(sys.argv[5])) if len(sys.argv) > 5 else None
    paths = [DATA / 'bikes.csv', DATA / 'sources' / 'new_models.csv']
    if os.environ.get('BIKES_ORIG'):
        paths.append(Path(os.environ['BIKES_ORIG']))
    for p in paths:
        print(p.name, rewrite_csv(p, brand, old, new, years))
    print('builds.csv', rewrite_csv(DATA / 'builds.csv', brand, old, new))
    print('bike_photos.csv', rewrite_csv(DATA / 'bike_photos.csv', brand, old, new))
    q = [(f"'{brand}', '{old}'", f"'{brand}', '{new}'"), (f"'{brand}|{old}'", f"'{brand}|{new}'")]
    for p in [ROOT / 'tests' / 'reference_sizes.php', ROOT / 'database' / 'update_add_affiliate_links.sql',
              ROOT / 'database' / 'seed.sql', ROOT / 'database' / 'reseed.sql']:
        print(p.name, replace_text(p, q))


if __name__ == '__main__':
    main()
