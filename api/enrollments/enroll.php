<?php


require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use Bitrix\Main\Context;
use Bitrix\Highloadblock as HL;

header('Content-Type: application/json; charset=utf-8');


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Use POST']);
    exit;
}


if (!Loader::includeModule('main') || !Loader::includeModule('highloadblock')) {
    http_response_code(500);
    echo json_encode(['error' => 'Required modules not loaded']);
    exit;
}


global $USER;
if (!$USER || !$USER->IsAuthorized()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}


$request  = Context::getCurrent()->getRequest();
$courseId = (int)$request->getPost('course_id');
$studentId = (int)$request->getPost('user_id');   // выбранный учителем студент

if ($courseId <= 0 || $studentId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'course_id and user_id are required']);
    exit;
}


$HL_COURSES_ID    = 2; 
$HL_ENROLL_ID     = 6; 

$UF_ENR_COURSE_ID = 'UF_COURSE_ID';
$UF_ENR_USER_ID   = 'UF_USER_ID';
$UF_ENR_DATE      = 'UF_ENROLLED_AT';
$UF_ENR_PROGRESS  = 'UF_PROGRESS';
$UF_ENR_STATUS    = 'UF_STATUS';




$hlCourse = HL\HighloadBlockTable::getById($HL_COURSES_ID)->fetch();
if (!$hlCourse) {
    http_response_code(500);
    echo json_encode(['error' => 'Courses HL block not found']);
    exit;
}

$courseEntity    = HL\HighloadBlockTable::compileEntity($hlCourse);
$CourseDataClass = $courseEntity->getDataClass();

$course = $CourseDataClass::getList([
    'select' => ['ID'],
    'filter' => ['=ID' => $courseId],
    'limit'  => 1,
])->fetch();

if (!$course) {
    http_response_code(404);
    echo json_encode(['error' => 'Course not found']);
    exit;
}



$hlEnroll = HL\HighloadBlockTable::getById($HL_ENROLL_ID)->fetch();
if (!$hlEnroll) {
    http_response_code(500);
    echo json_encode(['error' => 'Enrollments HL block not found']);
    exit;
}

$enrollEntity    = HL\HighloadBlockTable::compileEntity($hlEnroll);
$EnrollDataClass = $enrollEntity->getDataClass();



$exists = $EnrollDataClass::getList([
    'select' => ['ID'],
    'filter' => [
        '=' . $UF_ENR_COURSE_ID => $courseId,
        '=' . $UF_ENR_USER_ID   => $studentId,
    ],
    'limit' => 1,
])->fetch();

if ($exists) {
    echo json_encode([
        'success'       => true,
        'enrollment_id' => (int)$exists['ID'],
        'message'       => 'Student already enrolled to this course',
    ]);
    exit;
}



$result = $EnrollDataClass::add([
    $UF_ENR_COURSE_ID => $courseId,
    $UF_ENR_USER_ID   => $studentId,
    $UF_ENR_DATE      => new \Bitrix\Main\Type\DateTime(),
    $UF_ENR_PROGRESS  => 0,
    $UF_ENR_STATUS    => 'enrolled',
]);

if (!$result->isSuccess()) {
    http_response_code(500);
    echo json_encode([
        'error'   => 'Failed to enroll student',
        'details' => $result->getErrorMessages(),
    ]);
    exit;
}

echo json_encode([
    'success'       => true,
    'enrollment_id' => (int)$result->getId(),
    'message'       => 'Student enrolled successfully',
]);
