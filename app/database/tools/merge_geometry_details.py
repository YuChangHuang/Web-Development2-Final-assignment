#!/usr/bin/env python3
"""Add the full geometry chart (seat tube, top tube, head tube, BB height, standover,
fork length, tyre) to data/bikes.csv, and append new models.

Usage (from the repo root):
    python3 app/database/tools/merge_geometry_details.py

Inputs (all in app/database/data/sources):
  * bikeinsights_existing.json  page data of the Bike Insights pages the catalogue
                                already cites (one entry per page, published values
                                kept apart from Bike Insights' own calculations)
  * new_<batch>.txt             new models, one block per geometry chart:
                                "## <page>|<name>|<category>|<material>|<source>|sum=<n>"
                                then one CSV line per size (columns in DETAIL_COLS order).
                                The sum is a checksum of every number in the block.
  * new_models.csv              how each new block becomes a catalogue model
                                (brand, model name, years, category, sizes to skip, note)

Only published values are copied. Nothing is calculated or guessed here: the site works
out stack-to-reach, trail and the like from these numbers and labels them as calculated.
"""
import csv
import re
import json
import os
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
DATA = os.path.join(os.path.dirname(HERE), 'data')
SRC = os.path.join(DATA, 'sources')
BIKES = os.path.join(DATA, 'bikes.csv')
sys.path.insert(0, HERE)

BASE_COLS = ['category', 'brand', 'model', 'year', 'year_to', 'frame_size', 'stack_mm', 'reach_mm',
             'head_tube_angle', 'seat_tube_angle', 'chainstay_length_mm', 'wheelbase_mm', 'front_center_mm',
             'bb_drop_mm', 'trail_mm', 'fork_offset_mm', 'wheel_size', 'source_url', 'data_note', 'checked_on']
NEW_COLS = ['seat_tube_mm', 'seat_tube_measure', 'top_tube_eff_mm', 'head_tube_mm', 'bb_height_mm',
            'standover_mm', 'fork_length_mm', 'tyre_mm', 'tyre_max_mm', 'detail_source_url']
ALL_COLS = BASE_COLS + NEW_COLS
DETAIL_COLS = ['size', 'stack', 'reach', 'stl_type', 'stl', 'ett', 'hta', 'sta', 'htl', 'bbdrop', 'bbh', 'cs',
               'fc', 'wb', 'offset', 'forklen', 'standover', 'tire', 'tiremax', 'bsd']
MEASURE = {'ct': 'c-t', 'cc': 'c-c', 'ctt': 'c-tt', 'u': ''}
BI = 'https://bikeinsights.com/bikes/'
TODAY = '2026-12-05'


def num(v):
    if v is None or v == '':
        return None
    try:
        return float(v)
    except ValueError:
        return None


def fmt(v):
    if v is None or v == '':
        return ''
    f = float(v)
    return str(int(f)) if f == int(f) else ('%g' % f)


def pick(g):
    """Published values of one Bike Insights size, in DETAIL_COLS order (mirrors the browser script)."""
    f, k, b = g.get('f') or {}, g.get('k') or {}, g.get('b') or {}
    stl = ('', '')
    for key, t in (('seat_tube_length_center_st_top', 'ct'), ('seat_tube_length_center_center', 'cc'),
                   ('seat_tube_length_center_tt_top', 'ctt'), ('seat_tube_length_unknown', 'u')):
        if f.get(key) is not None:
            stl = (t, f[key])
            break
    first = lambda d, *ks: next((d[x] for x in ks if d.get(x) is not None), '')
    return dict(zip(DETAIL_COLS, [
        g.get('s'), f.get('stack', ''), f.get('reach', ''), stl[0], stl[1],
        first(f, 'effective_top_tube_length_center_center', 'effective_top_tube_length_center_ht_top',
              'effective_top_tube_length_unknown'),
        f.get('head_tube_angle', ''),
        first(f, 'seat_tube_angle', 'effective_seat_tube_angle_st_top', 'effective_seat_tube_angle_unknown',
              'effective_seat_tube_angle_ett_ht_top'),
        f.get('head_tube_length', ''), f.get('bottom_bracket_drop', ''), b.get('bottom_bracket_height', ''),
        f.get('chainstay_length', ''), f.get('front_center', ''), f.get('wheelbase', ''), k.get('offset', ''),
        first(k, 'axle_to_crown_distance', 'length_unknown', 'length'), b.get('standover_height', ''),
        b.get('tire_width', ''), b.get('tire_width_max', ''), b.get('wheel_bsd', '')]))


