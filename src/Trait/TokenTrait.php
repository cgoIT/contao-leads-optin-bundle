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

namespace Cgoit\LeadsOptinBundle\Trait;

use Cgoit\LeadsOptinBundle\Util\Constants;
use Codefog\HasteBundle\StringParser;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Terminal42\NotificationCenterBundle\BulkyItem\FileItem;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\Parcel\Stamp\BulkyItemsStamp;

trait TokenTrait
{
    /**
     * Generate the tokens.
     *
     * @param array<mixed> $arrData
     * @param array<mixed> $arrForm
     * @param array<mixed> $arrFiles
     * @param array<mixed> $arrLabels
     *
     * @return array<mixed>
     */
    protected function generateTokens(Connection $db, StringParser $stringParser, array $arrData, array $arrForm, array $arrFiles, array $arrLabels, string $delimiter = ', '): array
    {
        $arrTokens = [];
        $arrTokens['raw_data'] = '';
        $arrTokens['raw_data_filled'] = '';

        foreach ($arrData as $k => $v) {
            // Leads submitted with 4.1 or older still carry the internal ID in their data
            if (Constants::$OPTIN_FORMFIELD_NAME === $k) {
                continue;
            }

            $stringParser->flatten($v, 'form_'.$k, $arrTokens, $delimiter);

            $arrTokens['formlabel_'.$k] = $arrLabels[$k] ?? ucfirst((string) $k);
            $arrTokens['raw_data'] .= ($arrLabels[$k] ?? ucfirst((string) $k)).': '.(\is_array($v) ? implode(', ', $v) : $v)."\n";

            if (!empty($v)) {
                $arrTokens['raw_data_filled'] .= ($arrLabels[$k] ?? ucfirst((string) $k)).': '.(\is_array($v) ? implode(', ', $v) : $v)."\n";
            }
        }

        foreach ($arrForm as $k => $v) {
            $stringParser->flatten($v, 'formconfig_'.$k, $arrTokens, $delimiter);
        }

        $arrLeadData = $this->getLeadData($db, $arrForm, $arrData);

        foreach ($arrLeadData as $k => $v) {
            $stringParser->flatten($v, 'lead_'.$k, $arrTokens, $delimiter);
        }

        // Administrator e-mail
        $arrTokens['admin_email'] = $GLOBALS['TL_ADMIN_EMAIL'];

        // Upload fields
        $arrFileNames = [];

        foreach ($arrFiles as $file) {
            foreach ($this->isAssocArray($file) ? [$file] : $file as $upload) {
                if (!empty($upload['uploaded'])) {
                    $arrFileNames[] = $upload['name'];
                }
            }
        }

        $arrFileNames = array_unique($arrFileNames);

        $arrTokens['filenames'] = implode($delimiter, $arrFileNames);

        return $arrTokens;
    }

    /**
     * @param array<mixed> $arrTokens
     * @param array<mixed> $arrFiles
     */
    private function processBulkyItems(NotificationCenter $notificationCenter, array &$arrTokens, array $arrFiles): BulkyItemsStamp|null
    {
        $bulkyItemVouchers = [];

        foreach ($arrFiles as $key => $file) {
            $vouchers = [];

            foreach ($this->isAssocArray($file) ? [$file] : $file as $upload) {
                if (!\is_array($upload) || !isset($upload['tmp_name'])) {
                    throw new \InvalidArgumentException('$value must be an array normalized by the FileUploadNormalizer service.');
                }

                // Uploads that are not stored are gone when the opt-in link is clicked, so they cannot be attached
                if (!is_file($upload['tmp_name'])) {
                    continue;
                }

                $fileItem = FileItem::fromPath($upload['tmp_name'], $upload['name'], $upload['type'], $upload['size']);
                $vouchers[] = $notificationCenter->getBulkyItemStorage()->store($fileItem);
            }

            if ($vouchers) {
                // Comma separated, as the Notification Center does for multiple files
                $arrTokens['form_'.$key] = implode(',', $vouchers);

                array_push($bulkyItemVouchers, ...$vouchers);
            }
        }

        if (!empty($bulkyItemVouchers)) {
            return new BulkyItemsStamp($bulkyItemVouchers);
        }

        return null;
    }

    /**
     * @param array<mixed> $formConfig
     * @param array<mixed> $postData
     *
     * @return array<mixed>
     *
     * @throws Exception
     */
    private function getLeadData(Connection $db, array $formConfig, array $postData): array
    {
        $leadData = [];
        $fields = $this->getFormFields($db, (int) $formConfig['id'], (int) $formConfig['leadMain']);

        foreach ($fields as $field) {
            if (\array_key_exists($field['name'], $postData) && $postData[$field['name']]) {
                $leadData[$field['name']] = $postData[$field['name']];
            }
        }

        return $leadData;
    }

    /**
     * @return array<mixed>
     *
     * @throws Exception
     */
    private function getFormFields(Connection $db, int $formId, int $mainId): array
    {
        if ($mainId > 0) {
            return $db->fetchAllAssociative(
                <<<'SQL'
                        SELECT
                            main_field.*,
                            form_field.id AS field_id,
                            form_field.name AS postName
                        FROM tl_form_field form_field
                            LEFT JOIN tl_form_field main_field ON form_field.leadStore=main_field.id
                        WHERE
                            form_field.pid=?
                          AND main_field.pid=?
                          AND form_field.leadStore>0
                          AND main_field.leadStore='1'
                          AND form_field.invisible=''
                        ORDER BY main_field.sorting;
                    SQL,
                [$formId, $mainId],
            );
        }

        return $db->fetchAllAssociative(
            <<<'SQL'
                    SELECT
                        *,
                        id AS field_id,
                        name AS postName
                    FROM tl_form_field
                    WHERE pid=?
                      AND leadStore='1'
                      AND invisible=''
                    ORDER BY sorting
                SQL,
            [$formId],
        );
    }

    /**
     * @param array<mixed> $arr
     *
     * @return bool
     */
    private function isAssocArray(array $arr)
    {
        if ([] === $arr) {
            return false;
        }

        return array_keys($arr) !== range(0, \count($arr) - 1);
    }
}
