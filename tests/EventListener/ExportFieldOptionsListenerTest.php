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

use Cgoit\LeadsOptinBundle\EventListener\DataContainer\ExportFieldOptionsListener;
use Cgoit\LeadsOptinBundle\Tests\ContaoTestCase;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ExportFieldOptionsListenerTest extends ContaoTestCase
{
    public function testReplacesTheCallbackOfTheLeadsExportWizard(): void
    {
        $leads = new \ReflectionClass(\Terminal42\LeadsBundle\EventListener\DataContainer\ExportFieldOptionsListener::class);
        $own = new \ReflectionClass(ExportFieldOptionsListener::class);

        $expected = $leads->getAttributes(AsCallback::class)[0]->newInstance();
        $actual = $own->getAttributes(AsCallback::class)[0]->newInstance();

        // Fails as soon as contao-leads moves its options callback again
        $this->assertSame($expected->target, $actual->target);
        $this->assertGreaterThan($expected->priority ?? 0, $actual->priority);
    }

    public function testOffersTheOptInColumnsAndTheStoredFormFields(): void
    {
        $db = $this->createDatabase();
        $db->insert('tl_lead_export', ['id' => 3, 'pid' => 5]);
        $db->insert('tl_form_field', ['id' => 7, 'pid' => 5, 'name' => 'email', 'label' => 'E-Mail', 'leadStore' => '1']);

        $translator = $this->createStub(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnArgument(0)
        ;

        $dc = new class extends DataContainer {
            public function __construct()
            {
                $this->intId = 3;
            }

            public function getPalette(): string
            {
                return '';
            }

            protected function save($varValue): void
            {
            }
        };

        $options = (new ExportFieldOptionsListener($db, $translator))($dc);

        $this->assertArrayHasKey('_optin_token', $options);
        $this->assertArrayHasKey('_optin_ip', $options);
        $this->assertArrayHasKey('_optin_tstamp', $options);
        $this->assertSame('E-Mail [email]', $options[7]);
    }
}
