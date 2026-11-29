<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontent\Site\Helper;

use Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\TagsHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Loads articles and categories from the database (state, access, language, featured, tags, ordering,
 * limit as configured) and adds links, the JSON fields (images, urls, attribs / params) and, on demand,
 * custom fields and tags. Used by the layouts as `$helper` (`type`, `checkIfUserAuthorizedEdit()`).
 */
class ContentHelper
{
    /** 'article' or 'category' – what the loaded items are */
    public string $type = ItemBuilder::TYPE_ARTICLE;

    private ?QueryFilter $filter = null;
    private ?bool $canEdit = null;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly CMSApplicationInterface $app,
        private readonly ParameterBag $parameters,
    ) {}

    // ---- configuration of the next queries

    /** Filters for article lists from the params (state, featured, language, ordering, count, tags). */
    public function useArticleFilter(): void
    {
        $this->type = ItemBuilder::TYPE_ARTICLE;
        $featured = $this->parameters->getFeatured();
        $this->filter = new QueryFilter(
            stateColumn: 'con.state',
            state: $this->parameters->getState(),
            featured: \in_array($featured, [ParameterBag::FEATURED_NONE, ParameterBag::FEATURED_ONLY], true) ? $featured : null,
            language: $this->parameters->getLanguageFilter(),
            ordering: $this->parameters->getOrdering(),
            direction: $this->parameters->getOrderingdirection(),
            // "preferred" sorts featured articles first and cuts afterwards (ItemBuilder)
            limit: ParameterBag::FEATURED_PREFERRED === $featured ? 0 : $this->parameters->getCount(),
            tags: $this->parameters->getTags(),
        );
    }

    /** Filters for category lists from the params. */
    public function useCategoryFilter(): void
    {
        $this->type = ItemBuilder::TYPE_CATEGORY;
        $this->filter = new QueryFilter(
            stateColumn: 'cat.published',
            state: $this->parameters->getStatecategory(),
            featured: null,
            language: $this->parameters->getLanguageFilter(),
            ordering: $this->parameters->getOrderingcategory(),
            direction: $this->parameters->getOrderingcategorydirection(),
            limit: $this->parameters->getCountcategory(),
            tags: [],
        );
    }

    // ---- what the current page shows

    /** Id of the article shown on the current page, 0 if the page shows none. */
    public function getCurrentArticleId(): int
    {
        $input = $this->app->getInput();
        if ('com_content' !== $input->getCmd('option') || 'article' !== $input->getCmd('view')) {
            return 0;
        }

        return max(0, (int) $input->getInt('id', 0));
    }

    /** Category of the article shown on the current page, 0 if none. */
    public function getCurrentArticleCategoryId(): int
    {
        $id = $this->getCurrentArticleId();
        if (0 === $id) {
            return 0;
        }
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('catid'))
            ->from($this->db->quoteName('#__content'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return (int) $this->db->setQuery($query)->loadResult();
    }

    /** Category shown on the current page (category / categories view), 0 if none. */
    public function getCurrentCategoryId(): int
    {
        $input = $this->app->getInput();
        if (!\in_array($input->getCmd('option'), ['com_content', 'com_contact'], true) || !\in_array($input->getCmd('view'), ['category', 'categories'], true)) {
            return 0;
        }

        return max(0, (int) $input->getInt('id', 0));
    }

    // ---- loading

    /**
     * One article (with the configured state and access check).
     *
     * @return list<\stdClass>
     */
    public function getArticle(int $id): array
    {
        if (0 >= $id) {
            return [];
        }
        // a single article is shown when it is published (or the visitor may edit) and accessible
        $filter = $this->singleFilter();
        $query = $this->articleQuery()
            ->where($this->db->quoteName('con.id') . ' = :articleId')
            ->bind(':articleId', $id, ParameterType::INTEGER);
        $filter->applyState($query, $this->db, $this->canEdit(), $this->now());
        $filter->applyAccess($query, $this->db, 'con.access', $this->getViewLevels());

        return array_map([$this, 'prepareArticle'], $this->load($query, 1));
    }

    /**
     * Articles of categories ('all' = every category), with all filters.
     *
     * @param list<int|string> $categoryIds
     *
     * @return list<\stdClass>
     */
    public function getArticles(array $categoryIds): array
    {
        $this->filter ??= $this->singleFilter();
        $query = $this->articleQuery();
        if (!\in_array('all', $categoryIds, true)) {
            $ids = $this->ids($categoryIds);
            if ([] === $ids) {
                return [];
            }
            $query->whereIn($this->db->quoteName('con.catid'), $ids);
        }
        if ([] !== $this->filter->tags) {
            $sub = $this->db->getQuery(true)
                ->select($this->db->quoteName('m.content_item_id'))
                ->from($this->db->quoteName('#__contentitem_tag_map', 'm'))
                ->where($this->db->quoteName('m.type_alias') . ' = ' . $this->db->quote('com_content.article'))
                ->whereIn($this->db->quoteName('m.tag_id'), $this->filter->tags);
            $query->where($this->db->quoteName('con.id') . ' IN (' . $sub . ')');
        }
        $this->filter->applyAll($query, $this->db, $this->canEdit(), $this->now(), 'con.access', $this->getViewLevels(), 'con.featured', 'con.language');

        return array_map([$this, 'prepareArticle'], $this->load($query, $this->filter->limit));
    }

    /**
     * Categories by id.
     *
     * @param list<int|string> $ids
     *
     * @return list<\stdClass>
     */
    public function getCategory(array $ids): array
    {
        $ids = $this->ids($ids);
        if ([] === $ids) {
            return [];
        }
        $this->filter ??= $this->singleFilter();
        $query = $this->db->getQuery(true)
            ->select('cat.*, cat.title AS category, us.name AS user_name, us.username AS user_username')
            ->from($this->db->quoteName('#__categories', 'cat'))
            ->join('LEFT', $this->db->quoteName('#__users', 'us'), 'us.id = cat.created_user_id')
            ->whereIn($this->db->quoteName('cat.id'), $ids);
        $this->filter->applyAll($query, $this->db, $this->canEdit(), $this->now(), 'cat.access', $this->getViewLevels(), null, 'cat.language');

        return array_map([$this, 'prepareCategory'], $this->load($query, $this->filter->limit));
    }

    /**
     * Ids of the published, accessible child categories.
     *
     * @param list<int|string> $parentIds
     *
     * @return list<int>
     */
    public function getCategoryChildren(array $parentIds): array
    {
        $parentIds = $this->ids($parentIds);
        if ([] === $parentIds) {
            return [];
        }
        $this->filter ??= $this->singleFilter();
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('cat.id'))
            ->from($this->db->quoteName('#__categories', 'cat'))
            ->where($this->db->quoteName('cat.extension') . ' = ' . $this->db->quote('com_content'))
            ->whereIn($this->db->quoteName('cat.parent_id'), $parentIds);
        $this->filter->applyAll($query, $this->db, $this->canEdit(), $this->now(), 'cat.access', $this->getViewLevels(), null, 'cat.language');

        return array_map(static fn(\stdClass $row): int => (int) $row->id, $this->load($query, $this->filter->limit));
    }

    // ---- used by the layouts and the dispatcher

    /** Can the visitor edit articles? (shows unpublished articles and the edit link) */
    public function checkIfUserAuthorizedEdit(): bool
    {
        if (null === $this->canEdit) {
            $user = $this->app->getIdentity();
            $this->canEdit = null !== $user && ($user->authorise('core.edit.state', 'com_content') || $user->authorise('core.edit', 'com_content'));
        }

        return $this->canEdit;
    }

    /** Runs the content plugins (onContentPrepare) over intro text / description. */
    public function prepareContent(\stdClass $item): \stdClass
    {
        PluginHelper::importPlugin('content');
        $isCategory = isset($item->description) && !isset($item->introtext);
        $item->text = ($isCategory ? $item->description : ($item->introtext ?? '')) . ($item->fulltext ?? '');
        $params = new Registry();
        $this->app->getDispatcher()->dispatch('onContentPrepare', new ContentPrepareEvent('onContentPrepare', [
            'context' => $isCategory ? 'com_content.category' : 'com_content.article',
            'subject' => $item,
            'params' => $params,
            'page' => 0,
        ]));
        if ($isCategory) {
            $item->description = $item->text;
        } elseif (isset($item->introtext) || isset($item->fulltext)) {
            $item->introtext = $item->text;
        }
        unset($item->text);

        return $item;
    }

    // ---- internals

    private function articleQuery(): QueryInterface
    {
        return $this->db->getQuery(true)
            ->select('con.*, cat.id AS category_id, cat.alias AS category_alias, cat.title AS category, us.name AS user_name, us.username AS user_username')
            ->from($this->db->quoteName('#__content', 'con'))
            ->join('INNER', $this->db->quoteName('#__categories', 'cat'), 'cat.id = con.catid')
            ->join('LEFT', $this->db->quoteName('#__users', 'us'), 'us.id = con.created_by');
    }

    /** Single article / category without list options: published, accessible. */
    private function singleFilter(): QueryFilter
    {
        return new QueryFilter('con.state', 1, null, '', '', 'desc', 0, []);
    }

    /** @return list<\stdClass> */
    private function load(QueryInterface $query, int $limit): array
    {
        $this->db->setQuery($query, 0, max(0, $limit));

        return array_values($this->db->loadObjectList() ?: []);
    }

    private function prepareArticle(\stdClass $item): \stdClass
    {
        $item->catslug = $item->catid . ':' . $item->category_alias;
        $item->catlink = Route::_(RouteHelper::getCategoryRoute($item->catslug));
        $item->slug = $item->id . ':' . $item->alias;
        $item->link = $this->mayView($item)
            ? Route::_(RouteHelper::getArticleRoute($item->slug, $item->catslug))
            : Route::_('index.php?option=com_users&view=login');
        foreach (['images', 'urls', 'attribs'] as $json) {
            $item = self::flatten($item, $json);
        }
        $positions = $this->parameters->getArticlePositions();
        if (\in_array('jcfields', $positions, true)) {
            $item->jcfields = FieldsHelper::getFields('com_content.article', $item, true);
        }
        if (\in_array('tags', $positions, true)) {
            $item->tags = (new TagsHelper())->getItemTags('com_content.article', (int) $item->id) ?: [];
        }

        return $item;
    }

    private function prepareCategory(\stdClass $item): \stdClass
    {
        $item->slug = $item->id . ':' . $item->alias;
        $item->link = $item->catlink = Route::_(RouteHelper::getCategoryRoute($item->slug));

        return self::flatten($item, 'params');
    }

    /** Joomla's "show unauthorised links" option: link to login for articles the visitor may not see. */
    private function mayView(\stdClass $item): bool
    {
        return !ComponentHelper::getParams('com_content')->get('show_noauth') || \in_array((int) $item->access, $this->getViewLevels(), true);
    }

    /** JSON column → plain properties (e.g. images → image_intro, image_intro_alt, …), as strings. */
    private static function flatten(\stdClass $item, string $column): \stdClass
    {
        $values = isset($item->{$column}) && \is_string($item->{$column}) ? json_decode($item->{$column}) : null;
        if (\is_object($values)) {
            foreach (get_object_vars($values) as $key => $value) {
                if (\is_scalar($value) || null === $value) {
                    $item->{$key} = (string) $value;
                }
            }
        }

        return $item;
    }

    /** @return list<int> */
    private function getViewLevels(): array
    {
        $user = $this->app->getIdentity();

        return array_values(array_unique(array_map('intval', Access::getAuthorisedViewLevels(null !== $user ? (int) $user->id : 0))));
    }

    private function canEdit(): bool
    {
        return $this->checkIfUserAuthorizedEdit();
    }

    private function now(): string
    {
        return Factory::getDate()->toSql();
    }

    /**
     * @param list<int|string> $ids
     *
     * @return list<int>
     */
    private function ids(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map('intval', array_filter($ids, 'is_numeric')), static fn(int $id): bool => 0 < $id)));
    }
}
