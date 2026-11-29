# mod_qlcontent – notes for Claude

Site module: shows an article, parts of it, lists of articles, a category or lists of categories, chosen by the
option "todo". User documentation: `README.md`, history: `CHANGELOG.md`.

## Structure

- Joomla 6 module, namespace `Hoochicken\Module\Qlcontent` (+ `\Site`), `services/provider.php`.
- `src/Parameter/ParameterBag.php`: **the only code that reads the params.** Getter per param, snake_case
  becomes CamelCase (`art_position1` → `getArtPosition1()`), constants `TODO_*`, `FEATURED_*`, `PLACE_*`, …,
  aggregates `getArticlePositions()` / `getCategoryPositions()` (position => field, only used ones) and the
  defaults. A position `'0'` means "none". New param → new getter (PackageTest checks it).
- `src/Dispatcher/Dispatcher.php`: `dispatch()` – token check, `loadItems()` (one case per todo, same meaning as
  10.x), `ItemBuilder`, optional prepare content and pagination, then the layout `default`, `default_message`
  (no items) or `default_error` (exception; output is buffered and replaced by the error).
- `src/Helper/ContentHelper.php`: DB + links (`RouteHelper`), JSON columns flattened (`images` → `image_intro`, …),
  custom fields / tags only when chosen as position; `prepareContent()` dispatches `onContentPrepare`.
  `type` ('article'|'category') and `checkIfUserAuthorizedEdit()` are used by layouts.
- `src/Helper/QueryFilter.php`: state (editors see 0/1/2), publishing period (UTC), access, featured, language,
  ordering – values bound, columns from whitelists. `bind()` takes references: never bind a readonly property.
- `src/Helper/ItemBuilder.php`: pure PHP; `$arrItemsOrdered` (fields **in position order**, `id` last – the layout
  iterates the properties) and `$dataOfItems` (id => full item); defaults, strip/cut, link targets, featured first.
- `src/Helper/Pagination.php`: Joomla `Pagination` with prefix `qlc<module id>_` (plain `limitstart` is the
  article page break → 404).
- `src/Field/{Article,Qlcategory}Field.php`: lists of the fields (`ParameterBag::ARTICLE_FIELDS` / `CATEGORY_FIELDS`),
  manifest `<fields addfieldprefix="Hoochicken\Module\Qlcontent\Site\Field">`.
- `tmpl/default_item.php` picks `default_item_<type>.php` per field (date, image, url, icon, title, category,
  introtext, readmore, edit, jcfields, tags, else default). Variable names as in 10.x (`$arrItem`, `$strField`,
  `$dataOfItems`, `$helper`) for layout overrides, plus `$parameters`.
- On carolushaus: module 125 "Startseite - Aktuelles" (todo 19, category 14, positions created, image_intro,
  title, introtext) in article 19; the template styles `.qlcontent .item` / `.image_intro img`.

## Tests

From `ql-extensions/`: `scripts/test.sh mod_qlcontent`.
`Parameter/ParameterBagTest` (site values of module 125, defaults, invalid values), `Helper/ItemBuilderTest`,
`Package/PackageTest` (params of 10.x kept, getter per param, no duplicates, field prefix, versions, languages, lint).
The DB part is checked live: back up `params` of module 125 (HEX), change with `JSON_SET` (and `cache` 0),
curl article 19, restore – see `ql-extensions/CLAUDE.md`.

## Release

Default branch is `master`. Version in `mod_qlcontent.xml` and `_jupdate/mod_qlcontent.xml`, CHANGELOG, then
`scripts/release.sh mod_qlcontent <version>` in `ql-extensions/`.
