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

$item = $dataOfItems[$arrItem->id];
$url = (string) ($arrItem->{$strField} ?? '');
if ('' === $url) {
    return;
}
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$target = (string) ($item->{$strField . 'target'} ?? '');
$rel = (string) ($item->{$strField . 'rel'} ?? '');
?>
    <div class="<?php echo $e($strField); ?>">
        <?php require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_item_showposition'); ?>
        <a aria-label="<?php echo $e($item->title ?? ''); ?>"<?php echo '' !== $target ? ' target="' . $e($target) . '"' : ''; ?><?php echo '' !== $rel ? ' rel="' . $e($rel) . '"' : ''; ?> href="<?php echo $e($url); ?>"><?php echo $e($item->{$strField . 'text'} ?? $url); ?></a>
    </div>
