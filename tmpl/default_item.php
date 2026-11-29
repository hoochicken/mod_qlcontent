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

// one sub layout per field type; any other field: default_item_<field>.php if it exists, else default_item_default.php
$layouts = [
    'created' => 'date', 'modified' => 'date', 'publish_up' => 'date', 'created_time' => 'date', 'modified_time' => 'date',
    'image_fulltext' => 'image', 'image_intro' => 'image', 'image' => 'image',
    'urla' => 'url', 'urlb' => 'url', 'urlc' => 'url',
    'show_print_icon' => 'icon', 'show_email_icon' => 'icon',
];
$i = 0;
foreach ($arrItem as $strField => $value) {
    if ('id' === $strField) {
        continue;
    }
    $i++;
    $strLabel = $parameters->getShowlabels() ? htmlspecialchars(str_replace('_', ' ', ucwords((string) $strField)), ENT_QUOTES, 'UTF-8') . ': ' : '';
    if ('edit' === $strField && !$helper->checkIfUserAuthorizedEdit()) {
        continue;
    }
    $name = $layouts[$strField] ?? $strField;
    $file = ModuleHelper::getLayoutPath('mod_qlcontent', 'default_item_' . $name);
    if (!is_file($file) || str_ends_with($file, '/default.php')) {
        $file = ModuleHelper::getLayoutPath('mod_qlcontent', 'default_item_default');
    }
    require $file;
}
