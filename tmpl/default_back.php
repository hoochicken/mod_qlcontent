<?php

/**
 * @package        mod_qlcontent
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

?>
<div class="back">
    <button type="button" aria-label="<?php echo Text::_('MOD_QLCONTENT_BACK'); ?>" onclick="history.back();">
        <?php echo Text::_('MOD_QLCONTENT_BACK'); ?>
    </button>
</div>
