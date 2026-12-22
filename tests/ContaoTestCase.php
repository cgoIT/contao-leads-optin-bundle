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

use Codefog\HasteBundle\StringParser;
use Contao\Config;
use Contao\CoreBundle\InsertTag\InsertTagParser;
use Contao\CoreBundle\String\SimpleTokenParser;
use Contao\DcaExtractor;
use Contao\Environment;
use Contao\FilesModel;
use Contao\Form;
use Contao\FormModel;
use Contao\Model;
use Contao\Model\Registry;
use Contao\ModuleModel;
use Contao\PageModel;
use Contao\System;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Minimal Contao environment without kernel: a container, a request, models that
 * come from the model registry and an SQLite database with the relevant tables.
 */
abstract class ContaoTestCase extends TestCase
{
    private const array MODELS = [
        'tl_form' => FormModel::class,
        'tl_files' => FilesModel::class,
        'tl_module' => ModuleModel::class,
        'tl_page' => PageModel::class,
    ];

    protected ContainerBuilder $container;

    protected Request $request;

    /**
     * @var list<string>
     */
    protected array $locks = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = Request::create('https://example.com/formular.html', 'GET', [], [], [], ['REMOTE_ADDR' => '203.0.113.7']);

        $requestStack = new RequestStack();
        $requestStack->push($this->request);

        $this->container = new ContainerBuilder();
        $this->container->setParameter('kernel.project_dir', '/project');
        $this->container->setParameter('kernel.cache_dir', sys_get_temp_dir().'/cgoit-leads-optin-tests');
        $this->container->setParameter('kernel.debug', false);
        $this->container->setParameter('kernel.charset', 'UTF-8');
        $this->container->set('request_stack', $requestStack);

        System::setContainer($this->container);

        $GLOBALS['TL_CONFIG']['datimFormat'] = 'Y-m-d H:i';
        $GLOBALS['TL_CONFIG']['characterSet'] = 'UTF-8';

        $GLOBALS['TL_ADMIN_EMAIL'] = 'admin@example.com';
        $GLOBALS['TL_LANGUAGE'] = 'de';

        foreach (self::MODELS as $table => $class) {
            $GLOBALS['TL_MODELS'][$table] = $class;

            // Prevent the DCA extractor from loading the DCA files
            $extractor = (new \ReflectionClass(DcaExtractor::class))->newInstanceWithoutConstructor();

            $instances = new \ReflectionProperty(DcaExtractor::class, 'arrInstances');
            $instances->setValue(null, array_merge($instances->getValue(), [$table => $extractor]));
        }

