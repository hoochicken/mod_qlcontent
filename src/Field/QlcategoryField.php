<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontent\Site\Field;

use Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Select of the fields for the category positions (cat_position1..8); the values are ParameterBag::CATEGORY_FIELDS.
 */
class QlcategoryField extends ListField
{
    protected $type = 'qlcategory';

    protected function getOptions(): array
    {
        $options = [HTMLHelper::_('select.option', '0', Text::_('JNONE'))];
        foreach (ParameterBag::CATEGORY_FIELDS as $field) {
            $options[] = HTMLHelper::_('select.option', $field, Text::_('MOD_QLCONTENT_' . strtoupper($field)));
        }

        return array_merge(parent::getOptions(), $options);
    }
}
