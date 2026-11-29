<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Helper\ModuleHelper;

\defined('_JEXEC') or die;

/** @var \Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag $parameters */
/** @var \Hoochicken\Module\Qlcontent\Site\Helper\ContentHelper $helper */
/** @var array<int, \stdClass> $dataOfItems complete items by id */
/** @var \stdClass $arrItem the fields of this item in position order */
/** @var string $strField the field to print */
/** @var string $strLabel label incl. ": " (option "show labels"), escaped */
/** @var int $i position number of the field */

$tag = $parameters->getCattitletag();
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
// a category list always links its titles; in article lists option "link category"
$linked = 'category' === $helper->type || $parameters->getLinkCategory();
?>
<<?php echo $tag; ?> class="<?php echo $e($strField); ?>">
    <?php echo $strLabel; ?>
    <?php if ($linked) : ?><a aria-label="<?php echo $e($arrItem->{$strField} ?? ''); ?>" href="<?php echo $e($dataOfItems[$arrItem->id]->catlink ?? ''); ?>"><?php endif; ?>
    <?php require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_item_showposition'); ?>
    <?php echo $e($arrItem->{$strField} ?? ''); ?>
    <?php if ($linked) : ?></a><?php endif; ?>
</<?php echo $tag; ?>>
