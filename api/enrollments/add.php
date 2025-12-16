<?php
header('Content-Type: application/json; charset=utf-8');

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

if (!\Bitrix\Main\Loader::includeModule('highloadblock')) {
    echo json_encode(['error' => 'Module highloadblock not installed']);
    die();
}

use Bitrix\Highloadblock as HL;
use Bitrix\Main\Entity;


$HL_COURSES_ID     = 2;  
$HL_ENROLLMENTS_ID = 6;  


$courseId = isset($_REQUEST['course_id']) ? (int)$_REQUEST['course_id'] : 0;
$userId   = isset($_REQUEST['user_id'])   ? (int)$_REQUEST['user_id']   : 0;



if ($courseId <= 0 || $userId <= 0) {
    echo json_encode(['error' => 'course_id and user_id are required'], JSON_UNESCAPED_UNICODE);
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


$coursesClass = getDataClass($HL_COURSES_ID);
if (!$coursesClass) {
    echo json_encode(['error' => 'Courses HL-block not found'], JSON_UNESCAPED_UNICODE);
    die();
}

$course = $coursesClass::getList([
    'select' => ['ID'],
    'filter' => ['=ID' => $courseId],
])->fetch();

if (!$course) {
    echo json_encode(['error' => 'Course not found'], JSON_UNESCAPED_UNICODE);
    die();
}


$enrollClass = getDataClass($HL_ENROLLMENTS_ID);
if (!$enrollClass) {
    echo json_encode(['error' => 'Enrollments HL-block not found'], JSON_UNESCAPED_UNICODE);
    die();
}

$exists = $enrollClass::getList([
    'select' => ['ID'],
    'filter' => [
        '=UF_COURSE_ID' => $courseId,
        '=UF_USER_ID'   => $userId,
    ],
])->fetch();

if ($exists) {
    echo json_encode(['status' => 'already_enrolled'], JSON_UNESCAPED_UNICODE);
    die();
}


$data = [
    'UF_COURSE_ID'  => $courseId,
    'UF_USER_ID'    => $userId,
    'UF_ENROLLED_AT'=> new \Bitrix\Main\Type\DateTime(),
    'UF_PROGRESS'   => 0,
    'UF_STATUS'     => 'active',
];

$result = $enrollClass::add($data);

if ($result->isSuccess()) {
    echo json_encode([
        'status'        => 'ok',
        'enrollment_id' => $result->getId(),
    ], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode([
        'status' => 'error',
        'errors' => $result->getErrorMessages(),
    ], JSON_UNESCAPED_UNICODE);
}
