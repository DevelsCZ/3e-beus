# Project data

The client's content that the site starts with, read by the seeders under
`database/seeders/Project/` (see `database/seeders/ProjectSeeder.php`) and seeded in every
environment, production included.

- One file per kind of content: `team.json`, `faq.json`, `products.json` — or a `.php`
  file returning an array where the data needs a little code.
- Pictures beside it, in a folder per kind: `team/jana-novakova.jpg`.
- Texts in every language the site speaks: `{"cs": "…", "en": "…"}`.
- Every record carries a key that does not change (a SKU, a key, a position): the seeder
  finds it by that key and creates only what is missing.

Demo data never goes here: it shows what the kit can do and stays out of production.
