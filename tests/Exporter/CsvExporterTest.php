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

namespace Cgoit\LeadsOptinBundle\Tests\Exporter;

use Cgoit\LeadsOptinBundle\Exporter\CsvExporter;
use Cgoit\LeadsOptinBundle\Tests\ContaoTestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\Translation\TranslatorInterface;
use Terminal42\LeadsBundle\Export\Format\FormatterInterface;

final class CsvExporterTest extends ContaoTestCase
{
    public function testExportsTheSelectedOptInColumns(): void
    {
        $this->assertSame(
            ['1,jane@example.com,formatted-1700000000,203.0.113.7', '2,joe@example.com,,'],
            $this->export(''),
        );
    }

    public function testKeepsTheConfiguredOrderAndNames(): void
    {
        $lines = $this->export(
            '_optin_tstamp > 0',
            [
                ['field' => '_optin_ip', 'name' => 'IP'],
                ['field' => '1', 'name' => 'Mail'],
                ['field' => '_optin_tstamp', 'name' => 'Confirmed'],
                ['field' => '_id', 'name' => ''],
            ],
            '1',
        );

        $this->assertSame(['IP,Mail,Confirmed,tl_lead_export._id', '203.0.113.7,jane@example.com,formatted-1700000000,1'], $lines);
    }

    public function testPassesEmptyValuesToNonDateFormatters(): void
    {
        $lines = $this->export('_optin_tstamp > 0', [['field' => '99', 'format' => 'yesno']]);

        // Field 99 has no value for this lead, like an unchecked checkbox
        $this->assertSame(['formatted-'], $lines);
    }

    public function testFiltersByTheOptInTimestamp(): void
    {
        $this->assertSame(['1,jane@example.com,formatted-1700000000,203.0.113.7'], $this->export('_optin_tstamp > 0'));
    }

    /**
     * @param list<array<string, string>>|null $fields
     *
     * @return list<string>
     */
    private function export(string $expression, array|null $fields = null, string $headerFields = ''): array
    {
        $db = $this->createDatabase();
        $db->insert('tl_lead', ['id' => 1, 'main_id' => 5, 'form_id' => 5, 'optin_ip' => '203.0.113.7', 'optin_tstamp' => 1700000000]);
        $db->insert('tl_lead', ['id' => 2, 'main_id' => 5, 'form_id' => 5]);
        $db->insert('tl_lead_data', ['pid' => 1, 'main_id' => 1, 'name' => 'email', 'value' => 'jane@example.com']);
        $db->insert('tl_lead_data', ['pid' => 2, 'main_id' => 1, 'name' => 'email', 'value' => 'joe@example.com']);

        // Field 99 is only filled for the second lead
        $db->insert('tl_lead_data', ['pid' => 2, 'main_id' => 99, 'name' => 'newsletter', 'value' => '1']);

        $formatter = $this->createStub(FormatterInterface::class);
        $formatter
            ->method('format')
            ->willReturnCallback(static fn ($value): string => 'formatted-'.$value)
        ;

        $translator = $this->createStub(TranslatorInterface::class);
        $translator
            ->method('trans')
            ->willReturnArgument(0)
        ;

        $exporter = new CsvExporter(
            new ServiceLocator(['datim' => static fn () => $formatter, 'yesno' => static fn () => $formatter]),
            $db,
            $translator,
            $this->createStringParser(),
            new ExpressionLanguage(),
        );

        $filesystem = new Filesystem();
        $file = $filesystem->tempnam(sys_get_temp_dir(), 'optin');

        $exporter->writeToFile(
            [
                'id' => 1,
                'pid' => 5,
                'type' => 'optinCsv',
                'export' => 'fields',
                'fields' => serialize($fields ?? [['field' => '_id'], ['field' => '1'], ['field' => '_optin_tstamp'], ['field' => '_optin_ip']]),
                'headerFields' => $headerFields,
                'expression' => $expression,
                'skipLastRun' => '',
                'lastRun' => 0,
                'eol' => 'n',
                'output' => 'value',
            ],
            $file,
        );

        $lines = file($file, FILE_IGNORE_NEW_LINES);

        $filesystem->remove($file);

        return $lines;
    }
}
