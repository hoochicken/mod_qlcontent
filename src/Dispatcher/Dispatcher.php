<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontent\Site\Dispatcher;

use Hoochicken\Module\Qlcontent\Site\Helper\ContentHelper;
use Hoochicken\Module\Qlcontent\Site\Helper\Errors;
use Hoochicken\Module\Qlcontent\Site\Helper\ItemBuilder;
use Hoochicken\Module\Qlcontent\Site\Helper\Pagination;
use Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag as P;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Loads the items for the option "todo", builds them (ItemBuilder) and renders the layout
 * `default` (items), `default_message` (no items, option "empty message") and `default_error`.
 */
class Dispatcher extends AbstractModuleDispatcher
{
    public function dispatch(): void
    {
        $this->loadLanguage();
        $params = new Registry($this->module->params);
        $parameters = new P($params);
        if ('' !== $parameters->getCheckToken() && !Session::checkToken($parameters->getCheckToken())) {
            return;
        }

        $errors = new Errors();
        $data = parent::getLayoutData();
        $data['parameters'] = $parameters;
        $data['errors'] = $errors;
        $data['moduleclass_sfx'] = htmlspecialchars((string) $params->get('moduleclass_sfx', ''), ENT_QUOTES, 'UTF-8');
        $layout = (string) $params->get('layout', 'default');

        ob_start();
        try {
            $helper = new ContentHelper(Factory::getContainer()->get(DatabaseInterface::class), $this->app, $parameters);
            [$items, $categoryFound] = $this->loadItems($helper, $parameters);
            if (!$categoryFound) {
                echo Text::_('MOD_QLCONTENT_NOCATEGORYDEFINED');
            }

            [$ordered, $dataOfItems] = (new ItemBuilder($parameters))->build($items, $helper->type);
            if ($parameters->getPrepareContent()) {
                foreach ($dataOfItems as $id => $item) {
                    $dataOfItems[$id] = $helper->prepareContent($item);
                }
                foreach ($ordered as $k => $row) {
                    $ordered[$k] = $helper->prepareContent($row);
                }
            }

            $pagination = null;
            if ($parameters->getPagination() && 1 < \count($ordered)) {
                [$ordered, $pagination] = Pagination::paginate($ordered, $parameters->getPaginationLimit(), $this->app, 'qlc' . (int) $this->module->id . '_');
            }

            $data += [
                'helper' => $helper,
                'arrItemsOrdered' => $ordered,
                'dataOfItems' => $dataOfItems,
                'pagination' => $pagination,
            ];
            if ([] !== $items) {
                $this->render($data, $layout);
            } elseif ($parameters->getBoolEmptyMessage()) {
                $this->render($data, $layout . '_message');
            }
        } catch (\Throwable $e) {
            $errors->setError($e->getMessage());
        }
        $html = (string) ob_get_clean();

        if ($errors->hasErrors()) {
            $this->render($data, $layout . '_error');
            return;
        }
        echo $html;
    }

    /**
     * The items for the option "todo" (same cases as 10.x).
     *
     * @return array{0: list<\stdClass>, 1: bool} [items, false = a category was needed but none found]
     */
    private function loadItems(ContentHelper $helper, P $parameters): array
    {
        $todo = $parameters->getTodo();
        $parameters->isCategoryMode() ? $helper->useCategoryFilter() : $helper->useArticleFilter();
        $fixCategories = $parameters->getCategoryid();
        $current = static fn(int ...$ids): array => array_values(array_filter($ids));

        switch ($todo) {
            case P::TODO_ARTICLE_CURRENT:
                return [$helper->getArticle($helper->getCurrentArticleId()), true];

            case P::TODO_ARTICLE_REQUEST:
                return [$helper->getArticle(max(0, (int) $this->input->getInt('qlcontent', 0))), true];

            case P::TODO_ARTICLE_CURRENT_ELSE_CATEGORY:
            case P::TODO_CATEGORY_FIX_IF_NO_CURRENT:
                $id = $helper->getCurrentArticleId();
                if (0 < $id) {
                    $helper->type = ItemBuilder::TYPE_ARTICLE;
                    return [$helper->getArticle($id), true];
                }
                $helper->useCategoryFilter();
                $ids = $current($helper->getCurrentCategoryId()) ?: $fixCategories;
                return [$helper->getCategory($ids), true];

            case P::TODO_ARTICLE_FIX:
                return [$helper->getArticle($parameters->getArticleid()), true];

            case P::TODO_ARTICLE_CURRENT_ELSE_FIX:
                return [$helper->getArticle($helper->getCurrentArticleId() ?: $parameters->getArticleid()), true];

            case P::TODO_ARTICLES_FIX_CATEGORY:
                return [] === $fixCategories ? [[], false] : [$helper->getArticles($fixCategories), true];

            case P::TODO_ARTICLES_CURRENT_CATEGORY:
                $ids = $current($helper->getCurrentArticleCategoryId() ?: $helper->getCurrentCategoryId());
                return [] === $ids ? [[], false] : [$helper->getArticles($ids), true];

            case P::TODO_ARTICLES_CURRENT_ELSE_FIX_CATEGORY:
                $ids = $current($helper->getCurrentArticleCategoryId() ?: $helper->getCurrentCategoryId()) ?: $fixCategories;
                return [] === $ids ? [[], false] : [$helper->getArticles($ids), true];

            case P::TODO_CATEGORY_CURRENT:
                $ids = $current($helper->getCurrentArticleCategoryId() ?: $helper->getCurrentCategoryId());
                return [] === $ids ? [[], false] : [$helper->getCategory($ids), true];

            case P::TODO_CATEGORY_FIX:
                return [] === $fixCategories ? [[], false] : [$helper->getCategory($fixCategories), true];

            case P::TODO_CATEGORIES_CHILDREN_OF_FIX:
                return [$helper->getCategory($helper->getCategoryChildren($fixCategories)), true];

            case P::TODO_CATEGORIES_CHILDREN_OF_CURRENT:
                $ids = $current($helper->getCurrentArticleCategoryId() ?: $helper->getCurrentCategoryId());
                return [$helper->getCategory($helper->getCategoryChildren($ids)), true];

            case P::TODO_CATEGORIES_CHILDREN_OF_CURRENT_ELSE_FIX:
            case P::TODO_CATEGORIES_CHILDREN_ELSE_ARTICLES:
                $ids = $current($helper->getCurrentArticleCategoryId() ?: $helper->getCurrentCategoryId()) ?: $fixCategories;
                $children = $helper->getCategoryChildren($ids);
                if ([] === $children && P::TODO_CATEGORIES_CHILDREN_ELSE_ARTICLES === $todo) {
                    $helper->useArticleFilter();
                    return [$helper->getArticles($ids), true];
                }
                return [$helper->getCategory($children), true];
        }

        return [[], true];
    }

    /** Renders a layout of this module like AbstractModuleDispatcher::dispatch() (extract + require). */
    private function render(array $data, string $layout): void
    {
        $loader = static function (array $displayData, string $file): void {
            extract($displayData);
            unset($displayData);
            require $file;
        };
        $loader($data, ModuleHelper::getLayoutPath($this->module->module, $layout));
    }
}
