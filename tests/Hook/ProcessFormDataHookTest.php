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

use Cgoit\LeadsOptinBundle\Hook\LockSubmissionHook;
use Cgoit\LeadsOptinBundle\Hook\ProcessFormDataHook;
use Cgoit\LeadsOptinBundle\Tests\ContaoTestCase;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\Database;
use Contao\Database\Result;
use Contao\Database\Statement;
use Contao\Environment;
use Contao\FilesModel;
use Contao\Model\Registry;
use Contao\PageModel;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\Parcel\StampCollection;
use Terminal42\NotificationCenterBundle\Receipt\ReceiptCollection;

final class ProcessFormDataHookTest extends ContaoTestCase
{
    private const array POST = ['email' => 'jane@example.com'];

    private Connection $db;

    private ContentUrlGenerator $urlGenerator;

    /**
     * @var array<mixed>
     */
    private array $sent = [];

    /**
     * @var array<mixed>|null
     */
    private array|null $files = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = $this->createDatabase();
        $this->db->insert('tl_form_field', ['id' => 1, 'pid' => 5, 'name' => 'email', 'leadStore' => '1']);
        $this->db->insert('tl_lead', ['id' => 1, 'main_id' => 5, 'form_id' => 5, 'post_data' => serialize(self::POST)]);

        $this->urlGenerator = $this->createStub(ContentUrlGenerator::class);

