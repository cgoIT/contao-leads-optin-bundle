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

namespace Cgoit\LeadsOptinBundle\Tests\Hook;

use Cgoit\LeadsOptinBundle\Hook\StoreFormDataHook;
use Cgoit\LeadsOptinBundle\Tests\ContaoTestCase;

final class StoreFormDataHookTest extends ContaoTestCase
{
    public function testRemovesTheOptInIdBeforeStoring(): void
    {
        $data = (new StoreFormDataHook())(['email' => 'a@example.com', 'leads-opt-in-id' => 'abc']);

        $this->assertSame(['email' => 'a@example.com'], $data);
    }
}
