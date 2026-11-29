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

// print button (window.print); the e-mail icon no longer exists since Joomla 4, Joomla 6 has no print layout
if ('show_print_icon' !== $strField) {
    return;
}
?>
<div class="<?php echo htmlspecialchars($strField, ENT_QUOTES, 'UTF-8'); ?>">
    <?php require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_item_showposition'); ?>
    <button type="button" class="btn btn-secondary" onclick="window.print();return false;"><span class="icon-print" aria-hidden="true"></span> <?php echo Text::_('JGLOBAL_PRINT'); ?></button>
</div>
