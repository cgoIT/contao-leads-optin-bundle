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

namespace Cgoit\LeadsOptinBundle\Tests\Templates;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class LeadsOptInTemplateTest extends TestCase
{
    /**
     * @param array<string, mixed> $context
     */
    #[DataProvider('states')]
    public function testShowsOnlyTheContentOfTheCurrentState(array $context, string $expected): void
    {
        $twig = new Environment(new ArrayLoader([
            '@Contao/frontend_module/_base.html.twig' => '{% block content %}{% endblock %}',
            'leads_optin' => (string) file_get_contents(\dirname(__DIR__, 2).'/contao/templates/frontend_module/leads_optin.html.twig'),
        ]));

        $context += ['errorMessage' => 'error', 'tokenForm' => 'form', 'successMessage' => 'success'];

        $this->assertSame($expected, trim($twig->render('leads_optin', $context)));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function states(): iterable
    {
        yield 'error' => [['isError' => true, 'showTokenForm' => false], 'error'];
        yield 'success' => [['isError' => false, 'showTokenForm' => false, 'tokenForm' => ''], 'success'];
        yield 'confirmation form' => [['isError' => false, 'showTokenForm' => true, 'successMessage' => ''], 'form'];
    }
}
