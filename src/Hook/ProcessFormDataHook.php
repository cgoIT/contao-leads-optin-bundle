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

use Cgoit\LeadsOptinBundle\Trait\TokenTrait;
use Codefog\HasteBundle\StringParser;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\Environment;
use Contao\FilesModel;
use Contao\Form;
use Contao\PageModel;
use Contao\Validator;
use Doctrine\DBAL\Connection;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Terminal42\NotificationCenterBundle\NotificationCenter;

/**
 * Provides several function to access leads hooks and send notifications.
 */
#[AsHook('processFormData')]
class ProcessFormDataHook
{
    use TokenTrait;

    public function __construct(
        private readonly NotificationCenter $notificationCenter,
        private readonly Connection $db,
        private readonly StringParser $stringParser,
        private readonly ContentUrlGenerator $contentUrlGenerator,
    ) {
    }

    /**
     * Access the processFormData hook and handle the optin.
     *
     * @param array<mixed>      $postData
     * @param array<mixed>      $formConfig
     * @param array<mixed>|null $arrFiles
     * @param array<mixed>      $arrLabels
     */
    public function __invoke(array $postData, array $formConfig, array|null $arrFiles, array $arrLabels, Form $form): void
    {
        if (!$formConfig['leadEnabled'] || !isset($formConfig['leadOptIn']) || !$formConfig['leadOptIn']) {
            return;
        }

        $token = bin2hex(random_bytes(16));

        $leadId = $this->assignToken($token, $postData, $formConfig, $arrFiles, $arrLabels);
        $this->db->fetchOne('SELECT RELEASE_LOCK(?)', [LockSubmissionHook::lockName($postData, $formConfig)]);

        if (null === $leadId) {
            return;
        }

        $this->storeMultipleUploads($leadId, $formConfig, $arrFiles ?: []);

        $tokens = $this->generateTokens(
            $this->db,
            $this->stringParser,
            $postData,
            $formConfig,
            $arrFiles ?: [],
            $arrLabels,
        );

        $tokens['optin_token'] = $token;
        $tokens['optin_url'] = $this->generateOptInUrl($token, $formConfig);

        $bulkyItemsStamp = $this->processBulkyItems($this->notificationCenter, $tokens, $arrFiles ?: []);
        $stamps = $this->notificationCenter->createBasicStampsForNotification((int) $formConfig['leadOptInNotification'], $tokens, $GLOBALS['TL_LANGUAGE']);

        if (null !== $bulkyItemsStamp) {
            $stamps = $stamps->with($bulkyItemsStamp);
        }

        $this->notificationCenter->sendNotificationWithStamps((int) $formConfig['leadOptInNotification'], $stamps);
    }

    /**
     * contao-leads has just stored the submission: it is the newest lead with this data that has no token yet.
     *
     * @param array<mixed>      $postData
     * @param array<mixed>      $formConfig
     * @param array<mixed>|null $arrFiles
     * @param array<mixed>      $arrLabels
     */
    private function assignToken(string $token, array $postData, array $formConfig, array|null $arrFiles, array $arrLabels): int|null
    {
        // Only one of two identical submissions at the same time can claim a lead, the other one takes the next
        do {
            $id = $this->db->fetchOne(
                "SELECT id FROM tl_lead WHERE main_id=? AND form_id=? AND post_data=? AND optin_token='' AND optin_notification_tstamp=0 ORDER BY id DESC",
                [$formConfig['leadMain'] ?: $formConfig['id'], $formConfig['id'], serialize($postData)],
            );

            if (false === $id) {
                return null;
            }

            $updated = $this->db->update(
                'tl_lead',
                [
                    'optin_token' => $token,
                    'optin_notification_tstamp' => time(),
                    'optin_files' => !empty($arrFiles) ? serialize($arrFiles) : null,
                    'optin_labels' => serialize($arrLabels),
                ],
                ['id' => $id, 'optin_token' => '', 'optin_notification_tstamp' => 0],
            );
        } while (0 === $updated);

        return (int) $id;
    }

    /**
     * contao-leads skips upload fields that allow multiple files. Without this, their files are missing in the lead and
     * in exports, and are not deleted with it.
     *
     * @param array<mixed> $formConfig
     * @param array<mixed> $arrFiles
     */
    private function storeMultipleUploads(int $leadId, array $formConfig, array $arrFiles): void
    {
        foreach ($this->getFormFields($this->db, (int) $formConfig['id'], (int) $formConfig['leadMain']) as $field) {
            $uploads = $arrFiles[$field['postName']] ?? [];

            // A single upload is one file, not a list; contao-leads has stored it
            if (!array_is_list($uploads)) {
                continue;
            }

            $uuids = array_values(array_filter(array_column($uploads, 'uuid'), Validator::isUuid(...)));

            if (!$uuids) {
                continue;
            }

            $this->db->insert('tl_lead_data', [
                'pid' => $leadId,
                'sorting' => $field['sorting'],
                'tstamp' => time(),
                'main_id' => $field['id'],
                'field_id' => $field['field_id'],
                'name' => $field['name'],
                'value' => serialize($uuids),
                'label' => serialize(array_map(static fn (string $uuid): string => (string) FilesModel::findByUuid($uuid)?->path, $uuids)),
            ]);
        }
    }

    /**
     * Generate the optin target url and pass it back.
     *
     * @param array<mixed> $formConfig
     */
    private function generateOptInUrl(string $token, array $formConfig): string
    {
        $url = Environment::get('uri');

        if ($formConfig['leadOptInTarget']) {
            $page = PageModel::findWithDetails($formConfig['leadOptInTarget']);

            // A deleted target page falls back to the current page
            try {
                $url = null === $page ? $url : $this->contentUrlGenerator->generate($page, [], UrlGeneratorInterface::ABSOLUTE_URL);
            } catch (\Exception) {
                // Do nothing
            }
        }

        $parameter = 'token='.$token;

        $urlParts = explode('#', (string) $url, 2);
        $url = $urlParts[0].(str_contains($urlParts[0], '?') ? '&' : '?').$parameter;
        $hash = isset($urlParts[1]) ? '#'.$urlParts[1] : '';

        return $url.$hash;
    }
}
