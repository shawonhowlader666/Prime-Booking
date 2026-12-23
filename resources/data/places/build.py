"""Builds places.tsv and areas.json: every village, union, upazila, ghat, island and haor of Bangladesh.

    python build.py <folder>     the folder holds BD.txt and alt.txt (GeoNames "BD" and "alternatenames/BD")
                                 and unions.json, upazilas.json, districts.json (nuhil/bangladesh-geocode)

Sources: GeoNames, https://www.geonames.org, CC BY 4.0. nuhil/bangladesh-geocode, MIT.
place_key() must stay the same as BangladeshPlaceSearch::key() in PHP.
"""
import json, re, sys, unicodedata
from pathlib import Path

src, here = Path(sys.argv[1]), Path(__file__).parent
registry = json.loads((here.parent / 'bangladesh_geo.json').read_text('utf8'))


def ascii_name(s):
    return ''.join(c for c in unicodedata.normalize('NFKD', s) if not unicodedata.combining(c)).replace('’', "'").replace('‘', "'").strip()


def place_key(s):
    s = unicodedata.normalize('NFC', s).lower()
    if re.search('[\u0980-\u09ff]', s):
        return re.sub('[^\u0980-\u09ff0-9]', '', s)
    s = re.sub('[^a-z0-9]', '', s)
    for a, b in (('ee', 'i'), ('oo', 'u'), ('ph', 'f'), ('x', 'ks'), ('sh', 's'), ('v', 'b'), ('z', 'j'), ('w', 'o'), ('q', 'k')):
        s = s.replace(a, b)
    return re.sub(r'(.)\1+', r'\1', s)


def clean(s):
    return re.sub(r'\s+(Upazila Parishad|Upazila|Thana|District|Zila|Union)$', '', ascii_name(s), flags=re.I)


# GeoNames names that are not the upazila's real name.
FIX = {'Bogra': 'Bogura Sadar', 'Jessore Sadar': 'Jashore Sadar', 'Manikgonj Sadar': 'Manikganj Sadar', 'Jamalpur': 'Jamalpur Sadar', 'Faridpur U': 'Faridpur',
       'Dawlatpur': 'Daulatpur', 'Palong': 'Shariatpur Sadar', 'Nawabganj Sadar': 'Chapainawabganj Sadar', 'Kotwali': '',
       'Comilla Sadar': 'Cumilla Sadar', 'Jhalokati Sadar': 'Jhalokathi Sadar', 'Netrokona S': 'Netrokona Sadar'}


def upazila_name(s):
    s = re.sub(r' S\.$', ' Sadar', clean(s))
    return '' if '(' in s else FIX.get(s, s)


def table(name):
    return next(t['data'] for t in json.loads((src / name).read_text('utf8')) if t.get('type') == 'table')


rows = [l.split('\t') for l in (src / 'BD.txt').read_text('utf8').split('\n') if l]
bangla = {}
for a in (l.split('\t') for l in (src / 'alt.txt').read_text('utf8').split('\n') if l):
    if a[2] == 'bn' and re.search('[\u0980-\u09ff]', a[3]) and (a[1] not in bangla or a[4] == '1'):
        bangla[a[1]] = a[3].strip()

districts = {}
for d in registry['districts']:
    for n in [d['name'], *d.get('aliases', [])]:
        districts[place_key(n)] = d
upazilas = {}
for u in registry['upazilas']:
    for n in [u['name'], *u.get('aliases', [])]:
        upazilas.setdefault((u['district'], place_key(n)), u)

districts[place_key('Kishoregonj')] = districts[place_key('Kishoreganj')]

missing = set()


def district_of(names):
    for n in names:
        if place_key(clean(n)) in districts:
            return districts[place_key(clean(n))]
    missing.add(names[0])


areas, area_ids = [], {}


def area(upazila, upazila_bn, d):
    """Index of an upazila (or of a district alone) in areas.json."""
    k = (upazila, d['name'])
    if k not in area_ids:
        area_ids[k] = len(areas)
        areas.append([upazila, upazila_bn, d['name'], d['bn_name'], d['division']])
    return area_ids[k]


