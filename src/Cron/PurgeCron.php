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

namespace Cgoit\LeadsOptinBundle\Cron;

use Cgoit\LeadsOptinBundle\Util\Constants;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;
use Contao\FilesModel;
use Contao\StringUtil;
use Contao\Validator;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

#[AsCronJob('daily')]
class PurgeCron
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Filesystem $filesystem,
        private readonly string $projectDir,
        private readonly LoggerInterface|null $contaoCronLogger = null,
    ) {
    }

    public function __invoke(): void
    {
        $leads = $this->connection->fetchAllAssociative(
            'SELECT * FROM tl_lead WHERE optin_tstamp = 0 AND optin_notification_tstamp > 0 AND optin_notification_tstamp < ?',
            [time() - Constants::$TOKEN_VALID_PERIOD],
        );

        $allIds = [];
        $allUploads = [];
        $forms = [];

        foreach ($leads as $lead) {
            $form = $this->connection->fetchAssociative(
                'SELECT * FROM tl_form WHERE id=?',
                [$lead['main_id']],
            );

            if (empty($form)) {
                continue;
            }

            $forms[] = $form;
            $allIds[] = $lead['id'];
            $allUploads[] = $form['leadPurgeUploads'] ? $this->getUploads($lead) : [];
        }

        if (empty($allIds)) {
            return;
        }

        $allUploads = array_merge(...$allUploads);

        $deleted = $this->connection->executeStatement('DELETE FROM tl_lead WHERE id IN ('.implode(', ', $allIds).')');
        $this->connection->executeStatement('DELETE FROM tl_lead_data WHERE pid IN ('.implode(', ', $allIds).')');

        /** @var FilesModel $filesModel */
        foreach ($allUploads as $filesModel) {
            if ($this->isStillUsed($filesModel)) {
                continue;
            }

            try {
                $this->filesystem->remove($this->projectDir.'/'.$filesModel->path);
                $filesModel->delete();
            } catch (IOException) {
                continue;
            }
        }

        if (null !== $this->contaoCronLogger) {
            $this->contaoCronLogger->info(\sprintf('Purged %s leads from %s forms.', $deleted, \count($forms)));
        }
    }

    /**
     * Without "do not overwrite", uploads with the same name share one file, so another lead may still need it.
     * Must run after the purged leads have been deleted.
     */
    private function isStillUsed(FilesModel $filesModel): bool
    {
        $like = '%'.StringUtil::binToUuid($filesModel->uuid).'%';

        return false !== $this->connection->fetchOne(
            'SELECT 1 FROM tl_lead WHERE optin_files LIKE ? UNION SELECT 1 FROM tl_lead_data WHERE value LIKE ?',
            [$like, $like],
        );
    }

    /**
     * @param array<mixed> $lead
     *
     * @return array<mixed>
     *
     * @throws Exception
     */
    private function getUploads(array $lead): array
    {
        $uuids = $this->getOptInUploadUuids($lead);

        $rows = $this->connection->fetchAllAssociative(
            // Only values of fields that store files: a UUID typed into a text field must not delete a file
            "
            SELECT d.*
            FROM tl_lead_data d
                JOIN tl_form_field f ON f.id = d.field_id
            WHERE d.pid IN (?)
              AND f.storeFile = '1'
              AND d.value REGEXP '[a-f0-9]{8}-[a-f0-9]{4}-1[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}'
        ",
            [[$lead['id']]],
            [ArrayParameterType::INTEGER],
        );

        foreach ($rows as $row) {
            $uuids = [...$uuids, ...StringUtil::deserialize($row['value'], true)];
        }

        $uploads = [];

        foreach (array_unique($uuids) as $uuid) {
            if (Validator::isUuid($uuid) && null !== ($filesModel = FilesModel::findByUuid($uuid))) {
                $uploads[] = $filesModel;
            }
        }

        return $uploads;
    }

    /**
     * contao-leads does not store the files of upload fields that allow multiple files, only optin_files knows them.
     *
     * @param array<mixed> $lead
     *
     * @return array<string>
     */
    private function getOptInUploadUuids(array $lead): array
    {
        $uuids = [];

        foreach (StringUtil::deserialize($lead['optin_files'], true) as $file) {
            foreach (isset($file['name']) ? [$file] : $file as $upload) {
                if (!empty($upload['uploaded']) && !empty($upload['uuid'])) {
                    $uuids[] = $upload['uuid'];
                }
            }
        }

        return $uuids;
    }
}
