"""Render the read-only information_schema inventory; no database writes."""
import json
from pathlib import Path

root = Path(__file__).resolve().parents[1]
data = json.loads((root / 'docs/DB_SCHEMA_ACTUAL.json').read_text(encoding='utf-8-sig'))
lines = ['# Faktinė DB schema – 2026-10-19', '',
         f"Šaltinis: gyvos `{data['database']}` DB `information_schema`; serveris `{data['server']}`. Ne ankstesnis SQL planas. {len(data['tables'])} lentelė. Duomenų reikšmės ir slaptažodžiai neeksportuojami.", '',
         'Visos lentelės InnoDB. Toliau išvardyti visi laukai, PK, indeksai ir visi faktiškai deklaruoti FK. `NULL` reiškia neprivalomą reikšmę. FK trynimo taisyklės yra DB taisyklės, o ne numanomas programos elgesys.', '']
relations = []
er = ['erDiagram']
for name, table in data['tables'].items():
    pk = [c['COLUMN_NAME'] for c in table['columns'] if c['COLUMN_KEY'] == 'PRI']
    fks = {fk['COLUMN_NAME']: fk for fk in table['foreign_keys']}
    lines += [f'## `{name}`', '', f"PK: `{', '.join(pk)}`. Audito metu įrašų: {table['rows']}.", '', '| Laukas | Tipas | NULL | Raktas / papildomai | Numatytoji reikšmė |', '|---|---|---|---|---|']
    er.append(f'    {name} {{')
    for col in table['columns']:
        cname = col['COLUMN_NAME']
        flags = [x for x in [col['COLUMN_KEY'], col['EXTRA'], 'FK' if cname in fks else ''] if x]
        default = str(col['COLUMN_DEFAULT']).replace('|', '\\|') if col['COLUMN_DEFAULT'] is not None else '—'
        lines.append(f"| `{cname}` | `{col['COLUMN_TYPE']}` | {col['IS_NULLABLE']} | {'; '.join(flags)} | `{default}` |")
        typ = col['COLUMN_TYPE'].split('(')[0].replace(' ', '_')
        keys = [k for k in ['PK' if cname in pk else '', 'FK' if cname in fks else ''] if k]
        er.append(f"        {typ} {cname}" + (' ' + ','.join(keys) if keys else ''))
    er.append('    }')
    indexes = {}
    for idx in table['indexes']:
        indexes.setdefault(idx['INDEX_NAME'], {'unique': not int(idx['NON_UNIQUE']), 'columns': []})['columns'].append(idx['COLUMN_NAME'])
    lines += ['', 'Indeksai: ' + '; '.join(f"`{n}({', '.join(v['columns'])})`" + (' UNIQUE' if v['unique'] else '') for n, v in indexes.items()) + '.', '']
    if not fks:
        lines += ['Deklaruotų FK nėra.', '']
    for fk in table['foreign_keys']:
        col = next(c for c in table['columns'] if c['COLUMN_NAME'] == fk['COLUMN_NAME'])
        relation = f"`{fk['REFERENCED_TABLE_NAME']}.{fk['REFERENCED_COLUMN_NAME']}` 1 → N `{name}.{fk['COLUMN_NAME']}`; vaiko nuoroda {'0..1' if col['IS_NULLABLE']=='YES' else '1'}; DELETE {fk['DELETE_RULE']}; UPDATE {fk['UPDATE_RULE']}"
        lines += ['- ' + relation]
        relations.append(relation)
        parent = '|o' if col['IS_NULLABLE'] == 'YES' else '||'
        er.append(f"    {fk['REFERENCED_TABLE_NAME']} {parent}--o{{ {name} : {fk['COLUMN_NAME']}")
    lines.append('')
lines += ['## Visų deklaruotų ryšių sąrašas', '', f'Iš viso {len(relations)} FK (kiekvienas 1:N):', ''] + ['- ' + r for r in relations]
lines += ['', '## N:M ryšiai', '',
          '- `products` ↔ `modifier_groups` per `product_modifier_groups(product_id, group_id)`.',
          '- `products` ↔ `allergens` per `product_allergens(product_id, allergen_id)`.',
          '- `product_variants` ↔ `allergens` per `variant_allergens(variant_id, allergen_id)`.',
          '- `modifier_options` ↔ `allergens` per `modifier_option_allergens(option_id, allergen_id)`.', '',
          'Visų keturių ryšių lentelių sudėtinis PK neleidžia pakartoti tos pačios poros.', '',
          '## Svarbūs ryšiai, kurių DB NĖRA', '',
          '- `admins` yra palikta ankstesnė lentelė; dabartinis prisijungimas naudoja `staff_users`. Tarp jų nėra FK. Migracija 002 tik nukopijavo paskyras.',
          '- Klientų / registruotų pirkėjų lentelės nėra. Vardas ir telefonas saugomi `orders`.',
          '- `order_items` neturi `variant_id`: laikomas istorinis `variant_name`. `order_item_options` neturi `option_id`: laikomi grupės / pasirinkimo pavadinimai ir kainos.',
          '- `orders` neturi FK į `pickup_slots`; rezervavimas siejamas laiku programos logikoje. Negalima piešti deklaruoto DB ryšio.',
          '- Nėra atskiros payments, push_subscriptions, customers ar audit_log lentelės. `payment_status` yra `orders` laukas.',
          '- `settings`, `opening_hours`, `opening_exceptions`, `schema_migrations`, `pickup_slots`, `admins` neturi deklaruotų FK.', '',
          '## ER diagrama', '', '```mermaid', *er, '```', '']
(root / 'docs/DB_SCHEMA_ACTUAL.md').write_text('\n'.join(lines), encoding='utf-8')
(root / 'docs/ER_ACTUAL.mmd').write_text('\n'.join(er) + '\n', encoding='utf-8')
print(f"Documented {len(data['tables'])} tables, {len(relations)} foreign keys, 4 N:M relations.")
