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

namespace Cgoit\LeadsOptinBundle\Tests;

use Cgoit\LeadsOptinBundle\CgoitLeadsOptinBundle;
use Cgoit\LeadsOptinBundle\ContaoManager\Plugin;
use Cgoit\LeadsOptinBundle\Controller\Module\LeadsOptInModule;
use Cgoit\LeadsOptinBundle\Cron\PurgeCron;
use Cgoit\LeadsOptinBundle\DependencyInjection\CgoitLeadsOptinExtension;
use Cgoit\LeadsOptinBundle\Exporter\CsvExporter;
use Cgoit\LeadsOptinBundle\Hook\ProcessFormDataHook;
use Cgoit\LeadsOptinBundle\NotificationType\LeadsOptinNotification;
use Cgoit\LeadsOptinBundle\NotificationType\LeadsOptinSuccessNotification;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Terminal42\LeadsBundle\Terminal42LeadsBundle;
use Terminal42\NotificationCenterBundle\Token\Definition\AnythingTokenDefinition;
use Terminal42\NotificationCenterBundle\Token\Definition\Factory\TokenDefinitionFactoryInterface;

final class BundleTest extends ContaoTestCase
{
    public function testRegistersTheServices(): void
    {
        $container = new ContainerBuilder();
        (new CgoitLeadsOptinExtension())->load([], $container);

        foreach ([LeadsOptInModule::class, PurgeCron::class, ProcessFormDataHook::class, CsvExporter::class, LeadsOptinNotification::class] as $class) {
            $this->assertTrue($container->hasDefinition($class), $class);
        }
    }

    public function testIsLoadedAfterLeads(): void
    {
        [$config] = (new Plugin())->getBundles($this->createStub(ParserInterface::class));

        $this->assertSame(CgoitLeadsOptinBundle::class, $config->getName());

        // The opt-in hook relies on leads having stored the lead already
        $this->assertContains(Terminal42LeadsBundle::class, $config->getLoadAfter());
    }

    public function testDefinesTheNotificationTokens(): void
    {
        $names = [];

        $factory = $this->createStub(TokenDefinitionFactoryInterface::class);
        $factory
            ->method('create')
            ->willReturnCallback(
                static function (string $class, string $name) use (&$names): AnythingTokenDefinition {
                    $names[] = $name;

                    return new AnythingTokenDefinition($name, $name);
                },
            )
        ;

        (new LeadsOptinNotification($factory))->getTokenDefinitions();
        $this->assertContains('optin_url', $names);

        $names = [];
        (new LeadsOptinSuccessNotification($factory))->getTokenDefinitions();
        $this->assertContains('optin_tstamp', $names);
    }

    public function testOffersTheExportSettingsForTheOptInTypes(): void
    {
        $GLOBALS['TL_DCA']['tl_lead_export']['palettes'] = ['csv' => 'a', 'xls' => 'b', 'xlsx' => 'c'];

        require \dirname(__DIR__).'/contao/dca/tl_lead_export.php';

        $palettes = $GLOBALS['TL_DCA']['tl_lead_export']['palettes'];
        $this->assertSame(['a', 'b', 'c'], [$palettes['optinCsv'], $palettes['optinXls'], $palettes['optinXlsx']]);
    }

    public function testDeclaresTheDatabaseFields(): void
    {
        foreach (['tl_form', 'tl_lead', 'tl_module'] as $table) {
            require \dirname(__DIR__).'/contao/dca/'.$table.'.php';
        }

        $expected = [
            'tl_form' => ['leadOptIn', 'leadOptInStoreIp', 'leadOptInNotification', 'leadOptInTarget'],
            'tl_lead' => ['optin_token', 'optin_tstamp', 'optin_files', 'optin_labels', 'optin_ip', 'optin_notification_tstamp'],
            'tl_module' => ['leadOptInSuccessType', 'leadOptInErrorMessage', 'leadOptIndNeedsUserInteraction'],
        ];

        foreach ($expected as $table => $fields) {
            foreach ($fields as $field) {
                $this->assertArrayHasKey('sql', $GLOBALS['TL_DCA'][$table]['fields'][$field], $table.'.'.$field);
            }
        }
    }

    public function testOptInStateIconIsAPrimaryOperation(): void
    {
        require \dirname(__DIR__).'/contao/dca/tl_lead.php';

        // Contao 5.7 does not render icon-only operations inside the "…" menu
        $this->assertTrue($GLOBALS['TL_DCA']['tl_lead']['list']['operations']['leadsoptin']['primary']);
    }
}
