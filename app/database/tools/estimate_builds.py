#!/usr/bin/env python3
"""Fill stem length, bar width and crank length that a brand does not publish, with a typical value for the size.

Usage (from the repo root, after editing data/builds.csv and before build_builds_sql.py):
    python3 app/database/tools/estimate_builds.py

Riders asked for these three numbers on every stock bike, but many brands (Cannondale before 2025, Wilier, Cube,
Lapierre, older Trek and Merida sizes, ...) only name the part. For each empty cell this script looks, in order, for:
  1. the same brand, model and frame size in another model year that the brand does publish (nearest year first);
  2. the same brand's bikes of the same category whose stack and reach are within 10 mm (5 nearest);
  3. bikes of the same category from any brand whose stack and reach are within 12 mm (7 nearest; 25 mm for frames
     at the ends of the range).
It takes the most common value of what it finds (the median when there is a tie), rounds it to sizes parts come in,
writes it into the cell, lists the field in the row's `estimated` column and says in data_note where it came from.
The site shows these values as "estimate · check" and the sizing report says it used them.

Running it again first removes its own earlier estimates, so it can be run after every data change.
"""
import collections
import csv
import math
import os
import re
import statistics

HERE = os.path.dirname(os.path.abspath(__file__))
DATA = os.path.join(os.path.dirname(HERE), 'data')
BUILDS = os.path.join(DATA, 'builds.csv')
BIKES = os.path.join(DATA, 'bikes.csv')
FIELDS = {  # field: (label, rounding step, plausible range)
    'stem.length_mm': ('stem', 10, (50, 140)),
    'handlebar.width_mm': ('bar', 10, (340, 480)),
    'crankset.length_mm': ('crank', 2.5, (145, 180)),
}
NOTE_RE = re.compile(r'\s*Estimated \(not published by .*$', re.S)  # always the last sentence
NOTE_MAX = 1000


def num(v):
    f = float(v)
    return int(f) if f == int(f) else f


def snap(v, step):
    return num(round(v / step) * step)


def pick(values, step):
    """Most common value; median of the values when several are equally common."""
    c = collections.Counter(snap(v, step) for v in values)
    top = c.most_common()
    best = [v for v, n in top if n == top[0][1]]
    return best[0] if len(best) == 1 else snap(statistics.median(values), step)


