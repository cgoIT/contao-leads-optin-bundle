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

namespace Cgoit\LeadsOptinBundle\Exporter;

use Contao\StringUtil;
use Symfony\Contracts\Translation\TranslatorInterface;
use Terminal42\LeadsBundle\Export\AbstractExporter;

trait ExporterTrait
{
    /**
     * @param array<mixed> $arrColumns
     *
     * @return array<mixed>
     */
    protected function addColumns(TranslatorInterface $translator, array $arrColumns): array
    {
        $arrOptinKeys = [
            [
                'id' => '_optin_token',
                'name' => $translator->trans('tl_lead_export.optin_token', [], 'contao_tl_lead_export'),
                'output' => AbstractExporter::OUTPUT_VALUE,
                'value' => static fn ($lead) => $lead['optin_token'],
                'label' => static fn ($lead) => '',
            ],
            [
                'id' => '_optin_tstamp',
                'name' => $translator->trans('tl_lead_export.optin_tstamp', [], 'contao_tl_lead_export'),
                'output' => AbstractExporter::OUTPUT_VALUE,
                'format' => 'datim',
                'value' => static fn ($lead) => $lead['optin_tstamp'] ?: '',
                'label' => static fn () => '',
            ],
            [
                'id' => '_optin_ip',
                'name' => $translator->trans('tl_lead_export.optin_ip', [], 'contao_tl_lead_export'),
                'output' => AbstractExporter::OUTPUT_VALUE,
                'value' => static fn ($lead) => $lead['optin_ip'],
                'label' => static fn () => '',
            ],
        ];

        $config = $this->getConfig();

        if (AbstractExporter::EXPORT_FIELDS !== $config['export']) {
            return $arrColumns;
        }

        $arrOptinKeys = array_column($arrOptinKeys, null, 'id');
        $columns = [];

        // The parent keeps the configured order but drops the opt-in fields it does not know
        foreach (StringUtil::deserialize($config['fields'], true) as $field) {
            if (isset($arrOptinKeys[$field['field']])) {
                $column = array_merge($field, $arrOptinKeys[$field['field']]);

                if (!empty($field['name'])) {
                    $column['name'] = $field['name'];
                }

                $columns[] = $column;
            } elseif (($arrColumns[0]['field'] ?? null) === $field['field']) {
                $columns[] = array_shift($arrColumns);
            }
        }

        return $columns;
    }

    protected function format(mixed $value, string $type): int|string
    {
        // Without a value the date formatters would output an arbitrary date; others, like "yesno", need it
        return '' === $value && \in_array($type, ['date', 'time', 'datim'], true) ? '' : parent::format($value, $type);
    }

    /**
     * @param array<mixed> $lead
     *
     * @return array<mixed>
     */
    protected function getTokens(array $lead): array
    {
        return array_merge(parent::getTokens($lead), [
            '_optin_token' => $lead['optin_token'],
            '_optin_tstamp' => $lead['optin_tstamp'],
            '_optin_ip' => $lead['optin_ip'],
        ]);
    }
}
