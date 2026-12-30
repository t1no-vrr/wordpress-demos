#!/usr/bin/env python3
"""Saves the local sites as plain pages into docs/ for GitHub Pages: they open at once, forms only explain where to try them.
Usage: tools/export.py   (sites made by tests/local.sh on ports 8101, 8102, 8103)"""
import pathlib, re, shutil, urllib.request, urllib.parse, html
root = pathlib.Path(__file__).resolve().parent.parent
docs = root / 'docs'
BASE = 'https://t1no-vrr.github.io/wordpress-demos'
LIVE = 'https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/t1no-vrr/wordpress-demos/main/demo/%s/blueprint.json'
NOTE = {'uk': ('Це швидка копія сайту, тому форма нічого не надсилає. ', 'Відкрити справжній WordPress із заявками та адмінкою'),
        'en': ('This is a quick copy of the site, so the form sends nothing. ', 'Open the real WordPress with requests and the admin area'),
        'es': ('Esta es una copia rápida del sitio, así que el formulario no envía nada. ', 'Abrir el WordPress real con las solicitudes y el panel')}

def get(url):
    with urllib.request.build_opener(urllib.request.ProxyHandler({})).open(url) as r:
        return r.read(), r.headers.get_content_type()

for site, port in (('catalog', 8101), ('kitchen', 8102), ('law', 8103)):
    origin, out = f'http://localhost:{port}', docs / site
    shutil.rmtree(out, ignore_errors=True)
    queue, seen = ['/', '/en/' if site != 'law' else '/es/'], set()
    while queue:
        path = queue.pop()
        if path in seen:
            continue
        seen.add(path)
        body, kind = get(origin + urllib.parse.quote(path, safe='/%?=&.'))
        clean = path.split('?')[0]
        target = out / clean.lstrip('/')
        if kind == 'text/html':
            target = target / 'index.html'
            text = body.decode()
            # feeds, editing addresses and other service links are of no use in a copy
            text = re.sub(r'<link rel=["\'](?:alternate["\'] (?:type|title)|https://api\.w\.org|EditURI|shortlink)[^>]*>\n?', '', text)
            text = re.sub(r'<link rel="alternate" type=[^>]*>\n?|<meta name="generator"[^>]*>\n?', '', text)
            text = re.sub(r'<script type="speculationrules">.*?</script>', '', text, flags=re.S)
            for u in re.findall(re.escape(origin) + r'(/[^\s"\'<>)#\\]*)', text):
                u = html.unescape(u)
                if not re.match(r'/(wp-admin|wp-json|wp-login|xmlrpc|feed|\?)', u):
                    queue.append(u)
            lang = re.search(r'<html lang="(\w+)"', text)[1]
            a, b = NOTE[lang]
            text = text.replace('</body>', f"""<script>
document.addEventListener('submit', (e) => {{
	const form = e.target.closest('.sl-form');
	if (!form) return;
	e.preventDefault(); e.stopImmediatePropagation();
	const m = form.querySelector('.sl-message'), a = document.createElement('a');
	a.href = '{LIVE % site}'; a.textContent = '{b}';
	m.replaceChildren('{a}', a);
}}, true);
</script>
</body>""")
            text = text.replace(origin.replace('/', '\\/'), f'{BASE}/{site}'.replace('/', '\\/'))
            text = re.sub(r'(rel="(?:canonical|alternate)"[^>]*href=")' + re.escape(origin), rf'\1{BASE}/{site}', text)
            text = text.replace(origin, f'/wordpress-demos/{site}')
            body = text.encode()
        elif kind == 'text/css':
            for u in re.findall(r'url\(["\']?([^"\')]+)', body.decode()):
                if not u.startswith(('data:', 'http', '#')):
                    queue.append(urllib.parse.urljoin(clean, u))
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_bytes(body)
    print(site, len(seen), 'files')
(docs / '.nojekyll').touch()
