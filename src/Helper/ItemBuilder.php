<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontent\Site\Helper;

use Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Turns the loaded articles / categories into what the layouts print (pure PHP, no Joomla calls):
 * - `$arrItemsOrdered`: per item an object with the chosen fields **in the order of the positions**
 *   (the layout iterates its properties), plus `id` as the last property
 * - `$dataOfItems`: id => the complete item (links, images, urls, …)
 */
final class ItemBuilder
{
    public const TYPE_ARTICLE = 'article';
    public const TYPE_CATEGORY = 'category';

    public function __construct(
        private readonly ParameterBag $parameters,
        private readonly string $readmoreFallback = 'Read more',
    ) {}

    /**
     * @param list<\stdClass> $items
     *
     * @return array{0: array<int, \stdClass>, 1: array<int, \stdClass>} [$arrItemsOrdered, $dataOfItems]
     */
    public function build(array $items, string $type): array
    {
        $isCategory = self::TYPE_CATEGORY === $type;
        $positions = $isCategory ? $this->parameters->getCategoryPositions() : $this->parameters->getArticlePositions();

        if ($this->parameters->getDefaultUse()) {
            $items = $this->applyDefaults($items, $positions, $isCategory ? $this->parameters->getCategoryDefaults() : $this->parameters->getArticleDefaults());
        }

        $ordered = [];
        $data = [];
        foreach (array_values($items) as $k => $item) {
            if (!isset($item->id)) {
                continue;
            }
            $row = new \stdClass();
            foreach ($positions as $field) {
                if ('edit' === $field || 'show_print_icon' === $field) {
                    // no data field: edit link (editors only) / print button
                    $row->{$field} = 1;
                } elseif ('readmore' === $field) {
                    $row->readmore = $this->readmore($item);
                } elseif (isset($item->{$field}) && (!$this->parameters->getDisplayempty() || !empty($item->{$field}))) {
                    $row->{$field} = $item->{$field};
                }
            }
            $row->id = $item->id;

            if (isset($row->introtext)) {
                if ($this->parameters->getStriptags()) {
                    $row->introtext = strip_tags((string) $item->introtext);
                }
                if (0 < $this->parameters->getCutintrotext()) {
                    $row->introtext = self::cut((string) $row->introtext, $this->parameters->getCutintrotext(), $this->parameters->getCutintrotextunit());
                }
            }
            if (isset($row->description)) {
                if ($this->parameters->getCatstriptags()) {
                    $row->description = strip_tags((string) $item->description);
                }
                $count = $this->parameters->getCatcutintrotext();
                if (0 < $count) {
                    $cut = self::cut((string) $row->description, $count, $this->parameters->getCatcutintrotextunit());
                    $row->description = $cut !== self::normalise((string) $row->description, $this->parameters->getCatcutintrotextunit()) ? $cut . '...' : $cut;
                }
            }

            $ordered[$k] = $row;
            $data[(int) $item->id] = self::urls($item);
        }

        if (!$isCategory && ParameterBag::FEATURED_PREFERRED === $this->parameters->getFeatured()) {
            $ordered = $this->featuredFirst($ordered, $data);
        }

        return [$ordered, $data];
    }

    /** Cut after $count characters (tags removed) or words. */
    public static function cut(string $text, int $count, string $unit = 'chars'): string
    {
        if ('chars' === $unit) {
            return mb_substr(strip_tags($text), 0, $count);
        }

        return implode(' ', \array_slice(preg_split('/\s+/u', trim($text)) ?: [], 0, $count));
    }

    /** The text as cut() sees it without a limit – to find out whether cut() removed something. */
    private static function normalise(string $text, string $unit): string
    {
        return 'chars' === $unit ? strip_tags($text) : implode(' ', preg_split('/\s+/u', trim($text)) ?: []);
    }

    /** "Read more" text: the article's alternative text, the module option, or the fallback. */
    private function readmore(\stdClass $item): string
    {
        if (!empty($item->alternative_readmore)) {
            return (string) $item->alternative_readmore;
        }

        return '' !== $this->parameters->getReadmoretext() ? $this->parameters->getReadmoretext() : $this->readmoreFallback;
    }

    /**
     * Option "Use default values": empty fields get the default of their position.
     *
     * @param list<\stdClass>    $items
     * @param array<int, string> $positions
     * @param array<int, string> $defaults
     *
     * @return list<\stdClass>
     */
    private function applyDefaults(array $items, array $positions, array $defaults): array
    {
        foreach ($items as $item) {
            foreach ($positions as $i => $field) {
                if ('' !== ($defaults[$i] ?? '') && (!isset($item->{$field}) || '' === (string) $item->{$field})) {
                    $item->{$field} = $defaults[$i];
                }
            }
        }

        return $items;
    }

    /** Link targets of the article links A–C ("modal" of Joomla 3 opens a new window now). */
    private static function urls(\stdClass $item): \stdClass
    {
        foreach (['a', 'b', 'c'] as $v) {
            if (isset($item->{'url' . $v}, $item->{'target' . $v})) {
                $item->{'url' . $v . 'target'} = \in_array((int) $item->{'target' . $v}, [1, 2, 3], true) ? '_blank' : '';
                $item->{'url' . $v . 'class'} = '';
                $item->{'url' . $v . 'rel'} = '_blank' === $item->{'url' . $v . 'target'} ? 'noopener' : '';
            }
            if (empty($item->{'url' . $v . 'text'})) {
                $item->{'url' . $v . 'text'} = $item->{'url' . $v} ?? '';
            }
        }

        return $item;
    }

    /**
     * Featured "preferred": featured articles first, then the others, cut to "count".
     *
     * @param array<int, \stdClass> $ordered
     * @param array<int, \stdClass> $data
     *
     * @return array<int, \stdClass>
     */
    private function featuredFirst(array $ordered, array $data): array
    {
        $isFeatured = static fn(\stdClass $row): bool => (bool) ($data[(int) $row->id]->featured ?? false);
        $sorted = [
            ...array_values(array_filter($ordered, $isFeatured)),
            ...array_values(array_filter($ordered, static fn(\stdClass $row): bool => !$isFeatured($row))),
        ];
        $count = $this->parameters->getCount();

        return 0 < $count ? \array_slice($sorted, 0, $count) : $sorted;
    }
}
