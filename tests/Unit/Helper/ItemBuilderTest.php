<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontent\Tests\Unit\Helper;

use Hoochicken\Module\Qlcontent\Site\Helper\ItemBuilder;
use Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag;
use Hoochicken\Module\Qlcontent\Tests\Unit\Parameter\ParameterBagTest;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ItemBuilder::class)]
final class ItemBuilderTest extends TestCase
{
    private static function article(int $id, array $fields = []): \stdClass
    {
        return (object) ($fields + [
            'id' => $id, 'title' => "Article $id", 'introtext' => "<p>Intro $id</p>", 'fulltext' => '', 'created' => '2026-08-21 10:00:00',
            'image_intro' => "images/$id.jpg#joomlaImage://x", 'featured' => 0, 'link' => "/article-$id",
        ]);
    }

    private static function build(array $params, array $items, string $type = ItemBuilder::TYPE_ARTICLE): array
    {
        return (new ItemBuilder(new ParameterBag(new Registry($params + ParameterBagTest::SITE))))->build($items, $type);
    }

    public function testFieldsInTheOrderOfThePositions(): void
    {
        [$ordered, $data] = self::build([], [self::article(7), self::article(8)]);

        $this->assertSame(['created', 'image_intro', 'title', 'introtext', 'id'], array_keys(get_object_vars($ordered[0])));
        $this->assertSame('Article 7', $ordered[0]->title);
        $this->assertSame([7, 8], array_keys($data));
        $this->assertSame('/article-8', $data[8]->link);
    }

    public function testReadmoreAndEdit(): void
    {
        [$ordered] = self::build(['art_position5' => 'readmore', 'art_position6' => 'edit', 'art_position7' => 'show_print_icon'], [self::article(1), self::article(2, ['alternative_readmore' => 'More!'])]);

        $this->assertSame('Read more', $ordered[0]->readmore);
        $this->assertSame(1, $ordered[0]->edit);
        $this->assertSame(1, $ordered[0]->show_print_icon, 'Joomla 4+ articles have no show_print_icon attribute');
        $this->assertSame('More!', $ordered[1]->readmore);
    }

    public function testDisplayEmptyHidesEmptyFields(): void
    {
        $item = self::article(1, ['image_intro' => '']);

        $this->assertTrue(property_exists(self::build([], [$item])[0][0], 'image_intro'));
        $this->assertFalse(property_exists(self::build(['displayempty' => '1'], [$item])[0][0], 'image_intro'));
    }

    public function testStripAndCutIntroText(): void
    {
        $item = self::article(1, ['introtext' => '<p>One <b>two</b> three four</p>']);

        $this->assertSame('One two three four', self::build(['striptags' => '1'], [clone $item])[0][0]->introtext);
        $this->assertSame('One t', self::build(['cutintrotext' => '5'], [clone $item])[0][0]->introtext);
        $this->assertSame('<p>One <b>two</b>', self::build(['cutintrotext' => '2', 'cutintrotextunit' => 'words'], [clone $item])[0][0]->introtext);
    }

    public function testCutCategoryDescriptionGetsDotsOnlyWhenCut(): void
    {
        $category = (object) ['id' => 3, 'title' => 'News', 'description' => 'Ünïcödé text'];
        $params = ['cat_position1' => 'title', 'catcutintrotext' => '5'];

        $this->assertSame('Ünïcö...', self::build($params, [clone $category], ItemBuilder::TYPE_CATEGORY)[0][0]->description, 'multibyte safe');
        $this->assertSame('Ünïcödé text', self::build(['catcutintrotext' => '50'] + $params, [clone $category], ItemBuilder::TYPE_CATEGORY)[0][0]->description);
    }

    public function testDefaultsFillEmptyFields(): void
    {
        [$ordered] = self::build(['default_use' => '1', 'default_art_position2' => 'images/default.jpg'], [self::article(1, ['image_intro' => ''])]);

        $this->assertSame('images/default.jpg', $ordered[0]->image_intro);
    }

    public function testFeaturedPreferredSortsAndCuts(): void
    {
        $items = [self::article(1), self::article(2, ['featured' => 1]), self::article(3), self::article(4, ['featured' => 1])];
        [$ordered] = self::build(['featured' => '3', 'count' => '3'], $items);

        $this->assertSame([2, 4, 1], array_map(static fn($row) => $row->id, $ordered));
        $this->assertCount(4, self::build(['featured' => '3', 'count' => '0'], $items)[0], 'count 0 = no limit (10.x showed nothing)');
    }

    public function testUrlTargets(): void
    {
        [, $data] = self::build([], [self::article(1, ['urla' => 'https://ql.de', 'targeta' => '1', 'urlatext' => '', 'urlb' => 'https://b', 'targetb' => '0'])]);

        $this->assertSame('_blank', $data[1]->urlatarget);
        $this->assertSame('noopener', $data[1]->urlarel);
        $this->assertSame('https://ql.de', $data[1]->urlatext, 'url as text when no text');
        $this->assertSame('', $data[1]->urlbtarget);
    }

    public function testItemsWithoutIdAreSkipped(): void
    {
        $this->assertSame([[], []], self::build([], [(object) ['title' => 'x']]));
    }
}
