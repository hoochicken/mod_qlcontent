<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag $parameters */
/** @var \Hoochicken\Module\Qlcontent\Site\Helper\ContentHelper $helper */
/** @var array<int, \stdClass> $dataOfItems complete items by id */
/** @var \stdClass $arrItem the fields of this item in position order */
/** @var string $strField the field to print */
/** @var string $strLabel label incl. ": " (option "show labels"), escaped */
/** @var int $i position number of the field */

$item = $dataOfItems[$arrItem->id];
if (empty($item->fulltext) && !$parameters->getReadmoredisplay()) {
    return;
}
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
    <div class="<?php echo $e($strField); ?>">
        <?php require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_item_showposition'); ?>
        <a class="<?php echo $parameters->getReadmoreClass(); ?>"
           href="<?php echo $e($item->link ?? ''); ?>"
           aria-label="<?php echo $e($item->title ?? ''); ?>"
        >
            <?php echo $e(Text::_((string) $arrItem->readmore)); ?>
        </a>
    </div>