adm2 = {r[11]: district_of([r[1], *r[3].split(',')]) for r in rows if r[7] == 'ADM2'}
adm3, adm4 = {}, {}
for r in rows:
    if r[7] == 'ADM3' and adm2.get(r[11]):
        d = adm2[r[11]]
        u = next((upazilas[(d['name'], place_key(upazila_name(n)))] for n in [r[1], *r[3].split(',')] if (d['name'], place_key(upazila_name(n))) in upazilas), None)
        adm3[r[12]] = area(u['name'], u['bn_name'], d) if u else area(upazila_name(r[1]), re.sub(' উপজেলা$', '', bangla.get(r[0], '')) if upazila_name(r[1]) else '', d)
    if r[7] == 'ADM4':
        adm4[r[13]] = clean(r[1])

seen, groups = set(), {}


def add(group, kind, name, bn, aliases, union, area_id):
    name = ascii_name(name)
    if not name or (place_key(name), area_id, kind) in seen:
        return
    seen.add((place_key(name), area_id, kind))
    keys = list(dict.fromkeys(k for k in map(place_key, [name, bn, *aliases]) if len(k) > 1))
    groups.setdefault(group, []).append('\t'.join(['|' + '|'.join(keys) + '|', kind, name, bn, union if union != name else '', str(area_id)]))


for d in registry['districts']:
    add(0, 'district', d['name'], d['bn_name'], d.get('aliases', []), '', area('', '', d))
for s in registry['tourist_spots']:
    if s['name'] not in {d['name'] for d in registry['districts']}:
        add(1, 'spot', s['name'], s['bn_name'], s.get('aliases', []), '', area('', '', next(d for d in registry['districts'] if d['name'] == s['district'])))
for line in (here / 'ghats.tsv').read_text('utf8').strip().split('\n'):
    kind, name, bn, upazila, district = line.split('\t')
    if name in {s['name'] for s in registry['tourist_spots']}:
        continue
    d = districts[place_key(district)]
    u = upazilas[(d['name'], place_key(upazila))] if upazila else None
    add(1, kind, name, bn, [], '', area(u['name'], u['bn_name'], d) if u else area('', '', d))
for u in registry['upazilas']:
    add(2, 'upazila', u['name'], u['bn_name'], u.get('aliases', []), '', area('', '', districts[place_key(u['district'])]))

nd = {x['id']: district_of([x['name']]) for x in table('districts.json')}
nu = {x['id']: x for x in table('upazilas.json')}
for x in table('unions.json'):
    p = nu[x['upazilla_id']]
    d = nd[p['district_id']]
    if d:
        u = upazilas.get((d['name'], place_key(p['name'])))
        add(3, 'union', x['name'], x['bn_name'].strip(), [], '', area(u['name'], u['bn_name'], d) if u else area(p['name'], p['bn_name'].strip(), d))

KINDS = {'ISL': (2, 'island'), 'LDNG': (2, 'ghat'), 'LK': (4, 'haor'), 'SWMP': (4, 'haor'), 'MKT': (4, 'bazar'), 'LCTY': (5, 'village'), 'AREA': (5, 'village')}
# Islands, haors and ghats often carry no district code: they take the area of the nearest village.
coded = [(float(r[4]), float(r[5]), r) for r in rows if r[6] == 'P' and r[12] in adm3]
for r in rows:
    if r[7] in KINDS and not adm2.get(r[11]):
        y, x = float(r[4]), float(r[5])
        near = min(coded, key=lambda c: (c[0] - y) ** 2 + (c[1] - x) ** 2)
        if (near[0] - y) ** 2 + (near[1] - x) ** 2 < 0.06:
            r[10:14] = [near[2][10], near[2][11], near[2][12], '']

for r in rows:
    group, kind = (5, 'village') if r[6] == 'P' else KINDS.get(r[7], (None, None))
    if kind and adm2.get(r[11]) and not re.search(r'\d', r[2]):
        aid = adm3.get(r[12])
        aid = area('', '', adm2[r[11]]) if aid is None else aid
        add(group, kind, r[2], bangla.get(r[0], ''), [a for a in r[3].split(',') if re.fullmatch(r"[A-Za-z' .\-]+", a)][:5], adm4.get(r[13], ''), aid)

lines = [l for g in sorted(groups) for l in sorted(groups[g], key=lambda l: l.split('\t')[2])]
(here / 'places.tsv').write_text('\n'.join(lines) + '\n', 'utf8', newline='\n')
(here / 'areas.json').write_text(json.dumps(areas, ensure_ascii=False, separators=(',', ':')), 'utf8', newline='\n')
print(len(lines), 'places,', len(areas), 'areas; districts not matched:', missing or 'none')
