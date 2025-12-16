<?php
header('Content-Type: application/json; charset=utf-8');

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

ini_set('display_errors', 1);
error_reporting(E_ALL);

use Bitrix\Highloadblock as HL;

if (!\Bitrix\Main\Loader::includeModule('highloadblock')) {
    echo json_encode(['status' => 'error', 'message' => 'highloadblock module not loaded'], JSON_UNESCAPED_UNICODE);
    die();
}

global $USER;


$HL_COURSES_ID     = 2; 
$HL_ENROLLMENTS_ID = 6; 


$FIELD_STUDENT_ID  = 'UF_USER_ID';    
$FIELD_COURSE_ID   = 'UF_COURSE_ID'; 


function getDataClass($hlblockId) {
    $hlblock = HL\HighloadBlockTable::getById($hlblockId)->fetch();
    if (!$hlblock) {
        return null;
    }
    $entity = HL\HighloadBlockTable::compileEntity($hlblock);
    return $entity->getDataClass();
}


$userId = 0;

if (is_object($USER) && $USER->IsAuthorized()) {
    $userId = (int)$USER->GetID();
}


if (isset($_REQUEST['user_id']) && (int)$_REQUEST['user_id'] > 0) {
    $userId = (int)$_REQUEST['user_id'];
}

if ($userId <= 0) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'user not authorized or user_id not provided'
    ], JSON_UNESCAPED_UNICODE);
    die();
}


$enrollClass = getDataClass($HL_ENROLLMENTS_ID);
if (!$enrollClass) {
    echo json_encode(['status' => 'error', 'message' => 'Enrollments HL-block not found'], JSON_UNESCAPED_UNICODE);
    die();
}

$enrollments = [];
$courseIds   = [];

$rsEnroll = $enrollClass::getList([
    'select' => ['ID', $FIELD_COURSE_ID, 'UF_ENROLLED_AT', 'UF_STATUS'],
    'filter' => ['='.$FIELD_STUDENT_ID => $userId],
]);

while ($row = $rsEnroll->fetch()) {
    $cid = (int)$row[$FIELD_COURSE_ID];
    if ($cid <= 0) {
        continue;
    }

    $courseIds[] = $cid;
    $enrollments[$cid] = [
        'enrollment_id' => (int)$row['ID'],
        'status'        => $row['UF_STATUS'],
        'enrolled_at'   => $row['UF_ENROLLED_AT'],
    ];
}

if (empty($courseIds)) {
    echo json_encode([
        'status'  => 'ok',
        'user_id' => $userId,
        'courses' => []
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    die();
}


$coursesClass = getDataClass($HL_COURSES_ID);
if (!$coursesClass) {
    echo json_encode(['status' => 'error', 'message' => 'Courses HL-block not found'], JSON_UNESCAPED_UNICODE);
    die();
}

$courses = [];

$rsCourses = $coursesClass::getList([
    'select' => ['ID', 'UF_NAME', 'UF_DESCRIPTION', 'UF_STATUS', 'UF_TEACHER_ID'],
    'filter' => ['@ID' => array_unique($courseIds)],
]);

while ($row = $rsCourses->fetch()) {
    $cid = (int)$row['ID'];

    $courses[] = [
        'id'          => $cid,
        'name'        => $row['UF_NAME'],
        'description' => $row['UF_DESCRIPTION'],
        'status'      => $row['UF_STATUS'],
        'teacher_id'  => (int)$row['UF_TEACHER_ID'],
        'enrollment'  => $enrollments[$cid] ?? null,
    ];
}

echo json_encode([
    'status'  => 'ok',
    'user_id' => $userId,
    'courses' => $courses,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
