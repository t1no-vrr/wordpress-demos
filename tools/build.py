#!/usr/bin/env python3
"""Packs themes, plugins and demo content into dist/ and writes the blueprints for WordPress Playground."""
import json, pathlib, zipfile
root = pathlib.Path(__file__).resolve().parent.parent
RAW = 'https://raw.githubusercontent.com/t1no-vrr/wordpress-demos/main/'
SITES = {
    'catalog': dict(theme='pidiom', plugins=['two-lang', 'site-leads', 'catalog-prices'], lang='uk', title='Підйом: каталог складської техніки', about='Catalogue without a cart: price update from Excel, request forms, Ukrainian and English'),
    'kitchen': dict(theme='stilnytsia', plugins=['two-lang', 'site-leads', 'kitchen-works'], lang='uk', title='Стільниця: кухні на замовлення', about='Kitchen workshop: gallery a manager fills in, step-by-step estimate, Ukrainian and English'),
    'law': dict(theme='calloway', plugins=['two-lang', 'site-leads'], lang='', title='Calloway Duarte: law office', about='Six pages in English and Spanish, spam protection, messengers, search markup'),
}
dist = root / 'dist'; dist.mkdir(exist_ok=True)

def pack(name, files):
    with zipfile.ZipFile(dist / f'{name}.zip', 'w', zipfile.ZIP_DEFLATED) as z:
        for src, dst in sorted(files, key=lambda f: f[1]):
            i = zipfile.ZipInfo(dst, (2026, 12, 30, 12, 0, 0)); i.compress_type = zipfile.ZIP_DEFLATED; i.external_attr = 0o644 << 16
            z.writestr(i, src.read_bytes())

def tree(folder, inside):
    return [(f, f'{inside}/{f.relative_to(folder)}') for f in folder.rglob('*') if f.is_file() and f.name != '.gitkeep']

for kind in ('themes', 'plugins'):
    for d in (root / kind).iterdir():
        pack(d.name, tree(d, d.name))
for site, s in SITES.items():
    pack(f'demo-{site}', [(root / 'demo/helpers.php', 'helpers.php')] + [(f, n.lstrip('/')) for f, n in tree(root / 'demo' / site, '') if f.name != 'blueprint.json'])
    url = lambda n: {'resource': 'url', 'url': f'{RAW}dist/{n}.zip'}
    steps = [{'step': 'login', 'username': 'admin', 'password': 'password'}]
    if s['lang']:
        steps.append({'step': 'setSiteLanguage', 'language': s['lang']})
    steps += [{'step': 'installPlugin', 'pluginData': url(p), 'options': {'activate': True}} for p in s['plugins']]
    steps.append({'step': 'installTheme', 'themeData': url(s['theme']), 'options': {'activate': True}})
    steps.append({'step': 'unzip', 'zipFile': url(f'demo-{site}'), 'extractToPath': '/wordpress/wp-content/demo'})
    steps.append({'step': 'runPHP', 'code': "<?php require '/wordpress/wp-load.php'; wp_set_current_user( 1 ); require '/wordpress/wp-content/demo/seed.php';"})
    b = {'$schema': 'https://playground.wordpress.net/blueprint-schema.json', 'meta': {'title': s['title'], 'description': s['about'], 'author': 't1no-vrr', 'categories': ['Demo']}, 'landingPage': '/', 'preferredVersions': {'php': '8.3', 'wp': 'latest'}, 'features': {'networking': True}, 'steps': steps}
    (root / 'demo' / site / 'blueprint.json').write_text(json.dumps(b, ensure_ascii=False, indent=2) + '\n')
print(*(f'{f.name} {f.stat().st_size // 1024} KB' for f in sorted(dist.iterdir())), sep='\n')
