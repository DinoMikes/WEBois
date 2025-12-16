<?php

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;

header('Content-Type: application/json; charset=utf-8');


if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["error" => "Use GET"]);
    die();
}


if (!Loader::includeModule("main") || !Loader::includeModule("highloadblock")) {
    http_response_code(500);
    echo json_encode(["error" => "Required modules not loaded"]);
    die();
}


global $USER;
if (!$USER || !$USER->IsAuthorized()) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    die();
}


$lessonId = isset($_GET["lesson_id"]) ? (int)$_GET["lesson_id"] : 0;
if ($lessonId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "lesson_id is required"]);
    die();
}


$HL_LESSONS_ID = 3;

$hlblock = HL\HighloadBlockTable::getById($HL_LESSONS_ID)->fetch();
if (!$hlblock) {
    http_response_code(500);
    echo json_encode(["error" => "Lessons HL block not found"]);
    die();
}

$entity  = HL\HighloadBlockTable::compileEntity($hlblock);
$Lessons = $entity->getDataClass();


$lesson = $Lessons::getList([
    "select" => ["ID", "UF_COURSE_ID", "UF_TITLE", "UF_VIDEO_URL"],
    "filter" => ["=ID" => $lessonId],
    "limit"  => 1,
])->fetch();

if (!$lesson) {
    http_response_code(404);
    echo json_encode(["error" => "Lesson not found"]);
    die();
}


echo json_encode([
    "success" => true,
    "lesson"  => $lesson,
]);
