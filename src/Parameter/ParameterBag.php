<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontent\Site\Parameter;

use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Typed access to the module params (all fieldsets except "advanced").
 * The only place that reads the Registry: one getter per param (`art_position1` → `getArtPosition1()`),
 * the default is the manifest default, every value is checked – invalid values fall back to the default.
 * New param in the manifest → new getter here (PackageTest checks it).
 */
final class ParameterBag
{
    // what the module shows (param "todo")
    public const TODO_ARTICLE_CURRENT = 11;
    public const TODO_ARTICLE_REQUEST = 12;
    public const TODO_ARTICLE_CURRENT_ELSE_CATEGORY = 13;
    public const TODO_ARTICLE_FIX = 15;
    public const TODO_ARTICLE_CURRENT_ELSE_FIX = 17;
    public const TODO_ARTICLES_FIX_CATEGORY = 19;
    public const TODO_ARTICLES_CURRENT_CATEGORY = 21;
    public const TODO_ARTICLES_CURRENT_ELSE_FIX_CATEGORY = 23;
    public const TODO_CATEGORY_CURRENT = 41;
    public const TODO_CATEGORY_FIX = 43;
    public const TODO_CATEGORY_FIX_IF_NO_CURRENT = 45;
    public const TODO_CATEGORIES_CHILDREN_OF_FIX = 47;
    public const TODO_CATEGORIES_CHILDREN_OF_CURRENT = 49;
    public const TODO_CATEGORIES_CHILDREN_OF_CURRENT_ELSE_FIX = 50;
    public const TODO_CATEGORIES_CHILDREN_ELSE_ARTICLES = 51;
    public const TODOS = [11, 12, 13, 15, 17, 19, 21, 23, 41, 43, 45, 47, 49, 50, 51];
    /** todo values below this show articles, from here on categories */
    public const TODO_FIRST_CATEGORY = 40;

    public const FEATURED_NONE = 0;
    public const FEATURED_ONLY = 1;
    public const FEATURED_BOTH = 2;
    public const FEATURED_PREFERRED = 3;

    public const STATES = [1, 0, 2, -2];

    public const ARTICLE_FIELDS = [
        'title', 'category', 'introtext', 'fulltext', 'readmore', 'created', 'publish_up', 'modified', 'user_name',
        'image_intro', 'image_fulltext', 'jcfields', 'urla', 'urlb', 'urlc', 'edit', 'show_print_icon', 'show_email_icon',
        'hits', 'tags',
    ];
    public const ARTICLE_POSITIONS = 17;
    public const CATEGORY_FIELDS = ['title', 'category', 'description', 'note', 'created_time', 'modified_time', 'user_name', 'image'];
    public const CATEGORY_POSITIONS = 8;

