<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontent\Tests\Unit\Parameter;

use Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ParameterBag::class)]
final class ParameterBagTest extends TestCase
{
    /** module 125 "Startseite - Aktuelles" on carolushaus (excerpt) */
    public const SITE = [
        'todo' => '19', 'articleid' => '19', 'categoryid' => ['14'], 'default_use' => '0', 'languageFilter' => '', 'displayempty' => '0',
        'showCaption' => '0', 'dateformat' => 'd.m.Y', 'titletag' => 'h3', 'art_position1' => 'created', 'art_position2' => 'image_intro',
        'art_position3' => 'title', 'art_position4' => 'introtext', 'art_position5' => '0', 'link_titles' => '1', 'readmoretext' => 'Read more',
        'readmoredisplay' => '0', 'readmoreClass' => 'btn btn-secondary', 'dots' => '0', 'prepareContent' => '0', 'showBackButton' => '0',
        'state' => '1', 'featured' => '2', 'count' => '2', 'ordering' => 'con.created', 'orderingdirection' => 'desc', 'itemsClass' => '',
        'itemClass' => 'col-xs-12 col-md-6', 'cutintrotext' => 0, 'cutintrotextunit' => 'chars', 'striptags' => '0', 'cat_position1' => '0',
        'cat_position2' => 'description', 'statecategory' => '1', 'countcategory' => 5, 'orderingcategory' => 'cat.title',
        'pagination' => '0', 'pagination_limit' => '4', 'pagination_boxposition' => '1', 'pagination_resultposition' => '1',
        'pagination_pagesposition' => '2', 'showposition' => '0', 'showlabels' => '0', 'checkToken' => '0',
    ];

    private static function bag(array $params): ParameterBag
    {
        return new ParameterBag(new Registry($params));
    }

    public function testValuesOfTheSite(): void
    {
        $bag = self::bag(self::SITE);

        $this->assertSame(ParameterBag::TODO_ARTICLES_FIX_CATEGORY, $bag->getTodo());
        $this->assertFalse($bag->isCategoryMode());
        $this->assertSame([14], $bag->getCategoryid());
        $this->assertSame([1 => 'created', 2 => 'image_intro', 3 => 'title', 4 => 'introtext'], $bag->getArticlePositions());
        $this->assertSame([2 => 'description'], $bag->getCategoryPositions(), "'0' = none, also for position 1");
        $this->assertTrue($bag->getLinkTitles());
        $this->assertSame(2, $bag->getCount());
        $this->assertSame('con.created', $bag->getOrdering());
        $this->assertSame('desc', $bag->getOrderingdirection());
        $this->assertSame('col-xs-12 col-md-6', $bag->getItemClass());
        $this->assertSame('', $bag->getCheckToken());
        $this->assertSame(ParameterBag::PLACE_BELOW, $bag->getPaginationPagesposition());
    }

    public function testDefaultsOfTheManifest(): void
    {
        $bag = self::bag([]);

        $this->assertSame(0, $bag->getTodo());
        $this->assertSame([], $bag->getCategoryid());
        $this->assertSame([], $bag->getTags());
        $this->assertSame([1 => 'title', 2 => 'introtext'], $bag->getArticlePositions());
        $this->assertSame([1 => 'title', 2 => 'description'], $bag->getCategoryPositions());
        $this->assertSame('d.m.Y', $bag->getDateformat());
        $this->assertSame('h3', $bag->getTitletag());
        $this->assertSame(ParameterBag::FEATURED_BOTH, $bag->getFeatured());
        $this->assertSame(1000, $bag->getCount());
        $this->assertSame(5, $bag->getCountcategory());
        $this->assertSame('', $bag->getOrdering());
        $this->assertSame('btn btn-secondary', $bag->getReadmoreClass());
        $this->assertSame('Read more', $bag->getReadmoretext());
        $this->assertSame(4, $bag->getPaginationLimit());
        $this->assertSame('chars', $bag->getCutintrotextunit());
        $this->assertSame('', $bag->getDefaultArtPosition17());
    }

    public function testInvalidValuesFallBackToTheDefault(): void
    {
        $bag = self::bag([
            'todo' => '1', 'categoryid' => ['14', 'x', '-3', 'all', '14'], 'tags' => ['2', 'evil', '0'], 'languageFilter' => "de-DE' OR 1",
            'dateformat' => '<script>', 'titletag' => 'script', 'art_position1' => 'password', 'ordering' => 'con.id; DROP TABLE x',
            'orderingdirection' => 'sideways', 'count' => '-5', 'itemClass' => 'col-6 "onclick', 'pagination_limit' => '0',
            'state' => '5', 'featured' => '9', 'checkToken' => 'put',
        ]);

        $this->assertSame(0, $bag->getTodo(), '1 was the default of 10.x but no valid option');
        $this->assertSame([14, 'all'], $bag->getCategoryid());
        $this->assertSame([2], $bag->getTags());
        $this->assertSame('', $bag->getLanguageFilter());
        $this->assertSame('d.m.Y', $bag->getDateformat());
        $this->assertSame('h3', $bag->getTitletag());
        $this->assertSame('title', $bag->getArtPosition1());
        $this->assertSame('', $bag->getOrdering());
        $this->assertSame('desc', $bag->getOrderingdirection());
        $this->assertSame(0, $bag->getCount());
        $this->assertSame('col-6', $bag->getItemClass());
        $this->assertSame(4, $bag->getPaginationLimit());
        $this->assertSame(1, $bag->getState());
        $this->assertSame(ParameterBag::FEATURED_BOTH, $bag->getFeatured());
        $this->assertSame('', $bag->getCheckToken());
    }

    public function testCategoryModeAndLanguage(): void
    {
        $this->assertTrue(self::bag(['todo' => '43'])->isCategoryMode());
        $this->assertSame('de-DE', self::bag(['languageFilter' => 'de-DE'])->getLanguageFilter());
        $this->assertSame('*', self::bag(['languageFilter' => '*'])->getLanguageFilter());
        $this->assertSame([5], self::bag(['categoryid' => '5'])->getCategoryid(), 'single value instead of a list');
    }
}
