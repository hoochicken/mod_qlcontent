<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

use Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag;
use Joomla\CMS\Helper\ModuleHelper;

\defined('_JEXEC') or die;

/** @var ParameterBag $parameters */
/** @var array<int, \stdClass> $arrItemsOrdered */
/** @var string $moduleclass_sfx */
/** @var \Joomla\CMS\Pagination\Pagination|null $pagination */

$back = $parameters->getShowBackButton();
?>
<div class="qlcontent <?php echo $moduleclass_sfx; ?>">
    <?php
    if (in_array($back, [ParameterBag::BACK_BUTTON_ABOVE, ParameterBag::BACK_BUTTON_BOTH], true)) {
        require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_back');
    }
    if (null !== $pagination) {
        $paginationPlace = ParameterBag::PLACE_ABOVE;
        require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_pagination');
    }
    ?>
    <div class="items <?php echo $parameters->getItemsClass(); ?>">
        <?php foreach ($arrItemsOrdered as $numKey => $arrItem) : ?>
            <div class="item <?php echo $parameters->getItemClass(); ?>"><?php require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_item'); ?></div>
        <?php endforeach; ?>
    </div>
    <?php
    if (null !== $pagination) {
        $paginationPlace = ParameterBag::PLACE_BELOW;
        require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_pagination');
    }
    if (in_array($back, [ParameterBag::BACK_BUTTON_BELOW, ParameterBag::BACK_BUTTON_BOTH], true)) {
        require ModuleHelper::getLayoutPath('mod_qlcontent', 'default_back');
    }
    ?>
</div>
