<?php
header('Content-Type: application/json; charset=utf-8');

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

if (!\Bitrix\Main\Loader::includeModule('highloadblock')) {
    echo json_encode(['error' => 'Module highloadblock not installed']);
    die();
}

use Bitrix\Highloadblock as HL;
use Bitrix\Main\Entity;


$HL_TASKS_ID       = 4;  // Tasks
$HL_SUBMISSIONS_ID = 5;  // Submissions


$taskId  = isset($_REQUEST['task_id'])  ? (int)$_REQUEST['task_id']  : 0;
$userId  = isset($_REQUEST['user_id'])  ? (int)$_REQUEST['user_id']  : 0;
$answer  = isset($_REQUEST['answer'])   ? trim($_REQUEST['answer'])  : '';
$link    = isset($_REQUEST['link'])     ? trim($_REQUEST['link'])    : '';
$file    = isset($_REQUEST['file'])     ? trim($_REQUEST['file'])    : '';



if ($taskId <= 0 || $userId <= 0) {
    echo json_encode(['error' => 'task_id and user_id are required'], JSON_UNESCAPED_UNICODE);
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


$taskClass = getDataClass($HL_TASKS_ID);
if (!$taskClass) {
    echo json_encode(['error' => 'Tasks HL-block not found'], JSON_UNESCAPED_UNICODE);
    die();
}

$task = $taskClass::getList([
    'select' => ['ID'],
    'filter' => ['=ID' => $taskId],
])->fetch();

if (!$task) {
    echo json_encode(['error' => 'Task not found'], JSON_UNESCAPED_UNICODE);
    die();
}


$subClass = getDataClass($HL_SUBMISSIONS_ID);
if (!$subClass) {
    echo json_encode(['error' => 'Submissions HL-block not found'], JSON_UNESCAPED_UNICODE);
    die();
}

$data = [
    'UF_TASK_ID'     => $taskId,
    'UF_USER_ID'     => $userId,
    'UF_ANSWER_TEXT' => $answer,
    'UF_FILE_PATH'   => $file,
    'UF_LINK'        => $link,
    'UF_SCORE'       => 0,
    'UF_COMMENT'     => '',
    'UF_CREATED_AT'  => new \Bitrix\Main\Type\DateTime(),
    'UF_STATUS'      => 'submitted',
];

$result = $subClass::add($data);

if ($result->isSuccess()) {
    echo json_encode([
        'status'        => 'ok',
        'submission_id' => $result->getId(),
    ], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode([
        'status' => 'error',
        'errors' => $result->getErrorMessages(),
    ], JSON_UNESCAPED_UNICODE);
}
