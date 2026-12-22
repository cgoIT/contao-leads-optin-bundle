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

namespace Cgoit\LeadsOptinBundle\Tests\Migration;

use Cgoit\LeadsOptinBundle\Migration\UpdateModuleType;
use Cgoit\LeadsOptinBundle\Tests\ContaoTestCase;
use Doctrine\DBAL\DriverManager;

final class UpdateModuleTypeTest extends ContaoTestCase
{
    public function testRenamesTheOldModuleTypeOnce(): void
    {
        $db = $this->createDatabase();
        $db->insert('tl_module', ['id' => 1, 'type' => 'leadsoptin']);
        $db->insert('tl_module', ['id' => 2, 'type' => 'navigation']);

        $migration = new UpdateModuleType($db);

        $this->assertTrue($migration->shouldRun());
        $this->assertTrue($migration->run()->isSuccessful());
        $this->assertSame(['leads_optin', 'navigation'], $db->fetchFirstColumn('SELECT type FROM tl_module ORDER BY id'));
        $this->assertFalse($migration->shouldRun());
    }

    public function testDoesNotRunWithoutTheTable(): void
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        $this->assertFalse((new UpdateModuleType($db))->shouldRun());
    }
}
