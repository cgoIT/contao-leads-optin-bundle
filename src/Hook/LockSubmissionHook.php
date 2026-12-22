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

namespace Cgoit\LeadsOptinBundle\Hook;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Doctrine\DBAL\Connection;

/**
 * Identical submissions cannot be told apart once stored. This lock makes them run one after the other until
 * ProcessFormDataHook has claimed the lead. The priority makes it run before contao-leads stores the lead.
 * If something fails in between, the database releases it when the connection closes.
 */
#[AsHook('processFormData', priority: 1)]
class LockSubmissionHook
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @param array<mixed> $postData
     * @param array<mixed> $formConfig
     */
    public function __invoke(array $postData, array $formConfig): void
    {
        if (empty($formConfig['leadEnabled']) || empty($formConfig['leadOptIn'])) {
            return;
        }

        // shortcut: after 10 seconds the submission goes on without the lock instead of failing
        $this->db->fetchOne('SELECT GET_LOCK(?, 10)', [self::lockName($postData, $formConfig)]);
    }

    /**
     * @param array<mixed> $postData
     * @param array<mixed> $formConfig
     */
    public static function lockName(array $postData, array $formConfig): string
    {
        return 'leads_optin_'.md5($formConfig['id'].serialize($postData));
    }
}
