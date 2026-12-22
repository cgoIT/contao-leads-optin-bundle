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

use Cgoit\LeadsOptinBundle\Hook\PrepareFormDataHook;
use Cgoit\LeadsOptinBundle\Tests\ContaoTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class PrepareFormDataHookTest extends ContaoTestCase
{
    public function testAddsAUniqueIdForOptInForms(): void
    {
        $form = $this->createForm(['leadEnabled' => '1', 'leadOptIn' => '1']);
        $first = ['email' => 'a@example.com'];
        $second = $first;

        (new PrepareFormDataHook())($first, [], [], $form);
        (new PrepareFormDataHook())($second, [], [], $form);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $first['leads-opt-in-id']);
        $this->assertNotSame($first['leads-opt-in-id'], $second['leads-opt-in-id']);
    }

    /**
     * @param array<string, string> $config
     */
    #[DataProvider('disabledConfigurations')]
    public function testLeavesOtherFormsUntouched(array $config): void
    {
        $data = ['email' => 'a@example.com'];

        (new PrepareFormDataHook())($data, [], [], $this->createForm($config));

        $this->assertSame(['email' => 'a@example.com'], $data);
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function disabledConfigurations(): iterable
    {
        yield 'no leads' => [['leadEnabled' => '', 'leadOptIn' => '1']];
        yield 'no opt-in' => [['leadEnabled' => '1', 'leadOptIn' => '']];
        yield 'nothing configured' => [[]];
    }
}
