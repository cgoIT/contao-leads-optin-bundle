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

namespace Cgoit\LeadsOptinBundle\Tests\Cron;

use Cgoit\LeadsOptinBundle\Cron\PurgeCron;
use Cgoit\LeadsOptinBundle\Tests\ContaoTestCase;
use Contao\FilesModel;
use Contao\Model\Registry;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Filesystem\Filesystem;

final class PurgeCronTest extends ContaoTestCase
{
    private const string UUID = 'a1b2c3d4-e5f6-11ee-8c90-0242ac120002';

    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = $this->createDatabase();
        $old = time() - 4 * 24 * 3600;
        $this->db->insert('tl_form_field', ['id' => 1, 'pid' => 5, 'name' => 'upload', 'storeFile' => '1']);

        // id 1: expired, 2: still valid, 3: confirmed, 4: without opt-in
        foreach ([1 => [$old, 0], 2 => [time(), 0], 3 => [$old, $old], 4 => [0, 0]] as $id => [$notified, $confirmed]) {
            $this->db->insert('tl_lead', ['id' => $id, 'main_id' => 5, 'form_id' => 5, 'optin_notification_tstamp' => $notified, 'optin_tstamp' => $confirmed]);
            $this->db->insert('tl_lead_data', ['pid' => $id, 'field_id' => 1, 'name' => 'upload', 'value' => 1 === $id ? self::UUID : 'unrelated']);
        }
    }

    public function testDeletesOnlyExpiredUnconfirmedLeads(): void
    {
        $this->db->insert('tl_form', ['id' => 5, 'leadPurgeUploads' => '']);

        $filesystem = $this->createMock(Filesystem::class);
        $filesystem
            ->expects($this->never())
            ->method('remove')
        ;

        (new PurgeCron($this->db, $filesystem, '/project'))();

        $this->assertSame([2, 3, 4], $this->ids('SELECT id FROM tl_lead ORDER BY id'));
        $this->assertSame([2, 3, 4], $this->ids('SELECT pid FROM tl_lead_data ORDER BY pid'));
    }

    public function testDeletesUploadsIfTheFormAsksForIt(): void
    {
        $this->db->insert('tl_form', ['id' => 5, 'leadPurgeUploads' => '1']);

        $file = $this->registerFile();

        $filesystem = $this->createMock(Filesystem::class);
        $filesystem
            ->expects($this->once())
            ->method('remove')
            ->with('/project/files/upload.pdf')
        ;

        (new PurgeCron($this->db, $filesystem, '/project'))();

        $this->assertTrue($file->deleted);
    }

    public function testDeletesTheFilesOfMultipleUploads(): void
    {
        $this->db->insert('tl_form', ['id' => 5, 'leadPurgeUploads' => '1']);

        // contao-leads stores no tl_lead_data row for these
        $this->db->executeStatement('DELETE FROM tl_lead_data WHERE pid=1');
        $this->db->update(
            'tl_lead',
            [
                'optin_files' => serialize([
                    'documents' => [['name' => 'upload.pdf', 'uploaded' => true, 'uuid' => self::UUID]],
                    'temporary' => ['name' => 'other.pdf', 'tmp_name' => '/tmp/php123'],
                ]),
            ],
            ['id' => 1],
        );

        $file = $this->registerFile();

        $filesystem = $this->createMock(Filesystem::class);
        $filesystem
            ->expects($this->once())
            ->method('remove')
            ->with('/project/files/upload.pdf')
        ;

        (new PurgeCron($this->db, $filesystem, '/project'))();

        $this->assertTrue($file->deleted);
    }

    #[DataProvider('referencesOfAConfirmedLead')]
    public function testKeepsFilesThatAnotherLeadStillUses(string $table, string $column, string $key): void
    {
        $this->db->insert('tl_form', ['id' => 5, 'leadPurgeUploads' => '1']);

        // An upload with the same name has overwritten the file of the confirmed lead 3
        $this->db->update($table, [$column => serialize([['uploaded' => true, 'uuid' => self::UUID]])], [$key => 3]);
        $file = $this->registerFile();

        $filesystem = $this->createMock(Filesystem::class);
        $filesystem
            ->expects($this->never())
            ->method('remove')
        ;

        (new PurgeCron($this->db, $filesystem, '/project'))();

        $this->assertFalse($file->deleted);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function referencesOfAConfirmedLead(): iterable
    {
        yield 'multiple upload' => ['tl_lead', 'optin_files', 'id'];
        yield 'stored lead value' => ['tl_lead_data', 'value', 'pid'];
    }

    public function testKeepsFilesNamedInOtherFields(): void
    {
        $this->db->insert('tl_form', ['id' => 5, 'leadPurgeUploads' => '1']);
        $this->db->update('tl_form_field', ['storeFile' => ''], ['id' => 1]);

        $filesystem = $this->createMock(Filesystem::class);
        $filesystem
            ->expects($this->never())
            ->method('remove')
        ;

        (new PurgeCron($this->db, $filesystem, '/project'))();
    }

    public function testKeepsLeadsOfUnknownForms(): void
    {
        (new PurgeCron($this->db, $this->createStub(Filesystem::class), '/project'))();

        $this->assertSame([1, 2, 3, 4], $this->ids('SELECT id FROM tl_lead ORDER BY id'));
    }

    private function registerFile(): FilesModel
    {
        $file = new class extends FilesModel {
            public bool $deleted = false;

            public function __construct()
            {
                $this->arrData = ['id' => 1, 'uuid' => StringUtil::uuidToBin('a1b2c3d4-e5f6-11ee-8c90-0242ac120002'), 'path' => 'files/upload.pdf'];
            }

            public function delete(): int
            {
                $this->deleted = true;

                return 1;
            }
        };

        Registry::getInstance()->register($file);
        Registry::getInstance()->registerAlias($file, 'uuid', StringUtil::uuidToBin(self::UUID));

        return $file;
    }

    /**
     * @return list<int>
     */
    private function ids(string $query): array
    {
        return array_map(intval(...), $this->db->fetchFirstColumn($query));
    }
}
