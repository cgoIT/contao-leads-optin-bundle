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

namespace Cgoit\LeadsOptinBundle\Tests\Controller;

use BugBuster\BotDetection\ModuleBotDetection;
use Cgoit\LeadsOptinBundle\Controller\Module\LeadsOptInModule;
use Cgoit\LeadsOptinBundle\Tests\ContaoTestCase;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\FormModel;
use Contao\ModuleModel;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\Parcel\StampCollection;
use Terminal42\NotificationCenterBundle\Receipt\ReceiptCollection;

final class LeadsOptInModuleTest extends ContaoTestCase
{
    private Connection $db;

    private Response $response;

    /**
     * @var array<mixed>
     */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = $this->createDatabase();

        $this->insertLead(1, 'valid-token', time() - 60);
        $this->createModel(FormModel::class, ['id' => 5, 'leadMain' => 0, 'leadOptInStoreIp' => '1']);
    }

    public function testConfirmsTheLeadExactlyOnce(): void
    {
        $template = $this->render('valid-token');

        $this->assertFalse($template->get('isError'));
        $this->assertSame('Thanks Jane', $template->get('successMessage'));

        $lead = $this->db->fetchAssociative('SELECT * FROM tl_lead WHERE id=1');
        $this->assertEqualsWithDelta(time(), $lead['optin_tstamp'], 5);
        $this->assertSame('', $lead['optin_token']);
        $this->assertSame('203.0.113.7', $lead['optin_ip']);
        $this->assertSame([], $this->sent);

        $this->assertTrue($this->render('valid-token')->get('isError'));
    }

    public function testForbidsCachingTheResult(): void
    {
        $this->render('valid-token');

        $this->assertTrue($this->response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($this->response->headers->hasCacheControlDirective('private'));
    }

    public function testDoesNotStoreTheIpUnlessConfigured(): void
    {
        $this->createModel(FormModel::class, ['id' => 6, 'leadMain' => 0, 'leadOptInStoreIp' => '']);

        $this->db->update('tl_lead', ['form_id' => 6], ['id' => 1]);

        $this->render('valid-token');

        $this->assertSame('', $this->db->fetchOne('SELECT optin_ip FROM tl_lead WHERE id=1'));
    }

    public function testSendsTheSuccessNotificationAndRunsTheHook(): void
    {
        $hooked = null;

        $GLOBALS['TL_HOOKS']['onLeadOptinSuccess'][] = static function (array $lead) use (&$hooked): void {
            $hooked = $lead['id'];
        };

        $this->render('valid-token', ['leadOptInSuccessNotification' => 4]);

        $this->assertSame(1, (int) $hooked);
        $this->assertSame(4, $this->sent['id']);
        $this->assertSame('Jane', $this->sent['tokens']['form_name']);
        $this->assertSame('203.0.113.7', $this->sent['tokens']['optin_ip']);
        $this->assertArrayHasKey('optin_tstamp', $this->sent['tokens']);
    }

    /**
     * @param list<string>|string|null $token
     */
    #[DataProvider('rejectedRequests')]
    public function testRejectsInvalidRequests(array|string|null $token, bool $isBot = false): void
    {
        $this->insertLead(2, 'expired-token', time() - 4 * 24 * 3600);

        $template = $this->render($token, [], $isBot);

        $this->assertTrue($template->get('isError'));
        $this->assertSame('Invalid link', $template->get('errorMessage'));
        $this->assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM tl_lead WHERE optin_tstamp > 0'));
    }

    /**
     * @return iterable<string, array{list<string>|string|null, 1?: bool}>
     */
    public static function rejectedRequests(): iterable
    {
        yield 'no token' => [null];
        yield 'empty token' => [''];
        yield 'token as array' => [['x']];
        yield 'unknown token' => ['nope'];
        yield 'expired token' => ['expired-token'];
        yield 'bot' => ['valid-token', true];
    }

    private function insertLead(int $id, string $token, int $notified): void
    {
        $this->db->insert('tl_lead', [
            'id' => $id,
            'main_id' => 5,
            'form_id' => 5,
            'created' => $notified,
            'post_data' => serialize(['name' => 'Jane']),
            'optin_token' => $token,
            'optin_notification_tstamp' => $notified,
        ]);
    }

    /**
     * @param list<string>|string|null $token
     * @param array<string, mixed>     $module
     */
    private function render(array|string|null $token, array $module = [], bool $isBot = false): FragmentTemplate
    {
        $this->request->query->remove('token');

        if (null !== $token) {
            $this->request->query->set('token', $token);
        }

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

        $botDetection = $this->createStub(ModuleBotDetection::class);
        $botDetection
            ->method('checkBotAllTests')
            ->willReturn($isBot)
        ;

        // The constructor instantiates the real bot detection, which needs a booted Contao
        $reflection = new \ReflectionClass(LeadsOptInModule::class);
        $controller = $reflection->newInstanceWithoutConstructor();

        foreach ([
            'notificationCenter' => $notificationCenter,
            'db' => $this->db,
            'stringParser' => $this->createStringParser(),
            'contentUrlGenerator' => $this->createStub(ContentUrlGenerator::class),
            'botDetection' => $botDetection,
        ] as $property => $value) {
            $reflection->getProperty($property)->setValue($controller, $value);
        }

        $model = $this->createModel(
            ModuleModel::class,
            $module + [
                'id' => random_int(1, 100000),
                'leadOptInErrorMessage' => 'Invalid link',
                'leadOptInSuccessMessage' => 'Thanks ##form_name##',
                'leadOptInSuccessType' => 'message',
                'leadOptInSuccessNotification' => 0,
                'leadOptInSuccessJumpTo' => 0,
                'leadOptIndNeedsUserInteraction' => '',
            ],
        );

        $template = new FragmentTemplate('frontend_module/leads_optin', static fn () => new Response());
        $this->response = $reflection->getMethod('getResponse')->invoke($controller, $template, $model, $this->request);

        return $template;
    }
}
