<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontent\Site\Helper;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The list filters of one query (from the ParameterBag) and how they go into the SQL – values only as
 * bound parameters; columns and ordering come from whitelists of the ParameterBag.
 */
final class QueryFilter
{
    /**
     * @param string    $stateColumn 'con.state' or 'cat.published'
     * @param int|null  $featured    0 / 1 = only (not) featured, null = no filter
     * @param string    $language    '' = all languages
     * @param string    $ordering    whitelisted column, '' = none
     * @param int       $limit       0 = no limit
     * @param list<int> $tags        article must have one of these tags
     */
    public function __construct(
        public readonly string $stateColumn,
        public readonly int $state,
        public readonly ?int $featured,
        public readonly string $language,
        public readonly string $ordering,
        public readonly string $direction,
        public readonly int $limit,
        public readonly array $tags,
    ) {}

    /** @param list<int> $viewLevels */
    public function applyAll(QueryInterface $query, DatabaseInterface $db, bool $canEdit, string $now, string $accessColumn, array $viewLevels, ?string $featuredColumn, string $languageColumn): void
    {
        $this->applyAccess($query, $db, $accessColumn, $viewLevels);
        if (null !== $featuredColumn && null !== $this->featured) {
            // bind() takes a reference – never of a readonly property
            $featured = $this->featured;
            $query->where($db->quoteName($featuredColumn) . ' = :featured')->bind(':featured', $featured, ParameterType::INTEGER);
        }
        if ('' !== $this->language) {
            $language = $this->language;
            $query->where($db->quoteName($languageColumn) . ' = :language')->bind(':language', $language);
        }
        $this->applyState($query, $db, $canEdit, $now);
        if ('' !== $this->ordering) {
            $query->order($db->quoteName($this->ordering) . ' ' . ('asc' === $this->direction ? 'ASC' : 'DESC'));
        }
    }

    /**
     * Editors see published, unpublished and archived items; everybody else the configured state.
     * Articles with a state other than 0 also have to be inside their publishing period.
     */
    public function applyState(QueryInterface $query, DatabaseInterface $db, bool $canEdit, string $now): void
    {
        $column = $db->quoteName($this->stateColumn);
        if ($canEdit) {
            $query->whereIn($column, [0, 1, 2]);
        } else {
            $state = $this->state;
            $query->where($column . ' = :state')->bind(':state', $state, ParameterType::INTEGER);
        }
        if (0 !== $this->state && 'con.state' === $this->stateColumn) {
            $query->where('(con.publish_up IS NULL OR con.publish_up <= :nowUp)')
                ->where('(con.publish_down IS NULL OR con.publish_down > :nowDown)')
                ->bind(':nowUp', $now)
                ->bind(':nowDown', $now);
        }
    }

    /** @param list<int> $viewLevels */
    public function applyAccess(QueryInterface $query, DatabaseInterface $db, string $column, array $viewLevels): void
    {
        $query->whereIn($db->quoteName($column), [] !== $viewLevels ? $viewLevels : [0]);
    }
}
