<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontent\Site\Helper;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Pagination\Pagination as JoomlaPagination;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Splits the items into pages; replaces the Joomla 3 model class (JModelLegacy no longer exists).
 * The request params get a prefix per module ("qlc125_limitstart", "qlc125_limit"): Joomla's plain
 * "limitstart" is the page break of the article the module sits in – 10.x led to a 404 there.
 */
final class Pagination
{
    /**
     * @param array<int, \stdClass> $items
     *
     * @return array{0: array<int, \stdClass>, 1: JoomlaPagination} [items of the current page, pagination]
     */
    public static function paginate(array $items, int $defaultLimit, CMSWebApplicationInterface $app, string $prefix): array
    {
        $total = \count($items);
        $limit = max(0, (int) $app->getUserStateFromRequest('mod_qlcontent.' . $prefix . 'limit', $prefix . 'limit', $defaultLimit, 'uint'));
        $limitstart = max(0, (int) $app->getInput()->getUint($prefix . 'limitstart', 0));
        if (0 < $limit && $limitstart >= $total) {
            $limitstart = (int) (floor(max(0, $total - 1) / $limit) * $limit);
        }
        $page = 0 < $limit ? \array_slice($items, $limitstart, $limit) : $items;

        return [$page, new JoomlaPagination($total, $limitstart, $limit, $prefix, $app)];
    }
}