        Environment::set('uri', 'https://example.com/formular.html');
    }

    public function testStoresTheTokenAndSendsTheOptInNotification(): void
    {
        $this->invoke($this->formConfig(), self::POST);

        $lead = $this->db->fetchAssociative('SELECT * FROM tl_lead WHERE id=1');

        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $lead['optin_token']);
        $this->assertEqualsWithDelta(time(), $lead['optin_notification_tstamp'], 5);
        $this->assertSame(0, (int) $lead['optin_tstamp']);
        $this->assertNull($lead['optin_files']);
        $this->assertSame(['email' => 'E-Mail'], unserialize($lead['optin_labels']));

        $this->assertSame(9, $this->sent['id']);
        $this->assertSame($lead['optin_token'], $this->sent['tokens']['optin_token']);
        $this->assertSame('https://example.com/formular.html?token='.$lead['optin_token'], $this->sent['tokens']['optin_url']);
        $this->assertSame('jane@example.com', $this->sent['tokens']['lead_email']);
        $this->assertSame('jane@example.com', $this->sent['tokens']['form_email']);
        $this->assertSame('admin@example.com', $this->sent['tokens']['admin_email']);
    }

    public function testGivesEverySubmissionOfTheSameDataItsOwnLead(): void
    {
        $this->db->insert('tl_lead', ['id' => 2, 'main_id' => 5, 'form_id' => 5, 'post_data' => serialize(self::POST)]);

        $this->invoke($this->formConfig(), self::POST);
        $this->assertSame([1 => false, 2 => true], $this->leadsWithToken());

        $this->invoke($this->formConfig(), self::POST);
        $this->assertSame([1 => true, 2 => true], $this->leadsWithToken());

        $this->sent = [];

        $this->invoke($this->formConfig(), self::POST);
        $this->assertSame([], $this->sent);
    }

    public function testStoresTheFilesOfMultipleUploadsWithTheLead(): void
    {
        $this->db->insert('tl_form_field', ['id' => 2, 'pid' => 5, 'name' => 'docs', 'leadStore' => '1', 'sorting' => 64]);
        $this->db->insert('tl_form_field', ['id' => 3, 'pid' => 5, 'name' => 'photo', 'leadStore' => '1']);

        $uuids = ['a1b2c3d4-e5f6-11ee-8c90-0242ac120002', 'b1b2c3d4-e5f6-11ee-8c90-0242ac120002'];

        foreach ($uuids as $i => $uuid) {
            $file = $this->createModel(FilesModel::class, ['id' => $i + 1, 'uuid' => StringUtil::uuidToBin($uuid), 'path' => \sprintf('files/%d.pdf', $i)]);
            Registry::getInstance()->registerAlias($file, 'uuid', StringUtil::uuidToBin($uuid));
        }

        // tmp_name does not exist, so nothing is attached to the notification
        $upload = static fn (string $uuid): array => ['name' => 'a.pdf', 'tmp_name' => '/missing', 'uploaded' => true, 'uuid' => $uuid];

        // The single upload "photo" is stored by contao-leads itself
        $this->files = ['docs' => array_map($upload, $uuids), 'photo' => $upload($uuids[0])];

        $this->invoke($this->formConfig(), self::POST);

        $rows = $this->db->fetchAllAssociative('SELECT pid, main_id, field_id, name, value, label, sorting FROM tl_lead_data');

        $this->assertSame(
            [['pid' => 1, 'main_id' => 2, 'field_id' => 2, 'name' => 'docs', 'value' => serialize($uuids), 'label' => serialize(['files/0.pdf', 'files/1.pdf']), 'sorting' => 64]],
            $rows,
        );
    }

    public function testLocksIdenticalSubmissionsUntilTheLeadIsClaimed(): void
    {
        $name = LockSubmissionHook::lockName(self::POST, $this->formConfig());

        (new LockSubmissionHook($this->db))(self::POST, $this->formConfig());
        $this->invoke($this->formConfig(), self::POST);

        $this->assertSame(['get '.$name, 'release '.$name], $this->locks);
        $this->assertLessThanOrEqual(64, \strlen($name));

        // contao-leads has the default priority 0, the lock has to be taken before
        $attribute = (new \ReflectionClass(LockSubmissionHook::class))->getAttributes(AsHook::class)[0]->newInstance();
        $this->assertSame(1, $attribute->priority);
    }

    public function testDoesNotLockFormsWithoutOptIn(): void
    {
        (new LockSubmissionHook($this->db))(self::POST, $this->formConfig(['leadOptIn' => '']));

        $this->assertSame([], $this->locks);
    }

    #[DataProvider('targetUrls')]
    public function testBuildsTheOptInUrlForTheTargetPage(string $pageUrl, string $expected): void
    {
        $page = $this->createModel(PageModel::class, ['id' => 3]);
        (new \ReflectionProperty(PageModel::class, 'blnDetailsLoaded'))->setValue($page, true);

        $this->urlGenerator = $this->createStub(ContentUrlGenerator::class);
        $this->urlGenerator
            ->method('generate')
            ->willReturn($pageUrl)
        ;

        $this->invoke($this->formConfig(['leadOptInTarget' => 3]), self::POST);

        $token = $this->db->fetchOne('SELECT optin_token FROM tl_lead WHERE id=1');

        $this->assertSame(\sprintf($expected, $token), $this->sent['tokens']['optin_url']);
    }

    public function testFallsBackToTheCurrentPageIfTheTargetPageWasDeleted(): void
    {
        // PageModel::findById() finds nothing
        $result = $this->createStub(Result::class);
        $result
            ->method('__get')
            ->willReturn(0)
        ;

        $statement = $this->createStub(Statement::class);
        $statement
            ->method('limit')
            ->willReturnSelf()
        ;
        $statement
            ->method('execute')
            ->willReturn($result)
        ;

        $database = $this->createStub(Database::class);
        $database
            ->method('prepare')
            ->willReturn($statement)
        ;

        // The query builder of the model quotes identifiers with the connection
        $this->container->set('database_connection', $this->db);

        $instance = new \ReflectionProperty(Database::class, 'objInstance');
        $instance->setValue(null, $database);

        try {
            $this->invoke($this->formConfig(['leadOptInTarget' => 99]), self::POST);
        } finally {
            $instance->setValue(null, null);
        }

        $this->assertStringStartsWith('https://example.com/formular.html?token=', $this->sent['tokens']['optin_url']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function targetUrls(): iterable
    {
        yield 'plain' => ['https://example.com/optin', 'https://example.com/optin?token=%s'];
        yield 'with query' => ['https://example.com/optin?a=1', 'https://example.com/optin?a=1&token=%s'];
        yield 'with fragment' => ['https://example.com/optin#top', 'https://example.com/optin?token=%s#top'];
    }

    /**
     * @param array<string, mixed>  $config
     * @param array<string, string> $post
     */
    #[DataProvider('ignoredSubmissions')]
    public function testDoesNothing(array $config, array $post): void
    {
        $this->invoke($config, $post);

        $this->assertSame([], $this->sent);
        $this->assertSame('', $this->db->fetchOne('SELECT optin_token FROM tl_lead WHERE id=1'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, string>}>
     */
    public static function ignoredSubmissions(): iterable
    {
        $config = ['id' => 5, 'leadEnabled' => '1', 'leadOptIn' => '1', 'leadMain' => 0];

        yield 'leads disabled' => [['leadEnabled' => ''] + $config, self::POST];
        yield 'opt-in disabled' => [['leadOptIn' => ''] + $config, self::POST];
        yield 'no stored lead' => [$config, ['email' => 'other@example.com']];
    }

    /**
     * @return array<int, bool>
     */
    private function leadsWithToken(): array
    {
        return array_map(static fn (mixed $token): bool => '' !== $token, $this->db->fetchAllKeyValue('SELECT id, optin_token FROM tl_lead ORDER BY id'));
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function formConfig(array $overrides = []): array
    {
        return $overrides + ['id' => 5, 'leadEnabled' => '1', 'leadOptIn' => '1', 'leadMain' => 0, 'leadOptInTarget' => 0, 'leadOptInNotification' => 9];
    }

    /**
     * @param array<string, mixed>  $config
     * @param array<string, string> $post
     */
    private function invoke(array $config, array $post): void
    {
        $notificationCenter = $this->createStub(NotificationCenter::class);
        $notificationCenter
            ->method('createBasicStampsForNotification')
            ->willReturnCallback(
                function (int $id, array $tokens): StampCollection {
                    $this->sent = ['id' => $id, 'tokens' => $tokens];

                    return new StampCollection();
                },
            )
        ;
        $notificationCenter
            ->method('sendNotificationWithStamps')
            ->willReturn(new ReceiptCollection())
        ;

        $hook = new ProcessFormDataHook($notificationCenter, $this->db, $this->createStringParser(), $this->urlGenerator);
        $hook($post, $config, $this->files, ['email' => 'E-Mail'], $this->createForm([]));
    }
}
