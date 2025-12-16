<?php

header('Content-Type: application/json; charset=utf-8');


require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");


if (!\Bitrix\Main\Loader::includeModule('highloadblock')) {
    echo json_encode(['error' => 'Module highloadblock not installed']);
    die();
}

use Bitrix\Highloadblock as HL;
use Bitrix\Main\Entity;


$hlblockId = 2; 


$hlblock = HL\HighloadBlockTable::getById($hlblockId)->fetch();
$entity = HL\HighloadBlockTable::compileEntity($hlblock);
$dataClass = $entity->getDataClass();


$rsData = $dataClass::getList([
    'select' => ['ID', 'UF_NAME', 'UF_DESCRIPTION', 'UF_STATUS'],
    'order'  => ['ID' => 'asc'],
]);

$courses = [];
while ($item = $rsData->fetch()) {
    $courses[] = [
        'id'          => (int)$item['ID'],
        'name'        => $item['UF_NAME'],
        'description' => $item['UF_DESCRIPTION'],
        'status'      => $item['UF_STATUS'],
    ];
}


echo json_encode($courses, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
