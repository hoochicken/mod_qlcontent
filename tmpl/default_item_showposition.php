<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

/** @var \Hoochicken\Module\Qlcontent\Site\Parameter\ParameterBag $parameters */
/** @var int $i */
/** @var string $strField */

if ($parameters->getShowposition()) {
    echo '(' . (int) $i . ':' . htmlspecialchars($strField, ENT_QUOTES, 'UTF-8') . ')';
}
