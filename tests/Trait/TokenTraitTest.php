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

namespace Cgoit\LeadsOptinBundle\Tests\Trait;

use Cgoit\LeadsOptinBundle\Tests\ContaoTestCase;
use Cgoit\LeadsOptinBundle\Trait\TokenTrait;
use Terminal42\NotificationCenterBundle\BulkyItem\BulkyItemStorage;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\Parcel\Stamp\BulkyItemsStamp;

final class TokenTraitTest extends ContaoTestCase
{
    use TokenTrait;

    public function testGeneratesDataLabelAndConfigTokens(): void
    {
        $db = $this->createDatabase();
        $db->insert('tl_form_field', ['id' => 1, 'pid' => 5, 'name' => 'name', 'leadStore' => '1']);
        $db->insert('tl_form_field', ['id' => 2, 'pid' => 5, 'name' => 'colors', 'leadStore' => '1']);
        $db->insert('tl_form_field', ['id' => 3, 'pid' => 5, 'name' => 'secret', 'leadStore' => '']);

        $tokens = $this->generateTokens(
            $db,
            $this->createStringParser(),
            ['name' => 'Jane', 'colors' => ['red', 'blue'], 'secret' => '', 'leads-opt-in-id' => 'abc'],
            ['id' => 5, 'leadMain' => 0, 'title' => 'Contact'],
            [['uploaded' => true, 'name' => 'a.pdf'], ['uploaded' => false, 'name' => 'b.pdf']],
            ['name' => 'Your name'],
        );

        $this->assertSame('Jane', $tokens['form_name']);
        $this->assertSame('red, blue', $tokens['form_colors']);
        $this->assertSame('Your name', $tokens['formlabel_name']);
        $this->assertSame('Colors', $tokens['formlabel_colors']);
        $this->assertSame('Contact', $tokens['formconfig_title']);
        $this->assertSame('Jane', $tokens['lead_name']);
        $this->assertArrayNotHasKey('lead_secret', $tokens);
        $this->assertSame("Your name: Jane\nColors: red, blue\nSecret: \n", $tokens['raw_data']);
        $this->assertSame("Your name: Jane\nColors: red, blue\n", $tokens['raw_data_filled']);
        $this->assertSame('a.pdf', $tokens['filenames']);
    }

    public function testListsTheNamesOfMultipleUploads(): void
    {
        $files = [
            'single' => ['uploaded' => true, 'name' => 'a.pdf'],
            'multiple' => [['uploaded' => true, 'name' => 'b.pdf'], ['uploaded' => true, 'name' => 'c.pdf']],
        ];

        $tokens = $this->generateTokens($this->createDatabase(), $this->createStringParser(), [], ['id' => 5, 'leadMain' => 0], $files, []);

        $this->assertSame('a.pdf, b.pdf, c.pdf', $tokens['filenames']);
    }

    public function testResolvesTheLeadFieldsOfAChildForm(): void
    {
        $db = $this->createDatabase();
        $db->insert('tl_form_field', ['id' => 1, 'pid' => 5, 'name' => 'email', 'leadStore' => '1']);
        $db->insert('tl_form_field', ['id' => 2, 'pid' => 6, 'name' => 'email', 'leadStore' => '1']);

        $tokens = $this->generateTokens($db, $this->createStringParser(), ['email' => 'jane@example.com'], ['id' => 6, 'leadMain' => 5], [], []);

        $this->assertSame('jane@example.com', $tokens['lead_email']);
    }

    public function testStoresSingleAndMultipleUploadsAsBulkyItems(): void
    {
        $storage = $this->createStub(BulkyItemStorage::class);
        $vouchers = array_map(static fn (int $i): string => "20260101/00000000-0000-4000-8000-00000000000$i", [1, 2, 3]);

        $storage
            ->method('store')
            ->willReturnOnConsecutiveCalls(...$vouchers)
        ;

        $notificationCenter = $this->createStub(NotificationCenter::class);
        $notificationCenter
            ->method('getBulkyGoodsStorage')
            ->willReturn($storage)
        ;

        $upload = ['tmp_name' => __FILE__, 'name' => 'a.php', 'type' => 'text/plain', 'size' => 1];
        $tokens = [];

        $stamp = $this->processBulkyItems($notificationCenter, $tokens, ['single' => $upload, 'multiple' => [$upload, $upload]]);

        $this->assertInstanceOf(BulkyItemsStamp::class, $stamp);
        $this->assertSame($vouchers, $stamp->all());
        $this->assertSame($vouchers[0], $tokens['form_single']);
        $this->assertSame($vouchers[1].','.$vouchers[2], $tokens['form_multiple']);
    }

    public function testSkipsUploadsThatNoLongerExist(): void
    {
        $upload = ['tmp_name' => '/does/not/exist', 'name' => 'a.pdf', 'type' => 'application/pdf', 'size' => 1];
        $tokens = [];

        $this->assertNull($this->processBulkyItems($this->createStub(NotificationCenter::class), $tokens, ['single' => $upload, 'multiple' => [$upload]]));
        $this->assertSame([], $tokens);
    }

    public function testNeedsNoStampWithoutUploads(): void
    {
        $tokens = [];

        $this->assertNull($this->processBulkyItems($this->createStub(NotificationCenter::class), $tokens, []));
    }
}
