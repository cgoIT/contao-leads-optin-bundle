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

namespace Cgoit\LeadsOptinBundle\Tests\EventListener;

use Cgoit\LeadsOptinBundle\EventListener\DataContainer\Form;
use Cgoit\LeadsOptinBundle\EventListener\DataContainer\Lead;
use Cgoit\LeadsOptinBundle\EventListener\DataContainer\Module;
use Cgoit\LeadsOptinBundle\Tests\ContaoTestCase;
use Contao\DataContainer;
use Contao\FormModel;

final class DataContainerTest extends ContaoTestCase
{
    public function testListsOnlyMatchingNotifications(): void
    {
        $db = $this->createDatabase();
        $db->insert('tl_nc_notification', ['id' => 1, 'title' => 'B', 'type' => 'leads_optin_notification']);
        $db->insert('tl_nc_notification', ['id' => 2, 'title' => 'A', 'type' => 'leads_optin_notification']);
        $db->insert('tl_nc_notification', ['id' => 3, 'title' => 'C', 'type' => 'leads_optin_success_notification']);

        $dc = $this->createStub(DataContainer::class);

        $this->assertSame([2 => 'A', 1 => 'B'], (new Form($db))->getNotifications($dc));
        $this->assertSame([3 => 'C'], (new Module($db))->getNotifications($dc));
    }

    public function testAddsTheOptInFieldOnlyToMainForms(): void
    {
        $db = $this->createDatabase();
        $db->insert('tl_form', ['id' => 1, 'leadMain' => 0]);
        $db->insert('tl_form', ['id' => 2, 'leadMain' => 1]);

        $palette = static function (int $id) use ($db): string {
            $GLOBALS['TL_DCA']['tl_form']['subpalettes']['leadEnabled'] = 'leadMain';

            $dc = new class($id) extends DataContainer {
                public function __construct(int $id)
                {
                    $this->intId = $id;
                }

                public function getPalette(): string
                {
                    return '';
                }

                protected function save($varValue): void
                {
                }
            };

            (new Form($db))->updatePalette($dc);

            return $GLOBALS['TL_DCA']['tl_form']['subpalettes']['leadEnabled'];
        };

        $this->assertSame('leadMain,leadOptIn', $palette(1));
        $this->assertSame('leadMain', $palette(2));
    }

    public function testDescribesTheOptInStateOfTheIcon(): void
    {
        $this->createModel(FormModel::class, ['id' => 5, 'leadEnabled' => '1', 'leadOptIn' => '1']);

        $this->container->setParameter('contao.backend.icons', ['system/themes/flexible/icons/member--disabled.svg' => ['path' => '/icon.svg', 'width' => 16, 'height' => 16]]);
        $GLOBALS['TL_LANG']['tl_lead']['optin_label'] = 'Opt-in: %s';

        $html = (new Lead())->showOptInState(['form_id' => 5, 'optin_tstamp' => 0], null, '', '', 'member.svg', '', 'tl_lead', [], null, false, null, null, $this->createStub(DataContainer::class));

        $this->assertStringContainsString('src="/icon.svg"', $html);
        $this->assertStringContainsString('alt="Opt-in: "', $html);
        $this->assertStringContainsString('title="Opt-in: "', $html);
    }

    public function testShowsNoStateIconForFormsWithoutOptIn(): void
    {
        $this->createModel(FormModel::class, ['id' => 5, 'leadEnabled' => '1', 'leadOptIn' => '']);

        $html = (new Lead())->showOptInState(['form_id' => 5, 'optin_tstamp' => 0], null, '', '', 'member.svg', '', 'tl_lead', [], null, false, null, null, $this->createStub(DataContainer::class));

        $this->assertSame('', $html);
    }
}
