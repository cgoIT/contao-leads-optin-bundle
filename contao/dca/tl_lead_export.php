<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-leads-optin-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @author     Christopher Bölter
 * @author     Carsten Götzinger
 * @license    LGPL-3.0-or-later
 */

// The opt-in export types offer the same settings as the types they are based on
foreach (['optinCsv' => 'csv', 'optinXls' => 'xls', 'optinXlsx' => 'xlsx'] as $optinType => $type) {
    $GLOBALS['TL_DCA']['tl_lead_export']['palettes'][$optinType] = $GLOBALS['TL_DCA']['tl_lead_export']['palettes'][$type];
}
