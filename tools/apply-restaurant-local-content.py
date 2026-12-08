"""Apply the local restaurant copy to existing French pages and editable sources.

Run after a full rebuild if necessary. Localized packs also receive the same
additions through restaurant-local-delivery.php, without replacing their content.
"""
import html
import json
import re
from pathlib import Path
from bs4 import BeautifulSoup

ROOT = Path(__file__).resolve().parents[1]
TEXTS = json.loads((ROOT / 'tools/restaurant-local-content.json').read_text())
TARGETS = {
    'le-village-restaurant-haut-de-cagnes-sur-mer': [('e57473e8f92172bb', 0, 'location'), ('035bd49831bb185e', 1, 'meals')],
    'index': [('9824fe5060e95b62', 2, 'link')],
    'hotel-cagnes-sur-mer-le-grimaldi': [('9616e47089cfcb47', 2, 'link')],
    'la-carte': [('c9407ad327aa5877', 2, 'link')],
}

def apply(document, slug, anchors):
    for key, index, name in TARGETS[slug]:
        marker = 'data-lv-restaurant-local-' + name
        if marker in document:
            continue
        text = html.escape(TEXTS['fr'][index])
        if name == 'link':
            text = '<a href="/le-village-restaurant-haut-de-cagnes-sur-mer" style="color:inherit;text-decoration:underline;text-underline-offset:4px">' + text + '</a>'
        addition = '<p ' + marker + ' class="font-sans text-base text-village-dark/80 leading-relaxed" style="margin-top:1.25rem">' + text + '</p>'
        for match in re.finditer(r'<p\b[^>]*>.*?</p>', document, re.S):
            value = BeautifulSoup(match[0], 'html.parser').get_text(' ', strip=True)
            if key in match[0] or value == anchors[key]:
                document = document[:match.end()] + addition + document[match.end():]
                break
    return document

for slug, targets in TARGETS.items():
    path = ROOT / (slug + '.html')
    document = path.read_text()
    soup = BeautifulSoup(document, 'html.parser')
    anchors = {}
    for key, _, _ in targets:
        paragraph = soup.find('p', attrs={'data-i18n': lambda value: value and key in value})
        if paragraph is None:
            raise ValueError(f'Missing anchor {key} in {slug}')
        anchors[key] = paragraph.get_text(' ', strip=True)
    path.write_text(apply(document, slug, anchors))
    source = ROOT / 'tools/source-pages' / (slug + '.json')
    data = json.loads(source.read_text())
    for block in data['blocks']:
        if 'content' in block:
            block['content'] = apply(block['content'], slug, anchors)
    for _, _, name in targets:
        count = sum(block.get('content', '').count('data-lv-restaurant-local-' + name) for block in data['blocks'])
        if count != 1:
            raise ValueError(f'Expected one {name} addition in source {slug}, found {count}')
    source.write_text(json.dumps(data, ensure_ascii=False, indent=2) + '\n')

print('Updated four French pages, editable sources and 12 translations.')
