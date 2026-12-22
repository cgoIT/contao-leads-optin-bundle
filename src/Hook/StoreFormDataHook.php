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

namespace Cgoit\LeadsOptinBundle\Hook;

use Cgoit\LeadsOptinBundle\Util\Constants;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;

/**
 * Keeps the internal opt-in ID out of the target table of forms that store their values.
 */
#[AsHook('storeFormData')]
class StoreFormDataHook
{
    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    public function __invoke(array $data): array
    {
        unset($data[Constants::$OPTIN_FORMFIELD_NAME]);

        return $data;
    }
}
