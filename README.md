# WordPress demos

Three small WordPress sites made as samples of work: own themes, own plugins, no paid add-ons and no page builders.
The companies, people, goods and prices are invented. Nobody ordered these sites; they were built with the help of AI and tested as described below.

| Site | Quick copy, opens at once | Real WordPress with the admin area |
|---|---|---|
| **Pidiom**, catalogue of warehouse equipment (UK / EN) | [Open](https://t1no-vrr.github.io/wordpress-demos/catalog/) | [Run](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/t1no-vrr/wordpress-demos/main/demo/catalog/blueprint.json) |
| **Stilnytsia**, kitchen workshop (UK / EN) | [Open](https://t1no-vrr.github.io/wordpress-demos/kitchen/) | [Run](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/t1no-vrr/wordpress-demos/main/demo/kitchen/blueprint.json) |
| **Calloway Duarte**, law office (EN / ES) | [Open](https://t1no-vrr.github.io/wordpress-demos/law/) | [Run](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/t1no-vrr/wordpress-demos/main/demo/law/blueprint.json) |

The real WordPress starts inside your own browser in about half a minute, and nobody else sees your changes, so try anything: send a form, open **/wp-admin/**, change prices. It cannot send email, so requests there are marked “email not sent”.

![Catalogue](docs/img/catalog.webp)
![Kitchens](docs/img/kitchen.webp)
![Law office](docs/img/law.webp)

## What to look at

**Catalogue.** Move the pallet on the rack to see which machines can lift it there. In the admin area open *Техніка → Оновити ціни*: upload an Excel or CSV file, see what will change, save, undo.

**Kitchens.** The estimate asks four questions and shows a price range; the rates are set by the owner. A manager adds a finished kitchen by filling in one form in two languages.

**Law office.** Six pages; every text is changed in the usual WordPress editor.

## Plugins

| Plugin | What it does |
|---|---|
| `two-lang` | Second language at its own addresses (`/en/…`), own title, text and description, hreflang, sitemap |
| `site-leads` | Forms that save requests, send email and pass them to a CRM by webhook; spam protection without a captcha; export to a table |
| `catalog-prices` | Machines with specifications, price update from `.xlsx` or `.csv` with a check and an undo |
| `kitchen-works` | Gallery of finished kitchens and the step-by-step estimate |

The webhook sends JSON to any address. It has not been tried with a particular CRM.

## Tests

```sh
tests/local.sh catalog 8101 <folder with WordPress and the SQLite plugin>   # also: kitchen 8102, law 8103
php tests/unit.php /tmp/wp-catalog catalog
python3 tests/browser.py        # a visitor and a manager in Chrome, both languages, three screen widths
tools/build.py && tools/export.py   # packages for Playground and the quick copy
```

## Licences

Code: GPL-2.0-or-later. Pictures of machines and kitchens are own 3D renders, made in Blender by the scripts in `art/`. Fonts: SIL Open Font License, see `themes/*/fonts`.
