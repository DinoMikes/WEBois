<?php
header('Content-Type: application/json; charset=utf-8');

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

if (!\Bitrix\Main\Loader::includeModule('highloadblock')) {
    echo json_encode(['error' => 'Module highloadblock not installed']);
    die();
}

use Bitrix\Highloadblock as HL;


$HL_SUBMISSIONS_ID = 5;


$taskId = isset($_GET['task_id']) ? (int)$_GET['task_id'] : 0;
if ($taskId <= 0) {
    echo json_encode(['error' => 'task_id is required'], JSON_UNESCAPED_UNICODE);
    die();
}


function getDataClass($hlblockId) {
    $hlblock = HL\HighloadBlockTable::getById($hlblockId)->fetch();
    if (!$hlblock) {
        return null;
    }
    $entity = HL\HighloadBlockTable::compileEntity($hlblock);
    return $entity->getDataClass();
}


$subClass = getDataClass($HL_SUBMISSIONS_ID);
if (!$subClass) {
    echo json_encode(['error' => 'Submissions HL-block not found'], JSON_UNESCAPED_UNICODE);
    die();
}


$rs = $subClass::getList([
    'select' => [
        'ID',
        'UF_USER_ID',
        'UF_ANSWER_TEXT',
        'UF_LINK',
        'UF_SCORE',
        'UF_STATUS',
        'UF_CREATED_AT'
    ],
    'filter' => ['=UF_TASK_ID' => $taskId],
    'order'  => ['UF_CREATED_AT' => 'desc', 'ID' => 'desc'],
]);

$list = [];
while ($row = $rs->fetch()) {
    $list[] = [
        'id'         => (int)$row['ID'],
        'user_id'    => (int)$row['UF_USER_ID'],
        'answer'     => $row['UF_ANSWER_TEXT'],
        'link'       => $row['UF_LINK'],
        'score'      => (int)$row['UF_SCORE'],
        'status'     => $row['UF_STATUS'],
        'created_at' => $row['UF_CREATED_AT'],
    ];
}


echo json_encode($list, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
