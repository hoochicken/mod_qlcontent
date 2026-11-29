<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Helper\ModuleHelper;
use Joomla\Component\Content\Administrator\Service\HTML\Icon;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** @var \Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag $parameters */
/** @var \Hoochicken\Module\Qlcontent\Site\Helper\ContentHelper $helper */
/** @var array<int, \stdClass> $dataOfItems complete items by id */
/** @var \stdClass $arrItem the fields of this item in position order */
/** @var string $strField the field to print */
/** @var string $strLabel label incl. ": " (option "show labels"), escaped */
/** @var int $i position number of the field */

// only rendered for visitors who may edit (default_item.php checks it); Joomla's own edit icon
$item = $dataOfItems[$arrItem->id];
if ('category' === $helper->type || !isset($item->state, $item->slug)) {
    return;
}
?>
<div class="icons">
    <?php require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_item_showposition'); ?>
    <?php echo (new Icon())->edit($item, new Registry(['show_icons' => 1])); ?>
</div>
