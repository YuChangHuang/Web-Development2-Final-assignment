#!/usr/bin/env python3
"""Build the bikes INSERT statement from data/bikes.csv.

Usage (from the repo root):
    python3 app/database/tools/build_bikes_sql.py

It rewrites the block between the "-- BIKES:BEGIN" and "-- BIKES:END" markers in
seed.sql, reseed.sql and update_bike_catalogue.sql. Edit data/bikes.csv, never the
generated SQL by hand.

CSV rules:
  * one row per frame size, in the manufacturer's size order (the site shows sizes
    in insert order)
  * leave a cell empty when the source does not publish the value
  * source_url must point at the page the numbers were copied from
  * data_note explains anything missing, unverified or guessed
  * checked_on is the date (YYYY-MM-DD) the numbers were last compared with the source
"""
import csv
import os
import re

HERE = os.path.dirname(os.path.abspath(__file__))
DB_DIR = os.path.dirname(HERE)
CSV_PATH = os.path.join(DB_DIR, 'data', 'bikes.csv')
TARGETS = ('seed.sql', 'reseed.sql', 'update_bike_catalogue.sql')

CATEGORIES = ('race', 'aero', 'endurance', 'gravel', 'mtb')

# Product photos in app/public/images, by brand + model. Models without a photo of
# that exact bike get a neutral illustration instead of a photo of a different bike.
PHOTOS = {
    ('Specialized', 'Tarmac SL8'): 'Specialized Tarmac SL8.webp',
    ('Trek', 'Domane SL Gen 3-4'): 'Trek Domane SL 7.webp',
    ('Cannondale', 'SuperSix EVO'): 'Cannondale SuperSix EVO.webp',
    ('Giant', 'TCR Advanced Pro'): 'Giant TCR Advanced Pro.webp',
    ('Canyon', 'Aeroad CF SLX (2021–2026)'): 'Canyon Aeroad CF SLX.webp',
    ('Pinarello', 'Dogma F (2024–2026)'): 'Pinarello Dogma F.webp',
    ('Cervelo', 'R5 (2022–2024)'): 'Cervelo R5.webp',
    ('Scott', 'Addict RC (2025–2026)'): 'Scott Addict RC.webp',
    ('BMC', 'Teammachine SLR01'): 'BMC Teammachine SLR.webp',
    ('BMC', 'Teammachine SLR01 Gen 5'): 'BMC Teammachine SLR.webp',
    ('Colnago', 'V4Rs'): 'Colnago V4Rs.webp',
}
# More product photos (white background, drive side), one per model, with the page each came from:
# data/bike_photos.csv. Files live in app/public/images/bikes.
PHOTOS_CSV = os.path.join(DB_DIR, 'data', 'bike_photos.csv')
if os.path.exists(PHOTOS_CSV):
    with open(PHOTOS_CSV, newline='', encoding='utf-8') as _f:
        for _r in csv.DictReader(_f):
            PHOTOS.setdefault((_r['brand'], _r['model']), _r['file'])

ILLUSTRATION = {
    'race': 'road.svg', 'aero': 'road.svg', 'endurance': 'road.svg',
    'gravel': 'gravel.svg', 'mtb': 'mtb.svg',
}

INT_COLS = ['stack_mm', 'reach_mm', 'chainstay_length_mm', 'wheelbase_mm',
            'front_center_mm', 'bb_drop_mm', 'fork_offset_mm', 'seat_tube_mm', 'top_tube_eff_mm',
            'head_tube_mm', 'bb_height_mm', 'standover_mm', 'fork_length_mm', 'tyre_mm', 'tyre_max_mm']
DEC_COLS = ['head_tube_angle', 'seat_tube_angle', 'trail_mm']
COLUMNS = ['brand', 'model', 'category', 'year', 'year_to', 'frame_size',
           'stack_mm', 'reach_mm', 'head_tube_angle', 'seat_tube_angle',
           'chainstay_length_mm', 'wheelbase_mm', 'front_center_mm', 'bb_drop_mm',
           'trail_mm', 'fork_offset_mm', 'seat_tube_mm', 'seat_tube_measure', 'top_tube_eff_mm', 'head_tube_mm',
           'bb_height_mm', 'standover_mm', 'fork_length_mm', 'tyre_mm', 'tyre_max_mm', 'detail_source_url', 'image_url', 'wheel_size', 'source_url', 'data_note', 'checked_on']


def sql_str(v):
    if v is None or v == '':
        return 'NULL'
    return "'" + str(v).replace('\\', '\\\\').replace("'", "''") + "'"


def sql_num(v, as_int):
    if v is None or v.strip() == '':
        return 'NULL'
    f = float(v)
    # The schema stores lengths as whole millimetres; round half-mm values.
    return str(int(round(f))) if as_int else ('%g' % f)


def image_url(r):
    photo = PHOTOS.get((r['brand'], r['model']))
    if photo:
        return '/images/' + photo.replace(' ', '%20')
    return '/images/illustrations/' + ILLUSTRATION[r['category']]


def load_rows():
    with open(CSV_PATH, newline='', encoding='utf-8') as fh:
        rows = list(csv.DictReader(fh))
    for i, r in enumerate(rows):
        if r['category'] not in CATEGORIES:
            raise SystemExit('Unknown category %r on CSV row %d' % (r['category'], i + 2))
        if not r['source_url']:
            raise SystemExit('Missing source_url on CSV row %d' % (i + 2))
        if not re.fullmatch(r'\d{4}-\d{2}-\d{2}', r.get('checked_on') or ''):
            raise SystemExit('checked_on must be YYYY-MM-DD on CSV row %d' % (i + 2))
    # Group by brand + model, keep the CSV size order inside each model.
    rows = [dict(r, _i=i) for i, r in enumerate(rows)]
    rows.sort(key=lambda r: (r['brand'], r['model'], r['_i']))
    return rows


def build_insert(rows):
    lines = []
    for r in rows:
        vals = []
        for c in COLUMNS:
            if c in INT_COLS:
                vals.append(sql_num(r[c], True))
            elif c in DEC_COLS:
                vals.append(sql_num(r[c], False))
            elif c in ('year', 'year_to'):
                vals.append(r.get(c) if r.get(c) else 'NULL')
            elif c == 'image_url':
                vals.append(sql_str(image_url(r)))
            else:
                vals.append(sql_str(r.get(c, '')))
        lines.append('(' + ', '.join(vals) + ')')
    models = len({(r['brand'], r['model']) for r in rows})
    return ('-- Generated by tools/build_bikes_sql.py from data/bikes.csv '
            '(%d models, %d frame sizes). Do not edit by hand.\n'
            'INSERT INTO bikes (%s) VALUES\n%s;\n') % (models, len(rows), ', '.join(COLUMNS), ',\n'.join(lines))


def replace_block(path, block):
    with open(path, encoding='utf-8') as fh:
        text = fh.read()
    pattern = re.compile(r'(-- BIKES:BEGIN\n).*?(-- BIKES:END)', re.S)
    if not pattern.search(text):
        raise SystemExit('No BIKES:BEGIN/END markers in ' + path)
    text = pattern.sub(lambda m: m.group(1) + block + m.group(2), text)
    with open(path, 'w', encoding='utf-8') as fh:
        fh.write(text)


if __name__ == '__main__':
    rows = load_rows()
    block = build_insert(rows)
    for name in TARGETS:
        replace_block(os.path.join(DB_DIR, name), block)
    print('Wrote %d frame sizes across %d models.' % (len(rows), len({(r['brand'], r['model']) for r in rows})))
