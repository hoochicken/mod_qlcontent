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

// HTML fields are printed as they are, everything else escaped
$value = (string) ($arrItem->{$strField} ?? '');
if (!in_array($strField, ['introtext', 'fulltext', 'description'], true)) {
    $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<div class="<?php echo htmlspecialchars($strField, ENT_QUOTES, 'UTF-8'); ?>">
    <?php echo $strLabel; ?>
    <?php require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_item_showposition'); ?>
    <?php echo $value; ?>
</div>
