#!/usr/bin/env python3
"""Turn brand bike-archive pages (collected in the browser) into builds.csv rows.

Input: data/sources/builds_<brand>_archive.json, a compact dump of the spec text
and per-size table copied from each archive page:
  F  = spec field codes, S = string table, P = per-size tables
       ({size: [stem length, bar width, crank length, saddle width]}),
  R  = [model index, year, page title, url path, F string indexes..., P index]
The model was chosen in the browser by matching the page's stack/reach table to
the catalogue (bikes.csv) chart; only pages that matched are in the file.

Only values printed on the page are stored. Parsing rules:
  - handlebar reach/drop/flare and seatpost offset come from the part text
  - cassette is the last "NN-NN" range, tyre width the "700xNN" size
  - a stem "N-degree rise" is stored as N and flagged unverified (mounting sign)
Rows whose build_key already exists are skipped; sizes the catalogue model does
not have are dropped. Run estimate_builds.py and build_builds_sql.py after.

Usage: python3 import_archive_builds.py Specialized https://www.specialized.com/us/en/ sources/builds_specialized_archive.json
"""
import csv
import json
import re
import sys
from pathlib import Path

DATA = Path(__file__).resolve().parent.parent / 'data'
CHECKED_ON = '2026-12-05'


def slug(text):
    return re.sub(r'-+', '-', re.sub(r'[^a-z0-9]+', '-', text.lower())).strip('-')


def first(text):
    return text.split(',')[0].strip() if text else ''


def num(text):
    if not text:
        return ''
    v = float(text)
    return str(int(v)) if v == int(v) else str(v)


def bar_dims(text):
    """reach, drop, flare from Specialized bar text."""
    reach = drop = flare = ''
    m = re.search(r'([\d.]+)\s*mm\s*drop\s*x\s*([\d.]+)\s*mm\s*reach', text, re.I)
    if m:
        drop, reach = m.group(1), m.group(2)
    else:
        m = re.search(r'([\d.]+)\s*x\s*([\d.]+)\s*mm', text)
        if m:
            a, b = float(m.group(1)), float(m.group(2))
            reach, drop = (m.group(1), m.group(2)) if a < b else (m.group(2), m.group(1))
    m = re.search(r'([\d.]+)\s*(?:º|°|d\b|-degree|degree)\s*flare', text, re.I)
    if m:
        flare = m.group(1)
    return num(reach), num(drop), num(flare)


def bar_model(text):
    parts = [p.strip() for p in text.split(',')]
    keep = [p for p in parts if not re.search(r'\d+(\.\d+)?\s*(mm|x)|flare|clamp|^\d', p, re.I)]
    return ', '.join(keep[:2]) if keep else parts[0]


def stem_model(text):
    parts = [p.strip() for p in text.split(',')]
    keep = [p for p in parts if not re.search(r'degree|bolt|mm|rise', p, re.I)]
    name = ', '.join(keep[:2]) if keep else ''
    name = re.sub(r'^Specialized,\s*', 'Specialized ', name)
    if not name or name.lower().startswith(('3d', 'alloy')):
        name = 'Specialized ' + (name or 'alloy')
    return name


def stem_angle(text):
    m = re.search(r'(\d+)\s*-?\s*degree', text, re.I)
    return m.group(1) if m else ''


def rings(crank, chainrings):
    for t in (crank, chainrings):
        m = re.search(r'\b(\d{2})\s*-\s*(\d{2})\s*[tT]\b', t or '')
        if m:
            return m.group(1) + '/' + m.group(2)
        m = re.search(r'\b(\d{2}(?:/\d{2})?)\s*[tT]\b', t or '')
        if m:
            return m.group(1)
        m = re.search(r'\b(\d{2})\s+Teeth', t or '', re.I)
        if m:
            return m.group(1)
    return ''


def crank_model(text):
    text = re.sub(r'^NEW\s+', '', text.strip())
    return re.sub(r'\s*-\s*\d{2}/\d{2}t$', '', text.strip(), flags=re.I)


def cassette(text):
    best = ''
    for a, b in re.findall(r'(?<![\w-])(\d{1,2})-(\d{2,3})(?![\d])', text or ''):
        if int(a) < int(b):
            best = f'{a}-{b}'
    return best


def groupset(rd, levers, cs):
    base = (rd or levers or '').replace('NEW ', '').strip()
    base = re.sub(r'\s+', ' ', base)
    if not base:
        return ''
    if not re.search(r'speed|sp\b', base, re.I):
        m = re.search(r'(\d{1,2})\s*-?\s*(?:speed|sp)\b', (cs or '') + ' ' + (levers or ''), re.I)
        if m:
            base += f', {m.group(1)}-speed'
    return base


def seat_offset(text):
    m = re.search(r'(\d+)\s*mm\s*(offset|setback)', text or '', re.I)
    return m.group(1) if m else ''


def seatpost_model(text):
    parts = [p.strip() for p in (text or '').split(',')]
    keep = [p for p in parts if not re.search(r'offset|setback|\d+(\.\d+)?mm|hardware|clamp|bolt', p, re.I)]
    return ', '.join(keep[:2]) if keep else first(text)


def wheel(text, rim):
    model = first(text)
    m = re.search(r'(\d+(?:\.\d+)?)\s*mm\s*(?:internal|inner)', (text or '') + ' ' + (rim or ''), re.I)
    return model, (num(m.group(1)) if m else '')