# Plausible millimetre ranges. Some source pages give lengths in centimetres or inches
# (their unit labels were not kept), so a value outside the range is converted with the
# page's unit (worked out from stack), and dropped if it still makes no sense.
MM_RANGE = {'stack': (400, 760), 'reach': (320, 520), 'stl': (300, 660), 'ett': (440, 660), 'htl': (60, 270),
            'bbdrop': (35, 95), 'bbh': (240, 330), 'cs': (370, 480), 'fc': (530, 730), 'wb': (930, 1160),
            'offset': (30, 70), 'forklen': (330, 440), 'standover': (600, 930), 'tire': (20, 65), 'tiremax': (22, 70)}


def normalise_units(sizes):
    stacks = [num(d['stack']) for d in sizes if num(d['stack'])]
    factor = 1
    if stacks:
        m = sorted(stacks)[len(stacks) // 2]
        factor = 25.4 if m < 35 else (10 if m < 100 else 1)
    for d in sizes:
        for k, (lo, hi) in MM_RANGE.items():
            v = num(d.get(k))
            if v is None:
                continue
            if lo <= v <= hi:
                continue
            for f in (factor, 10, 25.4):
                if lo <= v * f <= hi:
                    d[k] = round(v * f, 1)
                    break
            else:
                d[k] = ''
    return sizes


def details_from(d, url):
    """The NEW_COLS values of one size, from a DETAIL_COLS dict."""
    out = {
        'seat_tube_mm': fmt(d.get('stl')),
        'seat_tube_measure': MEASURE.get(d.get('stl_type') or '', '') if d.get('stl') not in (None, '') else '',
        'top_tube_eff_mm': fmt(d.get('ett')),
        'head_tube_mm': fmt(d.get('htl')),
        'bb_height_mm': fmt(d.get('bbh')),
        'standover_mm': fmt(d.get('standover')),
        'fork_length_mm': fmt(d.get('forklen')),
        'tyre_mm': fmt(d.get('tire')),
        'tyre_max_mm': fmt(d.get('tiremax')),
        'detail_source_url': url,
    }
    # A tyre "max" below the stock tyre is a data-entry slip on the source page.
    if num(out['tyre_max_mm']) is not None and num(out['tyre_mm']) is not None and num(out['tyre_max_mm']) < num(out['tyre_mm']):
        out['tyre_max_mm'] = ''
    return out


BASE_FROM_DETAIL = {'chainstay_length_mm': 'cs', 'wheelbase_mm': 'wb', 'front_center_mm': 'fc',
                    'bb_drop_mm': 'bbdrop', 'fork_offset_mm': 'offset', 'seat_tube_angle': 'sta'}


def close(a, b, tol):
    a, b = num(a), num(b)
    return a is not None and b is not None and abs(a - b) <= tol


def norm_size(s):
    s = str(s or '').strip().lower().replace('cm', '').replace(' ', '')
    return s.split('/')[0] if '/' in s and not s.split('/')[0].isdigit() else s


def fill_group(group, sizes, url):
    """Fill empty detail and base cells of one model's rows from a chart, matching sizes by label + stack/reach."""
    filled = 0
    for r in group:
        match = [d for d in sizes if norm_size(d['size']) == norm_size(r['frame_size'])
                 and close(d['stack'], r['stack_mm'], 1.5) and close(d['reach'], r['reach_mm'], 1.5)]
        if not match:
            # Labels differ ("S" vs "SM", "50" vs "500"): fall back to the one size with the same stack and reach.
            match = [d for d in sizes if close(d['stack'], r['stack_mm'], 0.6) and close(d['reach'], r['reach_mm'], 0.6)]
            if len({(d['stack'], d['reach'], norm_size(d['size'])) for d in match}) != 1:
                continue
        d = max(match, key=lambda x: sum(1 for v in x.values() if v not in ('', None)))
        for c, v in details_from(d, url).items():
            if not r.get(c):
                r[c] = v
        for c, dc in BASE_FROM_DETAIL.items():
            if not r.get(c) and d.get(dc) not in ('', None):
                # A seat angle equal to the head angle is a copy slip on the source page.
                if c == 'seat_tube_angle' and close(d[dc], d.get('hta'), 0.01):
                    continue
                r[c] = fmt(d[dc])
        filled += 1
    return filled


def enrich_from_blocks(rows):
    """Rows copied from a brand page: fill details from a Bike Insights chart of the same model
    (sources/enrich_models.csv names the page for each model; charts are in sources/enrich_*.txt)."""
    from glob import glob
    import importlib
    blocks_mod = importlib.import_module('geometry_blocks')
    cfg_path = os.path.join(SRC, 'enrich_models.csv')
    if not os.path.exists(cfg_path):
        return 0
    blocks = {}
    for p in sorted(glob(os.path.join(SRC, 'enrich_*.txt'))):
        bl = blocks_mod.read(p)
        if not blocks_mod.check(bl):
            raise SystemExit('Checksum mismatch in ' + p)
        for b in bl:
            blocks[b['key']] = b
    filled = 0
    with open(cfg_path, newline='', encoding='utf-8') as fh:
        for c in csv.DictReader(fh):
            b = blocks.get(c['page'])
            if not b:
                raise SystemExit('No block for ' + c['page'])
            group = [r for r in rows if r['brand'] == c['brand'] and r['model'] == c['model']]
            filled += fill_group(group, normalise_units([dict(x) for x in b['rows']]), BI + c['page'])
    return filled


def enrich_existing(rows, pages):
    """Fill NEW_COLS (and empty base cells) for rows whose stack and reach match a cited page."""
    filled = 0
    by_model = {}
    for r in rows:
        by_model.setdefault((r['brand'], r['model'], r['year']), []).append(r)
    for (brand, model, year), group in by_model.items():
        cands = []
        src = group[0]['source_url']
        if src.startswith(BI):
            key = src[len(BI):]
            if key in pages:
                cands.append(key)
        if not cands:
            continue
        for key in cands:
            sizes = normalise_units([pick(g) for g in pages[key].get('geos', [])])
            filled += fill_group(group, sizes, BI + key)
    return filled


def append_new(rows):
    from glob import glob
    import importlib
    blocks_mod = importlib.import_module('geometry_blocks')
    cfg_path = os.path.join(SRC, 'new_models.csv')
    if not os.path.exists(cfg_path):
        return 0
    blocks = {}
    for p in sorted(glob(os.path.join(SRC, 'new_*.txt'))):
        bl = blocks_mod.read(p)
        if not blocks_mod.check(bl):
            raise SystemExit('Checksum mismatch in ' + p)
        for b in bl:
            blocks[b['key']] = b
    existing = {(r['brand'], r['model'], r['frame_size']) for r in rows}
    added = 0
    with open(cfg_path, newline='', encoding='utf-8') as fh:
        for c in csv.DictReader(fh):
            b = blocks.get(c['page'])
            if not b:
                raise SystemExit('No block for ' + c['page'])
            skip = {s.strip() for s in (c.get('skip_sizes') or '').split(';') if s.strip()}
            blank = {s.strip() for s in (c.get('blank_fields') or '').split(';') if s.strip()}
            normalise_units(b['rows'])
            src = b['src'] if b['src'].startswith('http') else ''
            for d in b['rows']:
                if d['size'] in skip or (c['brand'], c['model'], d['size']) in existing:
                    continue
                d = {k: ('' if k in blank else v) for k, v in d.items()}
                note = 'Copied from Bike Insights (%s build); brand page it cites: %s.' % (b['name'].strip(), src or 'none')
                if c.get('note'):
                    note += ' ' + c['note']
                r = {
                    'category': c['category'], 'brand': c['brand'], 'model': c['model'], 'year': c['year'],
                    'year_to': c.get('year_to', ''), 'frame_size': re.sub(r'^(\d+)\s*cm$', r'\1', d['size'].strip()), 'stack_mm': fmt(d['stack']),
                    'reach_mm': fmt(d['reach']), 'head_tube_angle': fmt(d['hta']), 'seat_tube_angle': fmt(d['sta']),
                    'chainstay_length_mm': fmt(d['cs']), 'wheelbase_mm': fmt(d['wb']), 'front_center_mm': fmt(d['fc']),
                    'bb_drop_mm': fmt(d['bbdrop']), 'trail_mm': '', 'fork_offset_mm': fmt(d['offset']),
                    'wheel_size': '650b' if d.get('bsd') == '584' else '700c', 'source_url': BI + c['page'],
                    'data_note': note, 'checked_on': TODAY,
                }
                r.update(details_from(d, BI + c['page']))
                rows.append(r)
                added += 1
    return added


def main():
    with open(BIKES, newline='', encoding='utf-8') as fh:
        rows = list(csv.DictReader(fh))
    for r in rows:
        for c in NEW_COLS:
            r.setdefault(c, '')
    with open(os.path.join(SRC, 'bikeinsights_existing.json'), encoding='utf-8') as fh:
        pages = json.load(fh)
    filled = enrich_existing(rows, pages)
    filled += enrich_from_blocks(rows)
    added = append_new(rows)
    with open(BIKES, 'w', newline='', encoding='utf-8') as fh:
        w = csv.DictWriter(fh, fieldnames=ALL_COLS, lineterminator='\n')
        w.writeheader()
        for r in rows:
            w.writerow({c: r.get(c, '') for c in ALL_COLS})
    print('sizes enriched: %d, new sizes added: %d, total rows: %d' % (filled, added, len(rows)))


if __name__ == '__main__':
    main()
