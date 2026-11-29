<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\HTML\HTMLHelper;

\defined('_JEXEC') or die;

/** @var \Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag $parameters */
/** @var \Hoochicken\Module\Qlcontent\Site\Helper\ContentHelper $helper */
/** @var array<int, \stdClass> $dataOfItems complete items by id */
/** @var \stdClass $arrItem the fields of this item in position order */
/** @var string $strField the field to print */
/** @var string $strLabel label incl. ": " (option "show labels"), escaped */
/** @var int $i position number of the field */

$src = (string) ($arrItem->{$strField} ?? '');
if ('' === $src) {
    return;
}
$item = $dataOfItems[$arrItem->id];
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$alt = $item->{$strField . '_alt'} ?? ($item->title ?? $src);
$caption = (string) ($item->{$strField . '_caption'} ?? '');
?>
    <div class="<?php echo $e($strField); ?>">
        <?php require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_item_showposition'); ?>
        <?php if ($parameters->getLinkTitles()) : ?><a href="<?php echo $e($item->link ?? ''); ?>"><?php endif; ?>
        <img
                src="<?php echo $e(HTMLHelper::_('cleanImageURL', $src)->url); ?>"
                alt="<?php echo $e($alt); ?>"
                title="<?php echo $e($caption); ?>"
        />
        <?php if ($parameters->getLinkTitles()) : ?></a><?php endif; ?>
        <?php if ($parameters->getShowCaption() && '' !== $caption) : ?>
            <div class="caption"><?php echo $e($caption); ?></div>
        <?php endif; ?>
    </div>
