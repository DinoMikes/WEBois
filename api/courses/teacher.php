<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed, use GET"]);
    die();
}

if (!Loader::includeModule("main") || !Loader::includeModule("highloadblock")) {
    http_response_code(500);
    echo json_encode(["error" => "Required modules not loaded"]);
    die();
}

global $USER;
if (!$USER->IsAuthorized()) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    die();
}


$teacherGroupId = 6; 
if (!in_array($teacherGroupId, $USER->GetUserGroupArray())) {
    http_response_code(403);
    echo json_encode(["error" => "Forbidden, teacher only"]);
    die();
}

$teacherId = (int)$USER->GetID();


$HL_COURSES_ID = 2; 

$hlCourses = HL\HighloadBlockTable::getById($HL_COURSES_ID)->fetch();
if (!$hlCourses) {
    http_response_code(500);
    echo json_encode(["error" => "Courses HL block not found"]);
    die();
}

$coursesEntity = HL\HighloadBlockTable::compileEntity($hlCourses);
$CoursesClass  = $coursesEntity->getDataClass();

$resCourses = $CoursesClass::getList([
    "select" => [
        "ID",
        "UF_NAME",
        "UF_DESCRIPTION",
        "UF_TEACHER_ID",
        "UF_CREATED_AT",
        "UF_STATUS",
    ],
    "filter" => ["=UF_TEACHER_ID" => $teacherId],
    "order"  => ["ID" => "ASC"],
]);

$courses = [];
while ($row = $resCourses->fetch()) {
    $courses[] = [
        "id"          => (int)$row["ID"],
        "name"        => $row["UF_NAME"],
        "description" => $row["UF_DESCRIPTION"],
        "teacher_id"  => (int)$row["UF_TEACHER_ID"],
        "created_at"  => $row["UF_CREATED_AT"],
        "status"      => $row["UF_STATUS"],
    ];
}

echo json_encode([
    "teacher_id" => $teacherId,
    "courses"    => $courses,
]);