    public const ARTICLE_ORDERINGS = ['con.id', 'con.title', 'con.publish_up', 'con.created', 'con.modified', 'con.ordering', 'con.featured'];
    public const CATEGORY_ORDERINGS = ['cat.title', 'cat.published', 'cat.created_time', 'cat.modified_time'];
    public const DIRECTIONS = ['asc', 'desc'];
    public const CUT_UNITS = ['words', 'chars'];
    public const TITLE_TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'strong', 'em'];
    public const DATE_FORMATS = ['Ymd', 'Y-m-d', 'y-m-d', 'd.m.Y', 'd.m.y', 'm/d/Y', 'm/d/y', 'm/d', 'j.n.Y', 'd. F Y', 'j. F Y', 'l, j. F Y', 'l, d.m.Y'];

    public const BACK_BUTTON_NONE = 0;
    public const BACK_BUTTON_ABOVE = 1;
    public const BACK_BUTTON_BELOW = 2;
    public const BACK_BUTTON_BOTH = 3;

    /** pagination parts: 0 hidden, 1 above, 2 below, 3 above and below */
    public const PLACE_NONE = 0;
    public const PLACE_ABOVE = 1;
    public const PLACE_BELOW = 2;
    public const PLACE_BOTH = 3;

    public function __construct(private readonly Registry $params) {}

    // ---- fieldset basic

    /** @return int one of self::TODOS, 0 = nothing chosen */
    public function getTodo(int $default = 0): int
    {
        return $this->intOneOf('todo', self::TODOS, $default);
    }

    public function isCategoryMode(): bool
    {
        return $this->getTodo() > self::TODO_FIRST_CATEGORY;
    }

    public function getArticleid(int $default = 0): int
    {
        return max(0, $this->int('articleid', $default));
    }

    /** @return list<int|'all'> category ids, 'all' = every category */
    public function getCategoryid(): array
    {
        $ids = [];
        foreach ($this->list('categoryid') as $id) {
            if ('all' === $id) {
                $ids[] = 'all';
            } elseif (is_numeric($id) && 0 < (int) $id) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids, SORT_REGULAR));
    }

    /** @return list<int> tag ids */
    public function getTags(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', array_filter($this->list('tags'), 'is_numeric')), static fn(int $id): bool => 0 < $id)));
    }

    public function getDefaultUse(bool $default = false): bool
    {
        return $this->bool('default_use', $default);
    }

    /** language tag like "de-DE", "*" or '' (all) */
    public function getLanguageFilter(string $default = ''): string
    {
        $value = trim($this->string('languageFilter', $default));

        return 1 === preg_match('/^([a-z]{2,3}-[A-Z]{2}|\*)$/', $value) ? $value : $default;
    }

    public function getDisplayempty(bool $default = false): bool
    {
        return $this->bool('displayempty', $default);
    }

    public function getShowCaption(bool $default = false): bool
    {
        return $this->bool('showCaption', $default);
    }

    public function getDateformat(string $default = 'd.m.Y'): string
    {
        return $this->oneOf('dateformat', self::DATE_FORMATS, $default);
    }

    public function getTitletag(string $default = 'h3'): string
    {
        return $this->oneOf('titletag', self::TITLE_TAGS, $default);
    }

    // ---- fieldset qlarticle1: field shown at position 1..17 ('' = none)

    public function getArtPosition1(string $default = 'title'): string
    {
        return $this->field('art_position1', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition2(string $default = 'introtext'): string
    {
        return $this->field('art_position2', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition3(string $default = ''): string
    {
        return $this->field('art_position3', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition4(string $default = ''): string
    {
        return $this->field('art_position4', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition5(string $default = ''): string
    {
        return $this->field('art_position5', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition6(string $default = ''): string
    {
        return $this->field('art_position6', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition7(string $default = ''): string
    {
        return $this->field('art_position7', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition8(string $default = ''): string
    {
        return $this->field('art_position8', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition9(string $default = ''): string
    {
        return $this->field('art_position9', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition10(string $default = ''): string
    {
        return $this->field('art_position10', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition11(string $default = ''): string
    {
        return $this->field('art_position11', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition12(string $default = ''): string
    {
        return $this->field('art_position12', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition13(string $default = ''): string
    {
        return $this->field('art_position13', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition14(string $default = ''): string
    {
        return $this->field('art_position14', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition15(string $default = ''): string
    {
        return $this->field('art_position15', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition16(string $default = ''): string
    {
        return $this->field('art_position16', self::ARTICLE_FIELDS, $default);
    }

    public function getArtPosition17(string $default = ''): string
    {
        return $this->field('art_position17', self::ARTICLE_FIELDS, $default);
    }

    /** @return array<int, string> position => article field, only the used positions */
    public function getArticlePositions(): array
    {
        $positions = [];
        for ($i = 1; $i <= self::ARTICLE_POSITIONS; $i++) {
            $positions[$i] = $this->{'getArtPosition' . $i}();
        }

        return array_filter($positions);
    }

    // ---- fieldset qlarticle2

    public function getLinkTitles(bool $default = false): bool
    {
        return $this->bool('link_titles', $default);
    }

    public function getReadmoretext(string $default = 'Read more'): string
    {
        return trim($this->string('readmoretext', $default));
    }

    /** true: show "read more" also when the article has no fulltext */
    public function getReadmoredisplay(bool $default = false): bool
    {
        return $this->bool('readmoredisplay', $default);
    }

    public function getReadmoreClass(string $default = 'btn btn-secondary'): string
    {
        return $this->classes('readmoreClass', $default);
    }

    /** 0 no dots, 1/2 append "..." to the intro text when there is a fulltext */
    public function getDots(int $default = 0): int
    {
        return $this->intOneOf('dots', [0, 1, 2], $default);
    }

    public function getPrepareContent(bool $default = false): bool
    {
        return $this->bool('prepareContent', $default);
    }

    /** @return self::BACK_BUTTON_* */
    public function getShowBackButton(int $default = self::BACK_BUTTON_NONE): int
    {
        return $this->intOneOf('showBackButton', [0, 1, 2, 3], $default);
    }

    // ---- fieldset qlarticle3

    /** @return int one of self::STATES */
    public function getState(int $default = 1): int
    {
        return $this->intOneOf('state', self::STATES, $default);
    }

    /** @return self::FEATURED_* */
    public function getFeatured(int $default = self::FEATURED_BOTH): int
    {
        return $this->intOneOf('featured', [0, 1, 2, 3], $default);
    }

    /** number of articles, 0 = no limit */
    public function getCount(int $default = 1000): int
    {
        return max(0, $this->int('count', $default));
    }

    /** column, '' = no ordering */
    public function getOrdering(string $default = ''): string
    {
        return $this->oneOf('ordering', self::ARTICLE_ORDERINGS, $default);
    }

    public function getOrderingdirection(string $default = 'desc'): string
    {
        return $this->oneOf('orderingdirection', self::DIRECTIONS, $default);
    }

    public function getItemsClass(string $default = ''): string
    {
        return $this->classes('itemsClass', $default);
    }

    public function getItemClass(string $default = 'col-xs-12 col-md-6'): string
    {
        return $this->classes('itemClass', $default);
    }

    /** cut the intro text after n units, 0 = don't cut */
    public function getCutintrotext(int $default = 0): int
    {
        return max(0, $this->int('cutintrotext', $default));
    }

    public function getCutintrotextunit(string $default = 'chars'): string
    {
        return $this->oneOf('cutintrotextunit', self::CUT_UNITS, $default);
    }

    public function getStriptags(bool $default = false): bool
    {
        return $this->bool('striptags', $default);
    }

    // ---- fieldset qlarticle4: default value per position

    public function getDefaultArtPosition1(string $default = ''): string
    {
        return $this->string('default_art_position1', $default);
    }

    public function getDefaultArtPosition2(string $default = ''): string
    {
        return $this->string('default_art_position2', $default);
    }

    public function getDefaultArtPosition3(string $default = ''): string
    {
        return $this->string('default_art_position3', $default);
    }

    public function getDefaultArtPosition4(string $default = ''): string
    {
        return $this->string('default_art_position4', $default);
    }

    public function getDefaultArtPosition5(string $default = ''): string
    {
        return $this->string('default_art_position5', $default);
    }

    public function getDefaultArtPosition6(string $default = ''): string
    {
        return $this->string('default_art_position6', $default);
    }

    public function getDefaultArtPosition7(string $default = ''): string
    {
        return $this->string('default_art_position7', $default);
    }

    public function getDefaultArtPosition8(string $default = ''): string
    {
        return $this->string('default_art_position8', $default);
    }

    public function getDefaultArtPosition9(string $default = ''): string
    {
        return $this->string('default_art_position9', $default);
    }

    public function getDefaultArtPosition10(string $default = ''): string
    {
        return $this->string('default_art_position10', $default);
    }

    public function getDefaultArtPosition11(string $default = ''): string
    {
        return $this->string('default_art_position11', $default);
    }

    public function getDefaultArtPosition12(string $default = ''): string
    {
        return $this->string('default_art_position12', $default);
    }

    public function getDefaultArtPosition13(string $default = ''): string
    {
        return $this->string('default_art_position13', $default);
    }

    public function getDefaultArtPosition14(string $default = ''): string
    {
        return $this->string('default_art_position14', $default);
    }

    public function getDefaultArtPosition15(string $default = ''): string
    {
        return $this->string('default_art_position15', $default);
    }

    public function getDefaultArtPosition16(string $default = ''): string
    {
        return $this->string('default_art_position16', $default);
    }

    public function getDefaultArtPosition17(string $default = ''): string
    {
        return $this->string('default_art_position17', $default);
    }

    /** @return array<int, string> position => default value */
    public function getArticleDefaults(): array
    {
        $defaults = [];
        for ($i = 1; $i <= self::ARTICLE_POSITIONS; $i++) {
            $defaults[$i] = $this->{'getDefaultArtPosition' . $i}();
        }

        return $defaults;
    }

    // ---- fieldset qlcategory1: field shown at position 1..8 ('' = none)

    public function getCatPosition1(string $default = 'title'): string
    {
        return $this->field('cat_position1', self::CATEGORY_FIELDS, $default);
    }

    public function getCatPosition2(string $default = 'description'): string
    {
        return $this->field('cat_position2', self::CATEGORY_FIELDS, $default);
    }

    public function getCatPosition3(string $default = ''): string
    {
        return $this->field('cat_position3', self::CATEGORY_FIELDS, $default);
    }

    public function getCatPosition4(string $default = ''): string
    {
        return $this->field('cat_position4', self::CATEGORY_FIELDS, $default);
    }

    public function getCatPosition5(string $default = ''): string
    {
        return $this->field('cat_position5', self::CATEGORY_FIELDS, $default);
    }

    public function getCatPosition6(string $default = ''): string
    {
        return $this->field('cat_position6', self::CATEGORY_FIELDS, $default);
    }

    public function getCatPosition7(string $default = ''): string
    {
        return $this->field('cat_position7', self::CATEGORY_FIELDS, $default);
    }

    public function getCatPosition8(string $default = ''): string
    {
        return $this->field('cat_position8', self::CATEGORY_FIELDS, $default);
    }

    /** @return array<int, string> position => category field, only the used positions */
    public function getCategoryPositions(): array
    {
        $positions = [];
        for ($i = 1; $i <= self::CATEGORY_POSITIONS; $i++) {
            $positions[$i] = $this->{'getCatPosition' . $i}();
        }

        return array_filter($positions);
    }

    // ---- fieldset qlcategory2

    public function getLinkCategory(bool $default = false): bool
    {
        return $this->bool('link_category', $default);
    }

    // ---- fieldset qlcategory3

    /** @return int one of self::STATES */
    public function getStatecategory(int $default = 1): int
    {
        return $this->intOneOf('statecategory', self::STATES, $default);
    }

    /** number of categories, 0 = no limit */
    public function getCountcategory(int $default = 5): int
    {
        return max(0, $this->int('countcategory', $default));
    }

    public function getCattitletag(string $default = 'h3'): string
    {
        return $this->oneOf('cattitletag', self::TITLE_TAGS, $default);
    }

    /** column, '' = no ordering */
    public function getOrderingcategory(string $default = ''): string
    {
        return $this->oneOf('orderingcategory', self::CATEGORY_ORDERINGS, $default);
    }

    public function getOrderingcategorydirection(string $default = 'desc'): string
    {
        return $this->oneOf('orderingcategorydirection', self::DIRECTIONS, $default);
    }

    public function getCatcutintrotext(int $default = 0): int
    {
        return max(0, $this->int('catcutintrotext', $default));
    }

    public function getCatcutintrotextunit(string $default = 'chars'): string
    {
        return $this->oneOf('catcutintrotextunit', self::CUT_UNITS, $default);
    }

    public function getCatstriptags(bool $default = false): bool
    {
        return $this->bool('catstriptags', $default);
    }

    // ---- fieldset qlcategory4: default value per position

    public function getDefaultCatPosition1(string $default = ''): string
    {
        return $this->string('default_cat_position1', $default);
    }

    public function getDefaultCatPosition2(string $default = ''): string
    {
        return $this->string('default_cat_position2', $default);
    }

    public function getDefaultCatPosition3(string $default = ''): string
    {
        return $this->string('default_cat_position3', $default);
    }

    public function getDefaultCatPosition4(string $default = ''): string
    {
        return $this->string('default_cat_position4', $default);
    }

    public function getDefaultCatPosition5(string $default = ''): string
    {
        return $this->string('default_cat_position5', $default);
    }

    public function getDefaultCatPosition6(string $default = ''): string
    {
        return $this->string('default_cat_position6', $default);
    }

    public function getDefaultCatPosition7(string $default = ''): string
    {
        return $this->string('default_cat_position7', $default);
    }

    public function getDefaultCatPosition8(string $default = ''): string
    {
        return $this->string('default_cat_position8', $default);
    }

    /** @return array<int, string> position => default value */
    public function getCategoryDefaults(): array
    {
        $defaults = [];
        for ($i = 1; $i <= self::CATEGORY_POSITIONS; $i++) {
            $defaults[$i] = $this->{'getDefaultCatPosition' . $i}();
        }

        return $defaults;
    }

    // ---- fieldset message

    public function getBoolEmptyMessage(bool $default = false): bool
    {
        return $this->bool('boolEmptyMessage', $default);
    }

    /** HTML from the editor field, output as is */
    public function getStrEmptyMessage(string $default = ''): string
    {
        return $this->string('strEmptyMessage', $default);
    }

    public function getStrMessageClass(string $default = ''): string
    {
        return $this->classes('strMessageClass', $default);
    }

    // ---- fieldset pagination

    public function getPagination(bool $default = false): bool
    {
        return $this->bool('pagination', $default);
    }

    /** items per page, at least 1 */
    public function getPaginationLimit(int $default = 4): int
    {
        $limit = $this->int('pagination_limit', $default);

        return 0 < $limit ? $limit : $default;
    }

    /** @return self::PLACE_* */
    public function getPaginationBoxposition(int $default = self::PLACE_ABOVE): int
    {
        return $this->intOneOf('pagination_boxposition', [0, 1, 2, 3], $default);
    }

    /** @return self::PLACE_* */
    public function getPaginationResultposition(int $default = self::PLACE_ABOVE): int
    {
        return $this->intOneOf('pagination_resultposition', [0, 1, 2, 3], $default);
    }

    /** @return self::PLACE_* */
    public function getPaginationPagesposition(int $default = self::PLACE_BELOW): int
    {
        return $this->intOneOf('pagination_pagesposition', [0, 1, 2, 3], $default);
    }

    // ---- fieldset admin

    /** show "(position:field)" in front of every field */
    public function getShowposition(bool $default = false): bool
    {
        return $this->bool('showposition', $default);
    }

    public function getShowlabels(bool $default = false): bool
    {
        return $this->bool('showlabels', $default);
    }

    /** '' = no check, 'post' or 'get' = form token required in that request method */
    public function getCheckToken(string $default = ''): string
    {
        return $this->oneOf('checkToken', ['post', 'get'], $default);
    }

    // ---- conversion

    private function string(string $name, string $default): string
    {
        $value = $this->params->get($name, $default);

        return \is_scalar($value) ? (string) $value : $default;
    }

    private function int(string $name, int $default): int
    {
        $value = trim($this->string($name, (string) $default));

        return is_numeric($value) ? (int) $value : $default;
    }

    private function bool(string $name, bool $default): bool
    {
        $value = $this->string($name, $default ? '1' : '0');

        return is_numeric($value) ? 0 < (int) $value : $default;
    }

    /** @param list<string> $allowed */
    private function oneOf(string $name, array $allowed, string $default): string
    {
        $value = $this->string($name, $default);

        return \in_array($value, $allowed, true) ? $value : $default;
    }

    /** @param list<int> $allowed */
    private function intOneOf(string $name, array $allowed, int $default): int
    {
        $value = trim($this->string($name, (string) $default));

        return is_numeric($value) && \in_array((int) $value, $allowed, true) ? (int) $value : $default;
    }

    /**
     * A position: '0' / '' = "none" chosen, a field of the list, anything else → default.
     *
     * @param list<string> $fields
     */
    private function field(string $name, array $fields, string $default): string
    {
        $value = $this->string($name, $default);
        if ('' === $value || '0' === $value) {
            return '';
        }

        return \in_array($value, $fields, true) ? $value : $default;
    }

    /** @return list<mixed> */
    private function list(string $name): array
    {
        $value = $this->params->get($name, []);
        if (\is_object($value)) {
            $value = (array) $value;
        }

        return \is_array($value) ? array_values($value) : (\is_scalar($value) && '' !== (string) $value ? [(string) $value] : []);
    }

    /** space separated, only valid CSS class names */
    private function classes(string $name, string $default): string
    {
        $classes = preg_split('/\s+/', trim($this->string($name, $default))) ?: [];

        return implode(' ', array_filter($classes, static fn(string $c): bool => 1 === preg_match('/^-?[A-Za-z_][\w-]*$/', $c)));
    }
}
