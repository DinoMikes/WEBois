<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Use POST"]);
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

$teacherId  = (int)$USER->GetID();
$courseId   = isset($_POST["course_id"]) ? (int)$_POST["course_id"] : 0;
$title      = isset($_POST["title"]) ? trim($_POST["title"]) : "";
$content    = isset($_POST["content"]) ? trim($_POST["content"]) : "";
$videoUrl   = isset($_POST["video_url"]) ? trim($_POST["video_url"]) : "";

if ($courseId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "course_id is required"]);
    die();
}
if ($title === "") {
    http_response_code(400);
    echo json_encode(["error" => "title is required"]);
    die();
}


$HL_LESSONS_ID = 3;

$hlblock = HL\HighloadBlockTable::getById($HL_LESSONS_ID)->fetch();
$entity  = HL\HighloadBlockTable::compileEntity($hlblock);
$Lessons = $entity->getDataClass();


$result = $Lessons::add([
    "UF_COURSE_ID"  => $courseId,
    "UF_TEACHER_ID" => $teacherId,
    "UF_TITLE"      => $title,
    "UF_CONTENT"    => $content,
    "UF_VIDEO_URL"  => $videoUrl,
]);

if (!$result->isSuccess()) {
    http_response_code(500);
    echo json_encode([
        "error"   => "Failed to create lesson",
        "details" => $result->getErrorMessages(),
    ]);
    die();
}

echo json_encode([
    "success"   => true,
    "lesson_id" => (int)$result->getId(),
]);
