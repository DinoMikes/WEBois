<?php

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;
use Bitrix\Main\Type\DateTime;

define("NO_KEEP_STATISTIC", true);
define("NO_AGENT_CHECK", true);
define("DisableEventsCheck", true);

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed, use POST"]);
    exit;
}


global $USER;
if (!$USER->IsAuthorized()) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

// 3. Модуль HL-блоков
if (!Loader::includeModule("highloadblock")) {
    http_response_code(500);
    echo json_encode(["error" => "Module highloadblock not loaded"]);
    exit;
}

$teacherId = (int)$USER->GetID();


$taskId = 0;
if (isset($_POST["task_id"])) {
    $taskId = (int)$_POST["task_id"];
} elseif (isset($_GET["task_id"])) {
    $taskId = (int)$_GET["task_id"];
}

if ($taskId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "task_id is required"]);
    exit;
}


$title       = isset($_POST["title"]) ? trim($_POST["title"]) : null;
$description = isset($_POST["description"]) ? trim($_POST["description"]) : null;
$type        = isset($_POST["type"]) ? trim($_POST["type"]) : null;
$maxScore    = isset($_POST["max_score"]) ? (int)$_POST["max_score"] : null;
$deadlineStr = isset($_POST["deadline"]) ? trim($_POST["deadline"]) : null;

$allowedTypes = ["text", "file", "link"];


$HL_TASKS_ID   = 3; 
$HL_COURSES_ID = 1; 

$hlTask   = HL\HighloadBlockTable::getById($HL_TASKS_ID)->fetch();
$hlCourse = HL\HighloadBlockTable::getById($HL_COURSES_ID)->fetch();

if (!$hlTask || !$hlCourse) {
    http_response_code(500);
    echo json_encode(["error" => "HL blocks not found"]);
    exit;
}

$taskEntity   = HL\HighloadBlockTable::compileEntity($hlTask);
$TaskData     = $taskEntity->getDataClass();

$courseEntity = HL\HighloadBlockTable::compileEntity($hlCourse);
$CourseData   = $courseEntity->getDataClass();


$task = $TaskData::getList([
    "select" => ["*"],
    "filter" => ["=ID" => $taskId],
    "limit"  => 1,
])->fetch();

if (!$task) {
    http_response_code(404);
    echo json_encode(["error" => "Task not found"]);
    exit;
}


$course = $CourseData::getList([
    "select" => ["*"], // без UF_TEACHER_ID, если его пока нет
    "filter" => ["=ID" => $task["UF_COURSE_ID"]],
    "limit"  => 1,
])->fetch();

if (!$course) {
    http_response_code(500);
    echo json_encode(["error" => "Course not found for this task"]);
    exit;
}





$fields = [];

if ($title !== null) {
    if ($title === "") {
        http_response_code(400);
        echo json_encode(["error" => "title cannot be empty"]);
        exit;
    }
    $fields["UF_TITLE"] = $title;
}

if ($description !== null) {
    $fields["UF_DESCRIPTION"] = $description;
}

if ($type !== null) {
    if (!in_array($type, $allowedTypes, true)) {
        http_response_code(400);
        echo json_encode(["error" => "type must be text, file or link"]);
        exit;
    }
    $fields["UF_TYPE"] = $type;
}

if ($maxScore !== null) {
    if ($maxScore <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "max_score must be > 0"]);
        exit;
    }
    $fields["UF_MAX_SCORE"] = $maxScore;
}

if ($deadlineStr !== null) {
    if ($deadlineStr === "") {
        $fields["UF_DEADLINE"] = null;
    } else {
        try {
            $fields["UF_DEADLINE"] = new DateTime($deadlineStr, "Y-m-d H:i:s");
        } catch (\Exception $e) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid deadline format, use Y-m-d H:i:s"]);
            exit;
        }
    }
}

if (empty($fields)) {
    http_response_code(400);
    echo json_encode(["error" => "Nothing to update"]);
    exit;
}


$result = $TaskData::update($taskId, $fields);

if (!$result->isSuccess()) {
    http_response_code(500);
    echo json_encode([
        "error"   => "Failed to update task",
        "details" => $result->getErrorMessages(),
    ]);
    exit;
}


echo json_encode([
    "success" => true,
    "task_id" => $taskId,
    "fields"  => $fields,
]);
