# Changelog

## 11.0.0 – 2026-11-29

Joomla 6 only, PHP 8.3+.

- Rewritten as a native Joomla 6 module: `services/provider.php`, namespace `Hoochicken\Module\Qlcontent`,
  `src/Dispatcher/Dispatcher.php`, `src/Helper/{ContentHelper,QueryFilter,ItemBuilder,Pagination,Errors}.php`,
  form fields in `src/Field`. Legacy `mod_qlcontent.php`, `helper.php`, `php/`, `index.html` removed.
- New `src/Parameter/ParameterBag.php`: typed getter per param (`getTodo()`, `getArtPosition1()`, `getCount()`, …),
  defaults of the manifest, invalid values fall back to the default. No other code reads the params.
- Database: all queries with the query builder and bound values (before: SQL built from strings).
- Fixed: "Prepare content" dispatched the wrong event (`onCheckAnswer`), so content plugins never ran.
- Fixed: the author (`user_name`) was a random user – the users table was joined without condition.
- Fixed: todo "article given by post/get" (`?qlcontent=<id>`) showed unpublished and access restricted articles.
  Single articles are now shown only when published (or the visitor may edit) and accessible.
- Fixed: categories: an empty result was retried without state/access filter (showed unpublished categories).
- Fixed: tag filter used `#__contentitem_tag_map` without the content type.
- Fixed: publishing period compared with local time instead of UTC.
- Fixed: pagination crashed (Joomla 3 model class), never showed the parts "above" and showed the parts "below"
  twice; it used Joomla's `limitstart`, which is the page break of the article the module sits in (404 on page 2).
  Now own params per module (`qlc<id>_limitstart`, `qlc<id>_limit`).
- Fixed: print icon, edit link and link targets "modal" used Joomla 3 code that no longer exists (fatal errors).
  Print is a `window.print()` button now, the edit link Joomla's own, "modal" opens a new window; the e-mail icon
  no longer exists since Joomla 4.
- Fixed: custom fields (`jcfields`) and tags were never loaded – the positions showed nothing.
- Fixed: option "show position" used the option "show caption".
- Fixed: featured "preferred" with count 0 showed nothing; category description cut always got "...";
  cutting by characters could break UTF-8 characters.
- Fixed: image URLs contained Joomla's media suffix `#joomlaImage://…`; titles, labels, links and attributes are escaped.
- Fixed: update server element `mod_qlcontent`, target platform Joomla 6.
- Form: switches instead of `btn-group` radios, duplicate param `pagination` removed; all param names kept.
- Language files without tag prefix, UTF-8 instead of HTML entities, missing strings added.
- Tests (phpunit) and php-cs-fixer.

## 10.1.1 – 2026-03-13

Last version for Joomla 4/5.