def tyre(text):
    m = re.search(r'700\s*x\s*(\d+)', text or '', re.I)
    width = m.group(1) if m else ''
    parts = [p.strip() for p in (text or '').split(',')]
    keep = [p for p in parts if not re.search(r'700\s*x|tpi|bead|blackbelt|protection|tubeless|2b|sidewall|flak', p, re.I)]
    name = keep[0] if keep else re.sub(r'\s*700\s*x.*$', '', parts[0], flags=re.I)
    return name.strip(), width


def build_name(title):
    t = re.sub(r"^Men's\s+", '', title.strip())
    for sep in (' - ', ' – '):
        if sep in t:
            a, b = t.split(sep, 1)
            return f'{a.strip()} ({b.strip()})'
    return t


def main():
    brand, base_url, src = sys.argv[1], sys.argv[2], sys.argv[3]
    d = json.loads((DATA / src).read_text(encoding='utf-8'))
    S = [re.sub(r'\s+', ' ', x.replace('\u00a0', ' ')).strip() for x in d['S']]
    P, F = d['P'], d['F']

    cat = {}
    for r in csv.DictReader(open(DATA / 'bikes.csv', encoding='utf-8')):
        if r['brand'] == brand:
            c = cat.setdefault(r['model'], {'sizes': [], 'year': r['year'], 'year_to': r['year_to'], 'category': r['category']})
            c['sizes'].append(r['frame_size'])

    path = DATA / 'builds.csv'
    with open(path, encoding='utf-8', newline='') as f:
        reader = csv.DictReader(f)
        fields = reader.fieldnames
        rows = list(reader)
    have = {r['build_key'] for r in rows}

    added, skipped, dropped = 0, [], []
    for rec in d['R']:
        model, year, url = S[rec[0]], rec[1], rec[3]
        title = re.sub(r'\s+', ' ', rec[2].replace('\u00a0', ' '))
        spec = dict(zip(F, (S[i] for i in rec[4:4 + len(F)])))
        per = P[rec[4 + len(F)]]
        key = f"{slug(brand)}-{year}-{slug(re.sub(r'/p/.*$', '', url)).replace('mens-', '', 1)}"
        if key in have or model not in cat:
            skipped.append(key)
            continue
        have.add(key)
        c = cat[model]
        reach, drop, flare = bar_dims(spec['hb'])
        wmodel, iw = wheel(spec['fw'], spec['rim'])
        tname, tw = tyre(spec['ft'])
        angle = stem_angle(spec['st'])
        cockpit = 'integrated' if re.search(r'cockpit|one-piece', spec['st'] + spec['hb'], re.I) else 'separate'
        unverified = ['stem.angle_deg'] if angle else []
        y0, y1 = int(c['year']), int(c['year_to'] or c['year'])
        note = (f"From {brand}'s own bike archive ({year} model); per-size stem length, bar width, crank length "
                f"and saddle width from its geometry table. Matched to the {model} chart by stack and reach.")
        if not spec['st'] and not spec['hb']:
            note = (f"From {brand}'s own bike archive ({year} model): the page lists per-size stem length, bar width, "
                    f"crank length and saddle width only. Matched to the {model} chart by stack and reach.")
        for size, vals in per.items():
            if size not in c['sizes']:
                dropped.append(f'{key}:{size}')
                continue
            stem_len, bar_w, crank_len, saddle_w = vals
            rows.append({
                'build_key': key, 'brand': brand, 'model': model, 'year': str(year), 'year_to': '',
                'geometry_year': str(y0) if not (y0 <= year <= y1) or y0 != year else '',
                'category': c['category'], 'build_name': build_name(title), 'frame_size': size,
                'stem.model': stem_model(spec['st']) if spec['st'] else '', 'stem.cockpit': cockpit if spec['st'] else '',
                'stem.length_mm': num(stem_len), 'stem.angle_deg': angle, 'spacers.height_mm': '',
                'handlebar.model': bar_model(spec['hb']) if spec['hb'] else '', 'handlebar.width_mm': num(bar_w),
                'handlebar.reach_mm': reach, 'handlebar.drop_mm': drop, 'handlebar.rise_mm': '', 'handlebar.flare_deg': flare,
                'crankset.model': crank_model(spec['ck']), 'crankset.length_mm': num(crank_len),
                'crankset.chainrings': rings(spec['ck'], spec['cr']),
                'groupset.model': groupset(spec['rd'], spec['sl'], spec['cs']), 'groupset.cassette': cassette(spec['cs']),
                'saddle.model': first(spec['sd']), 'saddle.width_mm': num(saddle_w),
                'seatpost.model': seatpost_model(spec['sp']), 'seatpost.offset_mm': seat_offset(spec['sp']),
                'wheels.model': wmodel, 'wheels.internal_width_mm': iw,
                'tyres.model': tname, 'tyres.width_mm': tw,
                'source_url': base_url + url, 'unverified': ';'.join(unverified), 'estimated': '',
                'data_note': note, 'checked_on': CHECKED_ON,
            })
        added += 1

    with open(path, 'w', encoding='utf-8', newline='') as f:
        w = csv.DictWriter(f, fieldnames=fields, lineterminator='\n')
        w.writeheader()
        w.writerows(rows)
    print(f'added {added} builds; skipped {len(skipped)}: {skipped}')
    print(f'dropped sizes not in the catalogue chart: {dropped}')


if __name__ == '__main__':
    main()