def main():
    with open(BUILDS, newline='', encoding='utf-8') as fh:
        rows = list(csv.DictReader(fh))
    cols = list(rows[0].keys())
    if 'estimated' not in cols:
        cols.insert(cols.index('unverified') + 1, 'estimated')
    with open(BIKES, newline='', encoding='utf-8') as fh:
        bikes = list(csv.DictReader(fh))

    # Undo the previous run.
    for r in rows:
        for f in filter(None, (r.get('estimated') or '').split(';')):
            r[f] = ''
        r['estimated'] = ''
        r['data_note'] = NOTE_RE.sub('', r['data_note']).strip()

    charts = collections.defaultdict(list)
    for b in bikes:
        charts[(b['brand'], b['model'], b['frame_size'])].append(b)

    def geometry(r):
        year = int(r['geometry_year'] or r['year'])
        for b in charts.get((r['brand'], r['model'], r['frame_size']), []):
            if int(b['year']) <= year <= int(b['year_to'] or b['year']):
                return float(b['stack_mm']), float(b['reach_mm'])
        return None

    geo = [geometry(r) for r in rows]
    official = {f: [i for i, r in enumerate(rows) if r[f] != ''] for f in FIELDS}

    def nearest(i, f, pool, limit, k):
        if geo[i] is None:
            return []
        s0, r0 = geo[i]
        hits = []
        for j in pool:
            if geo[j] is None or j == i:
                continue
            ds, dr = abs(geo[j][0] - s0), abs(geo[j][1] - r0)
            if ds <= limit and dr <= limit:
                hits.append((math.hypot(ds, dr), j))
        hits.sort()
        # one value per build, so a brand with many builds of one bike does not outvote the rest
        seen, out = set(), []
        for d, j in hits:
            if rows[j]['build_key'] not in seen:
                seen.add(rows[j]['build_key'])
                out.append((d, j))
            if len(out) == k:
                break
        return out

    counts = collections.Counter()
    for i, r in enumerate(rows):
        done = []
        for f, (label, step, (lo, hi)) in FIELDS.items():
            if r[f] != '':
                continue
            pool = official[f]
            value = basis = None
            same = [j for j in pool if rows[j]['brand'] == r['brand'] and rows[j]['model'] == r['model']
                    and rows[j]['frame_size'] == r['frame_size']]
            if same:
                dy = min(abs(int(rows[j]['year']) - int(r['year'])) for j in same)
                near = [j for j in same if abs(int(rows[j]['year']) - int(r['year'])) == dy]
                value = pick([float(rows[j][f]) for j in near], step)
                years = sorted({rows[j]['year'] for j in near})
                basis = f"{r['brand']}'s own {r['model']} {'/'.join(years)} spec for size {r['frame_size']}"
            if value is None:
                hits = nearest(i, f, [j for j in pool if rows[j]['brand'] == r['brand'] and rows[j]['category'] == r['category']], 10, 5)
                if hits:
                    value = pick([float(rows[j][f]) for _, j in hits], step)
                    models = sorted({rows[j]['model'] for _, j in hits})
                    basis = f"{r['brand']} {', '.join(models[:3])} sizes with stack and reach within 10 mm"
            if value is None:
                hits = nearest(i, f, [j for j in pool if rows[j]['category'] == r['category']], 12, 7)
                if len(hits) >= 3:
                    value = pick([float(rows[j][f]) for _, j in hits], step)
                    basis = f"{len(hits)} {r['category']} bikes (all brands) with stack and reach within 12 mm"
            if value is None:  # very small or very big frames: widen the search
                hits = nearest(i, f, [j for j in pool if rows[j]['category'] == r['category']], 25, 7)
                if len(hits) >= 3:
                    value = pick([float(rows[j][f]) for _, j in hits], step)
                    basis = f"{len(hits)} {r['category']} bikes (all brands) with stack and reach within 25 mm"
            if value is None or not lo <= value <= hi:
                continue
            r[f] = str(value)
            done.append((f, label, value, basis))
            counts[(r['brand'], f)] += 1
        r['_done'] = done

    # Bigger frames never get a shorter stem, narrower bar or shorter crank than the size below them.
    builds = collections.OrderedDict()
    for r in rows:
        builds.setdefault(r['build_key'], []).append(r)
    for brs in builds.values():
        for f, (label, step, _) in FIELDS.items():
            seq = [r for r in brs if r[f] != '']
            if len(seq) < 2 or not all(f in [d[0] for d in r['_done']] for r in seq):
                continue
            blocks = []  # pool adjacent violators
            for r in seq:
                blocks.append([float(r[f]), 1, [r]])
                while len(blocks) > 1 and blocks[-2][0] > blocks[-1][0]:
                    v2, n2, r2 = blocks.pop()
                    v1, n1, r1 = blocks.pop()
                    blocks.append([(v1 * n1 + v2 * n2) / (n1 + n2), n1 + n2, r1 + r2])
            for v, n, rs in blocks:
                for r in rs:
                    r[f] = str(snap(v, step))
                    r['_done'] = [(ff, l, num(float(r[ff])) if ff == f else val, b) for ff, l, val, b in r['_done']]

    for r in rows:
        done = r.pop('_done')
        if done:
            r['estimated'] = ';'.join(f for f, *_ in done)
            by_basis = collections.OrderedDict()
            for f, label, value, basis in done:
                by_basis.setdefault(basis, []).append(f'{label} {value} mm')
            text = '; '.join(f"{' and '.join(v)} from {b}" for b, v in by_basis.items())
            note = f' Estimated (not published by {r["brand"]} for this size), typical values: {text}.'
            if len(r['data_note']) + len(note) > NOTE_MAX:
                note = f' Estimated (not published by {r["brand"]} for this size), typical values: ' \
                       + ', '.join(f'{l} {v} mm' for _, l, v, _ in done) + '.'
            r['data_note'] = (r['data_note'] + note).strip()

    with open(BUILDS, 'w', newline='', encoding='utf-8') as fh:
        w = csv.DictWriter(fh, fieldnames=cols, lineterminator='\n')
        w.writeheader()
        w.writerows(rows)
    total = sum(counts.values())
    print(f'Estimated {total} values on {sum(1 for r in rows if r["estimated"])} build sizes.')
    by_brand = collections.defaultdict(dict)
    for (b, f), n in counts.items():
        by_brand[b][FIELDS[f][0]] = n
    for b in sorted(by_brand):
        print(' ', b, by_brand[b])


if __name__ == '__main__':
    main()
