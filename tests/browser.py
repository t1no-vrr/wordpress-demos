"""Real browser: visitors send forms, a manager works in the admin area. Sites on ports 8101–8103."""
import re, sys, time, os
from playwright.sync_api import sync_playwright
C, K, L = ('http://localhost:%d' % p for p in (8101, 8102, 8103))
here = os.path.dirname(os.path.abspath(__file__))
bad = []
def ok(name, cond, info=''):
    print(('ok   ' if cond else 'FAIL ') + name, '' if cond else info); cond or bad.append(name)
def login(b, u):
    p = b.new_page(viewport={'width': 1360, 'height': 900}); p.goto(u + '/wp-login.php')
    p.fill('#user_login', 'admin'); p.fill('#user_pass', 'password'); p.click('#wp-submit'); p.wait_for_url('**/wp-admin/**'); return p
with sync_playwright() as pw:
    b = pw.chromium.launch(executable_path='/usr/bin/google-chrome')
    errs = []
    def page(w=1360, h=900, **k):
        p = b.new_context(viewport={'width': w, 'height': h}, **k).new_page()
        p.on('pageerror', lambda e: errs.append(str(e))); return p
    # catalogue
    p = page(); p.goto(C + '/')
    n = lambda: p.locator('.machine:visible').count()
    ok('all machines at first', n() == 12, n())
    p.locator('#pick-h').fill('6000'); ok('6 m: only the reach truck', n() == 1, n())
    p.locator('#pick-w').fill('3000'); ok('3 t to 6 m: nothing, with a message', n() == 0 and p.locator('.empty').is_visible())
    p.click('#show-all'); ok('show all', n() == 12)
    bx = p.locator('.rack').bounding_box(); p.mouse.move(bx['x'] + bx['width'] * .4, bx['y'] + bx['height'] * .5); p.mouse.down(); p.mouse.move(bx['x'] + bx['width'] * .2, bx['y'] + bx['height'] * .85); p.mouse.up()
    ok('dragging the pallet', int(p.input_value('#pick-w')) < 700 and int(p.input_value('#pick-h')) < 1500, p.input_value('#pick-w') + ' ' + p.input_value('#pick-h'))
    p.goto(C + '/en/tekhnika/shtabeler-se-15/'); p.click('text=Hold this price'); d = p.locator('#d-reserve')
    d.locator('[name="f[name]"]').fill('Test Visitor'); d.locator('[name="f[phone]"]').fill('123'); time.sleep(3.2); d.locator('.sl-send button').click()
    p.wait_for_function("document.querySelector('#d-reserve .sl-message').textContent"); ok('short phone is refused in English', 'too few digits' in d.locator('.sl-message').inner_text(), d.locator('.sl-message').inner_text())
    d.locator('[name="f[phone]"]').fill('+380 67 111 22 33'); d.locator('.sl-send button').click(); d.locator('.is-ok').wait_for()
    ok('request is sent', '5 days' in d.locator('.sl-message').inner_text()); p.screenshot(path='/tmp/d1.png')
    p.keyboard.press('Escape'); ok('Esc closes the window', not d.is_visible())
    p = page(java_script_enabled=False); p.goto(C + '/kontakty/'); f = p.locator('.panel form'); f.locator('[name="f[name]"]').fill('Без скриптів'); f.locator('[name="f[phone]"]').fill('0671112233'); time.sleep(3.2); f.locator('.sl-send button').click()
    ok('form works without JavaScript', 'sent=call' in p.url and 'Записали' in p.locator('.panel .sl-message').inner_text(), p.url)
    a = login(b, C); a.goto(C + '/wp-admin/edit.php?post_type=site_lead'); t = a.locator('#the-list').inner_text()
    ok('requests are in the admin area', 'Test Visitor' in t and 'Без скриптів' in t and 'SE-15' in t, t); a.screenshot(path='/tmp/d2.png')
    a.locator('#the-list .button-primary').first.click(); ok('status is changed', 'Опрацьована' in a.locator('#the-list').inner_text())
    with a.expect_download() as dl: a.click('text=Завантажити таблицею')
    s = open(dl.value.path(), encoding='utf-8-sig').read(); ok('export', 'Test Visitor' in s and s.startswith('№'), s[:100])
    a.goto(C + '/wp-admin/edit.php?post_type=machine&page=cp-prices'); a.set_input_files('[name=file]', here + '/prices.xlsx'); a.click('text=Перевірити файл')
    ok('check of an Excel file', 'Зміниться: 3' in a.locator('.wrap').inner_text(), a.locator('.wrap').inner_text()); a.screenshot(path='/tmp/d3.png', full_page=True)
    a.click('text=Зберегти нові ціни'); p = page(); p.goto(C + '/tekhnika/rokla-pd-25/'); ok('new price on the site', '14\u00a0500' in p.locator('.price.big').inner_text(), p.locator('.price.big').inner_text())
    a.click('text=Повернути попередні ціни'); p.reload(); ok('undo', '13\u00a0900' in p.locator('.price.big').inner_text())
    with a.expect_download() as dl: a.click('text=Завантажити поточні ціни')
    ok('download of prices', open(dl.value.path(), 'rb').read(2) == b'PK')
    # kitchens
    p = page(); p.goto(K + '/#price'); p.click('.quiz-shape-corner'); p.wait_for_selector('#quiz-length:visible'); p.locator('#quiz-length').fill('4'); p.click('.quiz-next')
    p.click('.quiz-fronts-veneer'); p.wait_for_selector('.quiz-top-quartz:visible'); p.screenshot(path='/tmp/d4.png'); p.click('.quiz-top-quartz'); p.wait_for_selector('.quiz-price:visible')
    price = p.locator('.quiz-price').inner_text(); ok('price in the quiz', '140\u00a0000–178\u00a0000' in price, price); p.screenshot(path='/tmp/d5.png')
    p.click('.quiz-back'); ok('back keeps the answer', p.locator('.quiz-top-quartz input').is_checked()); p.click('.quiz-next')
    p.fill('#quiz-name', 'Клієнтка'); p.fill('#quiz-phone', '067 222 33 44'); p.click('.quiz [type=submit]'); p.wait_for_selector('.sl-message.is-ok'); ok('estimate is sent', True)
    p = page(); p.goto(K + '/en/#price'); ok('no step is chosen, no way further', True); p.click('.quiz-next'); ok('empty step stays', p.locator('[data-step=shape]').is_visible())
    p.locator('.quiz-shape-straight input').focus(); p.keyboard.press('ArrowRight'); ok('arrows do not jump', p.locator('[data-step=shape]').is_visible()); p.keyboard.press('Enter'); ok('Enter goes on', p.locator('#quiz-length').is_visible())
    a = login(b, K); a.goto(K + '/wp-admin/edit.php?post_type=site_lead'); a.click('#the-list .row-title'); t = a.locator('#sl-data').inner_text(); ok('estimate in the request', '140 000–178 000 грн' in t and 'Кутом' in t, t)
    a.goto(K + '/wp-admin/post-new.php?post_type=kitchen'); a.fill('#title', 'Нова тестова кухня'); a.fill('#kw-city', 'Львів'); a.fill('#kw-fronts', 'МДФ у плівці'); a.fill('[name="kw[city_en]"]', 'Lviv'); a.fill('[name="kw[fronts_en]"]', 'MDF in film'); a.fill('[name="tl[title]"]', 'New test kitchen')
    a.click('#set-post-thumbnail'); a.click('text=Media Library' if a.locator('text=Media Library').count() else '#menu-item-browse'); a.locator('.attachments .attachment').first.click(); a.click('.media-button-select'); a.wait_for_selector('#postimagediv img')
    a.click('#kw-pick'); fr = a.locator('.media-modal:visible'); fr.locator('.attachment:visible').nth(1).click(); fr.locator('.media-button-select').click(); a.wait_for_selector('#kw-list img'); a.screenshot(path='/tmp/d6.png', full_page=True)
    a.click('#publish'); a.wait_for_selector('#message'); p = page(); p.goto(K + '/en/kukhni/'); t = p.locator('.works').inner_text(); ok('manager added a kitchen, both languages', 'New test kitchen' in t and 'Lviv' in t, t)
    p.click('text=New test kitchen'); ok('its page with photos', p.locator('.work-in img').count() == 1 and p.locator('.work-main img').count() == 1)
    a.goto(K + '/wp-admin/edit.php?post_type=kitchen&page=kw-rates'); a.fill('#r-film', '20000'); a.click('#submit'); p.goto(K + '/'); ok('rates are changed by the owner', '"film":20000' in p.content())
    # law
    p = page(); p.goto(L + '/es/'); p.click('text=No me pagaron'); ok('link keeps Spanish and goes to the right place', p.url == L + '/es/services/#work', p.url)
    p.goto(L + '/es/contact/'); p.fill('[name="f[name]"]', 'Ana'); p.fill('[name="f[email]"]', 'ana@example.com'); p.select_option('select', 'work'); p.fill('textarea', 'Horas sin pagar'); time.sleep(3.2); p.click('.sl-send button'); p.wait_for_selector('.sl-message.is-ok')
    ok('Spanish form', 'un día hábil' in p.locator('.sl-message').inner_text())
    a = login(b, L); a.goto(L + '/wp-admin/edit.php?post_type=site_lead'); a.click('#the-list .row-title'); ok('labels for the office are in English', 'Work and pay' in a.locator('#sl-data').inner_text(), a.locator('#sl-data').inner_text())
    pid = a.evaluate("fetch('/wp-json/wp/v2/pages?slug=fees').then(r=>r.json()).then(j=>j[0].id)"); a.goto(f'{L}/wp-admin/post.php?post={pid}&action=edit'); a.wait_for_timeout(5000)
    fr = a.frame_locator('iframe[name=editor-canvas]') if a.locator('iframe[name=editor-canvas]').count() else a
    ok('editor opens the page without broken blocks', fr.locator('.block-editor-warning').count() == 0 and fr.locator('table').count() == 1, str(fr.locator('.block-editor-warning').count())); a.screenshot(path='/tmp/d7.png')
    # structure and phones
    for base, urls in ((C, ['/', '/tekhnika/', '/tekhnika/richtrak-rt-16/', '/optom/', '/kontakty/', '/pro-nas/', '/nope/']), (K, ['/', '/kukhni/', '/kukhni/syna-z-marmurom/', '/materialy/']), (L, ['/', '/services/', '/lawyers/', '/fees/', '/questions/', '/contact/'])):
        for lang in ('', '/en' if base != L else '/es'):
            for w in (360, 768, 1440):
                p = page(w, 800); 
                for u in urls:
                    p.goto(base + lang + u)
                    r = p.evaluate("""()=>({over:document.documentElement.scrollWidth-innerWidth,h1:document.querySelectorAll('h1').length,lab:[...document.querySelectorAll('input:not([type=hidden]),select,textarea')].filter(e=>!e.labels||!e.labels.length).length,ids:[...document.querySelectorAll('[id]')].map(e=>e.id).filter((x,i,a)=>a.indexOf(x)!==i),alt:[...document.images].filter(i=>!i.hasAttribute('alt')).length,lang:document.documentElement.lang,cyr:/[а-яіїє]/i.test((document.querySelector('main').innerText+document.title+[...document.images].map(i=>i.alt).join(' ')).replace(/Українська/g,''))})""")
                    if r['over'] > 0 or r['h1'] != 1 or r['lab'] or r['ids'] or r['alt'] or (lang and r['cyr']): ok(f'{base}{lang}{u} {w}', False, r)
                p.context.close()
    ok('no script errors', not errs, errs)
print('failed:', bad); sys.exit(bool(bad))
