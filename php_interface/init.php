<?php
use Bitrix\Main\Loader;

Loader::includeModule('dev.site');

AddEventHandler("iblock", "OnAfterIBlockElementAdd", ["\\Dev\\Site\\Handlers\\Iblock", "addLog"]);
AddEventHandler("iblock", "OnAfterIBlockElementUpdate", ["\\Dev\\Site\\Handlers\\Iblock", "addLog"]);