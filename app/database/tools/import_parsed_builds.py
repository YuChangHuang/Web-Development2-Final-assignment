#!/usr/bin/env python3
"""Add builds.csv rows from a brand dump whose part fields were already parsed in the browser.

Input JSON: FK = field names, S = string table, R = rows of
  [model idx, page title, first year, last year, url path, [FK value idxs], "size:stem/bar/crank/saddle ...",
   "fields;with;several;values"]
Years: the page was listed in the brand archive for first..last year; the build is stored with that range.
Sizes the catalogue model lacks are dropped; fields with several values for one size are marked unverified
(the first value is kept). Run estimate_builds.py and build_builds_sql.py afterwards.

Usage: python3 import_parsed_builds.py Trek https://www.trekbikes.com/us/en_US/bikes/ sources/builds_trek_archive.json "note"
"""
import csv
import json
import os
import re
import sys
from pathlib import Path

DATA = Path(__file__).resolve().parent.parent / 'data'


def slug(t):
    t = t.replace('É', 'E').replace('é', 'e')
    return re.sub(r'-+', '-', re.sub(r'[^a-z0-9]+', '-', t.lower())).strip('-')


def main():
    brand, base, src = sys.argv[1:4]
    extra = sys.argv[4] if len(sys.argv) > 4 else ''
    d = json.loads((DATA / src).read_text(encoding='utf-8'))
    S, FK = d['S'], d['FK']
    cat = {}
    for r in csv.DictReader(open(DATA / 'bikes.csv', encoding='utf-8')):
        if r['brand'] == brand:
            c = cat.setdefault(r['model'], {'sizes': [], 'year': r['year'], 'category': r['category']})
            c['sizes'].append(r['frame_size'])
    path = DATA / 'builds.csv'
    with open(path, encoding='utf-8', newline='') as f:
        rd = csv.DictReader(f)
        fields, rows = rd.fieldnames, list(rd)
    have = {r['build_key'] for r in rows}
    added, skipped, dropped = 0, [], []
    for mi, title, y0, y1, url, vals, per, multi in d['R']:
        model = S[mi]
        key = f"{slug(brand)}-{y0}-{slug(title.replace("'s", 's'))}"
        if key in have:
            key += '-' + (re.search(r'/p/(\d+)', url) or re.search(r'(\d+)', url)).group(1)
        if key in have or model not in cat:
            skipped.append(key)
            continue
        have.add(key)
        c = cat[model]
        f = dict(zip(FK, (S[i] for i in vals)))
        if not f.get('crankset.chainrings'):
            m = re.search(r'(\d{2})x(\d{2})', f.get('crankset.model', ''))
            if m:
                f['crankset.chainrings'] = f'{m.group(1)}/{m.group(2)}'
                f['crankset.model'] = re.sub(r',?\s*\d{2}x\d{2}', '', f['crankset.model'])
        years = f'{y0}' if y0 == y1 else f'{y0}–{y1}'
        note = (f"From {brand}'s own bike archive ({years} models); per-size stem length, bar width, crank length "
                f"and saddle width from {os.environ.get('PER_SIZE_FROM', 'its spec list')}. Matched to the {model} chart by stack and reach.")
        if extra:
            note += ' ' + extra
        if multi:
            note += ' Several values listed for one size: the first is stored and marked unverified.'
        for item in per.split(' '):
            size, v = item.split(':')
            if size not in c['sizes']:
                dropped.append(f'{key}:{size}')
                continue
            stem, bar, crank, saddle = v.split('/')
            row = {k: '' for k in fields}
            row.update({k: f.get(k, '') for k in FK})
            row.update({
                'build_key': key, 'brand': brand, 'model': model, 'year': str(y0),
                'year_to': str(y1) if y1 != y0 else '', 'geometry_year': c['year'] if c['year'] != str(y0) else '',
                'category': c['category'], 'build_name': title, 'frame_size': size,
                'stem.cockpit': 'separate' if f.get('stem.model') else '', 'stem.length_mm': stem,
                'handlebar.width_mm': bar, 'crankset.length_mm': crank, 'saddle.width_mm': saddle,
                'source_url': base + url, 'unverified': multi, 'data_note': note, 'checked_on': '2026-12-05',
            })
            rows.append(row)
        added += 1
    with open(path, 'w', encoding='utf-8', newline='') as f:
        w = csv.DictWriter(f, fieldnames=fields, lineterminator='\n')
        w.writeheader()
        w.writerows(rows)
    print(f'added {added}; skipped {skipped}')
    print(f'dropped sizes: {dropped}')


if __name__ == '__main__':
    main()