        (new \ReflectionProperty(Model::class, 'arrColumnCastTypes'))->setValue(null, array_fill_keys(array_keys(self::MODELS), []));
        Registry::getInstance()->reset();
    }

    protected function tearDown(): void
    {
        Registry::getInstance()->reset();
        Environment::reset();
        Config::set('datimFormat', null);
        System::setContainer(new ContainerBuilder());

        (new \ReflectionProperty(DcaExtractor::class, 'arrInstances'))->setValue(null, []);
        (new \ReflectionProperty(Model::class, 'arrColumnCastTypes'))->setValue(null, []);

        unset($GLOBALS['TL_MODELS'], $GLOBALS['TL_LANGUAGE'], $GLOBALS['TL_HOOKS'], $GLOBALS['TL_DCA'], $GLOBALS['TL_LANG'], $GLOBALS['TL_CONFIG'], $GLOBALS['TL_ADMIN_EMAIL'], $GLOBALS['TL_CSS']);

        parent::tearDown();
    }

    /**
     * Models registered here are returned by findById() without a database query.
     *
     * @template T of Model
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $row
     *
     * @return T
     */
    protected function createModel(string $class, array $row): Model
    {
        $model = (new \ReflectionClass($class))->newInstanceWithoutConstructor();

        // Model::setRow() would require services from the container
        (new \ReflectionProperty(Model::class, 'arrData'))->setValue($model, $row);
        Registry::getInstance()->register($model);

        return $model;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function createForm(array $data): Form
    {
        $form = (new \ReflectionClass(Form::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(Form::class, 'arrData'))->setValue($form, $data);

        return $form;
    }

    /**
     * A real StringParser; insert tags are passed through unchanged.
     */
    protected function createStringParser(): StringParser
    {
        $insertTagParser = $this->createStub(InsertTagParser::class);
        $insertTagParser
            ->method('replaceInline')
            ->willReturnArgument(0)
        ;

        return new StringParser(new SimpleTokenParser(new ExpressionLanguage()), $insertTagParser);
    }

    protected function createDatabase(): Connection
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $db->executeStatement("CREATE TABLE tl_form (id INTEGER PRIMARY KEY, title TEXT DEFAULT '', leadPurgeUploads TEXT DEFAULT '', leadMain INTEGER DEFAULT 0)");
        $db->executeStatement("CREATE TABLE tl_form_field (id INTEGER PRIMARY KEY, pid INTEGER, name TEXT, label TEXT DEFAULT '', leadStore TEXT DEFAULT '', invisible TEXT DEFAULT '', sorting INTEGER DEFAULT 0, storeFile TEXT DEFAULT '')");
        $db->executeStatement("CREATE TABLE tl_lead (id INTEGER PRIMARY KEY, main_id INTEGER, form_id INTEGER, member_id INTEGER DEFAULT 0, created INTEGER DEFAULT 0, post_data TEXT, optin_token TEXT DEFAULT '', optin_tstamp INTEGER DEFAULT 0, optin_files TEXT, optin_labels TEXT, optin_ip TEXT DEFAULT '', optin_notification_tstamp INTEGER DEFAULT 0)");
        $db->executeStatement("CREATE TABLE tl_lead_data (id INTEGER PRIMARY KEY, pid INTEGER, main_id INTEGER, field_id INTEGER, name TEXT, value TEXT, label TEXT DEFAULT '', sorting INTEGER DEFAULT 0, tstamp INTEGER DEFAULT 0)");
        $db->executeStatement('CREATE TABLE tl_member (id INTEGER PRIMARY KEY, firstname TEXT, lastname TEXT)');
        $db->executeStatement('CREATE TABLE tl_lead_export (id INTEGER PRIMARY KEY, pid INTEGER, lastRun INTEGER DEFAULT 0)');
        $db->executeStatement('CREATE TABLE tl_nc_notification (id INTEGER PRIMARY KEY, title TEXT, type TEXT)');
        $db->executeStatement('CREATE TABLE tl_module (id INTEGER PRIMARY KEY, type TEXT)');

        $native = $db->getNativeConnection();
        $this->assertInstanceOf(\PDO::class, $native);

        // MySQL's REGEXP operator (purge cron) and IF()/CONCAT() (leads exporter, built into SQLite only since 3.48/3.44)
        $regexp = static fn (string $pattern, mixed $value): int => (int) preg_match('/'.$pattern.'/i', (string) $value);
        $if = static fn (mixed $condition, mixed $then, mixed $else): mixed => $condition ? $then : $else;
        $concat = static fn (mixed ...$parts): string => implode('', $parts);
        $method = method_exists($native, 'createFunction') ? 'createFunction' : 'sqliteCreateFunction';
        \call_user_func([$native, $method], 'REGEXP', $regexp, 2);
        \call_user_func([$native, $method], 'IF', $if, 3);
        \call_user_func([$native, $method], 'CONCAT', $concat);

        // MySQL's named locks, only recorded
        $getLock = function (string $name): int {
            $this->locks[] = 'get '.$name;

            return 1;
        };

        $releaseLock = function (string $name): int {
            $this->locks[] = 'release '.$name;

            return 1;
        };

        \call_user_func([$native, $method], 'GET_LOCK', static fn (string $name, int $timeout): int => $getLock($name), 2);
        \call_user_func([$native, $method], 'RELEASE_LOCK', $releaseLock, 1);

        return $db;
    }
}
