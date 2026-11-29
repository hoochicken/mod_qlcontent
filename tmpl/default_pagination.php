<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

use Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag;

\defined('_JEXEC') or die;

/** @var ParameterBag $parameters */
/** @var \Joomla\CMS\Pagination\Pagination $pagination */
/** @var int $paginationPlace ParameterBag::PLACE_ABOVE or PLACE_BELOW */

$parts = [
    'Box' => $parameters->getPaginationBoxposition(),
    'Result' => $parameters->getPaginationResultposition(),
    'Pages' => $parameters->getPaginationPagesposition(),
];
foreach ($parts as $part => $place) {
    if ($place === $paginationPlace || ParameterBag::PLACE_BOTH === $place) {
        require __DIR__ . '/default_pagination' . $part . '.php';
    }
}
