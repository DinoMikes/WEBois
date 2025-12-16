<?php

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\Context;

define("NO_KEEP_STATISTIC", true);
define("NO_AGENT_CHECK", true);
define("DisableEventsCheck", true);

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

header('Content-Type: application/json; charset=utf-8');

// --- только POST ---
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed, use POST"]);
    exit;
}

// --- Request + логирование ---
$request = Context::getCurrent()->getRequest();

file_put_contents(
    $_SERVER["DOCUMENT_ROOT"] . "/post_log.txt",
    date("Y-m-d H:i:s") . PHP_EOL .
    "POST: " . print_r($request->getPostList()->toArray(), true) . PHP_EOL .
    "QUERY: " . print_r($request->getQueryList()->toArray(), true) . PHP_EOL .
    "----------" . PHP_EOL,
    FILE_APPEND
);

// --- модули ---
if (!Loader::includeModule("highloadblock")) {
    http_response_code(500);
    echo json_encode(["error" => "Module highloadblock not loaded"]);
    exit;
}

// --- авторизация ---
global $USER;
if (!$USER || !$USER->IsAuthorized()) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$teacherId = (int)$USER->GetID();

// ===== IDs HL-блоков =====
// Courses: HLBLOCK_2
$HL_COURSES_ID = 2;
// Tasks: HLBLOCK_4
$HL_TASKS_ID   = 4;
// ==========================

// --- входные данные ---
$courseId    = (int)$request->getPost("course_id");
$title       = trim((string)$request->getPost("title"));
$description = trim((string)$request->getPost("description"));
$type        = trim((string)$request->getPost("type"));
$maxScore    = (int)$request->getPost("max_score");
$deadlineStr = trim((string)$request->getPost("deadline"));

// --- валидация ---

if ($courseId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "course_id is required"]);
    exit;
}

if ($title === "") {
    http_response_code(400);
    echo json_encode(["error" => "title is required"]);
    exit;
}

$allowedTypes = ["text", "file", "link"];
if ($type === "" || !in_array($type, $allowedTypes, true)) {
    http_response_code(400);
    echo json_encode(["error" => "type must be text, file or link"]);
    exit;
}

if ($maxScore <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "max_score must be > 0"]);
    exit;
}

// --- HL Courses ---

$hlCourse = HL\HighloadBlockTable::getById($HL_COURSES_ID)->fetch();
if (!$hlCourse) {
    http_response_code(500);
    echo json_encode(["error" => "Courses HL block not found"]);
    exit;
}

$courseEntity    = HL\HighloadBlockTable::compileEntity($hlCourse);
$CourseDataClass = $courseEntity->getDataClass();

// проверяем, что курс существует и принадлежит преподавателю
$course = $CourseDataClass::getList([
    "select" => ["ID", "UF_TEACHER_ID"],
    "filter" => ["=ID" => $courseId],
    "limit"  => 1,
])->fetch();

if (!$course) {
    http_response_code(404);
    echo json_encode(["error" => "Course not found"]);
    exit;
}

if ((int)$course["UF_TEACHER_ID"] !== $teacherId) {
    http_response_code(403);
    echo json_encode(["error" => "Course does not belong to this teacher"]);
    exit;
}

// --- дедлайн ---
$deadline = null;
if ($deadlineStr !== "") {
    try {
        $deadline = new DateTime($deadlineStr, "Y-m-d H:i:s");
    } catch (\Exception $e) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid deadline format, use Y-m-d H:i:s"]);
        exit;
    }
}

// --- HL Tasks ---

$hlTask = HL\HighloadBlockTable::getById($HL_TASKS_ID)->fetch();
if (!$hlTask) {
    http_response_code(500);
    echo json_encode(["error" => "Tasks HL block not found"]);
    exit;
}

$taskEntity    = HL\HighloadBlockTable::compileEntity($hlTask);
$TaskDataClass = $taskEntity->getDataClass();

$fields = [
    "UF_COURSE_ID"   => $courseId,
    "UF_TITLE"       => $title,
    "UF_DESCRIPTION" => $description,
    "UF_TASK_TYPE"   => $type,
    "UF_MAX_SCORE"   => $maxScore,
];

if ($deadline instanceof DateTime) {
    $fields["UF_DEADLINE"] = $deadline;
}

// --- создаём задание ---

$result = $TaskDataClass::add($fields);

if (!$result->isSuccess()) {
    http_response_code(500);
    echo json_encode([
        "error"   => "Failed to create task",
        "details" => $result->getErrorMessages(),
    ]);
    exit;
}

$fields["ID"] = (int)$result->getId();

echo json_encode([
    "success" => true,
    "task_id" => (int)$result->getId(),
    "task"    => $fields,
]);

