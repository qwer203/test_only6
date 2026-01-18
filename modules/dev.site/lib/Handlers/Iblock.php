<?php

namespace Dev\Site\Handlers;

use Bitrix\Main\Loader;

class Iblock
{
    private const LOG_IBLOCK_CODE = 'LOG';

    public static function addLog(&$arFields): void
    {
        if (isset($arFields['RESULT']) && !$arFields['RESULT']) {
            return;
        }

        if (!Loader::includeModule('iblock')) {
            return;
        }

        $srcIblockId  = (int)($arFields['IBLOCK_ID'] ?? 0);
        $srcElementId = (int)($arFields['ID'] ?? 0);
        if ($srcIblockId <= 0 || $srcElementId <= 0) {
            return;
        }

        $logIblock = \CIBlock::GetList([], ['=CODE' => self::LOG_IBLOCK_CODE])->Fetch();
        if (!$logIblock) {
            return;
        }
        $logIblockId = (int)$logIblock['ID'];

        if ($srcIblockId === $logIblockId) {
            return;
        }

        $srcIblock = \CIBlock::GetByID($srcIblockId)->Fetch();
        if (!$srcIblock) {
            return;
        }
        $srcIblockName = (string)$srcIblock['NAME'];
        $srcIblockCode = (string)$srcIblock['CODE'];

        $srcElement = \CIBlockElement::GetList(
            [],
            ['ID' => $srcElementId, 'IBLOCK_ID' => $srcIblockId],
            false,
            false,
            ['ID', 'IBLOCK_ID', 'NAME', 'IBLOCK_SECTION_ID', 'DATE_CREATE', 'TIMESTAMP_X']
        )->GetNext();

        if (!$srcElement) return;

        $srcElementName = (string)$srcElement['NAME'];
        $srcSectionId   = (int)($srcElement['IBLOCK_SECTION_ID'] ?? 0);

        $logSection = \CIBlockSection::GetList(
            [],
            ['IBLOCK_ID' => $logIblockId, '=CODE' => $srcIblockCode],
            false,
            ['ID', 'NAME', 'CODE']
        )->Fetch();

        if ($logSection) {
            $logSectionId = (int)$logSection['ID'];
        } else {
            $bs = new \CIBlockSection();
            $logSectionId = (int)$bs->Add([
                'IBLOCK_ID' => $logIblockId,
                'NAME'      => $srcIblockName,
                'CODE'      => $srcIblockCode,
                'ACTIVE'    => 'Y',
            ]);
            if ($logSectionId <= 0) return;
        }

        $sectionPathNames = [];
        if ($srcSectionId > 0) {
            $nav = \CIBlockSection::GetNavChain(false, $srcSectionId); // цепочка разделов [web:90]
            while ($s = $nav->GetNext()) {
                $sectionPathNames[] = (string)$s['NAME'];
            }
        }

        $previewText = implode(' -> ', array_filter(array_merge(
            [$srcIblockName],
            $sectionPathNames,
            [$srcElementName]
        ), 'strlen'));

        $dateActiveFrom = $srcElement['TIMESTAMP_X'] ?: $srcElement['DATE_CREATE'];

        $existingLog = \CIBlockElement::GetList(
            ['ID' => 'DESC'],
            [
                'IBLOCK_ID' => $logIblockId,
                'SECTION_ID' => $logSectionId,
                'NAME' => (string)$srcElementId,
            ],
            false,
            ['nTopCount' => 1],
            ['ID']
        )->Fetch();

        $logFields = [
            'IBLOCK_ID'         => $logIblockId,
            'IBLOCK_SECTION_ID' => $logSectionId,
            'NAME'              => (string)$srcElementId,
            'ACTIVE'            => 'Y',
            'DATE_ACTIVE_FROM'  => $dateActiveFrom,
            'PREVIEW_TEXT'      => $previewText,
            'PREVIEW_TEXT_TYPE' => 'text',
        ];

        $el = new \CIBlockElement();
        if ($existingLog) {
            $el->Update((int)$existingLog['ID'], $logFields);
        } else {
            $el->Add($logFields);
        }
    }

    public static function example()
    {
        global $DB;
        if (\Bitrix\Main\Loader::includeModule('iblock')) {
            $iblockId = \Only\Site\Helpers\IBlock::getIblockID('QUARRIES_SEARCH', 'SYSTEM');
            $format = $DB->DateFormatToPHP(\CLang::GetDateFormat('SHORT'));
            $rsLogs = \CIBlockElement::GetList(['TIMESTAMP_X' => 'ASC'], [
                'IBLOCK_ID' => $iblockId,
                '<TIMESTAMP_X' => date($format, strtotime('-1 months')),
            ], false, false, ['ID', 'IBLOCK_ID']);
            while ($arLog = $rsLogs->Fetch()) {
                \CIBlockElement::Delete($arLog['ID']);
            }
        }
        return '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';
    }
}
