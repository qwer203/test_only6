<?php

namespace Dev\Site\Agents;

use Bitrix\Main\Loader;

class Iblock
{
    private const LOG_IBLOCK_CODE = 'LOG';

    public static function clearOldLogs(): string
    {
        if (!Loader::includeModule('iblock')) {
            return '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';
        }

        $logIblock = \CIBlock::GetList([], ['=CODE' => self::LOG_IBLOCK_CODE])->Fetch();
        if (!$logIblock) {
            return '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';
        }
        $logIblockId = (int)$logIblock['ID'];

        $rs = \CIBlockElement::GetList(
            ['ID' => 'DESC'],
            ['IBLOCK_ID' => $logIblockId],
            false,
            false,
            ['ID']
        ); 

        $i = 0;
        while ($row = $rs->Fetch()) {
            $i++;
            if ($i <= 10) {
                continue;
            }
            \CIBlockElement::Delete((int)$row['ID']);
        }

        return '\\' . __CLASS__ . '::' . __FUNCTION__ . '();';
    }
}
