<?php

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;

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


if (!Loader::includeModule("highloadblock")) {
    http_response_code(500);
    echo json_encode(["error" => "Module highloadblock not loaded"]);
    exit;
}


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


$courseId = (int)$task["UF_COURSE_ID"];

$course = $CourseData::getList([
    "select" => ["*"],
    "filter" => ["=ID" => $courseId],
    "limit"  => 1,
])->fetch();

if (!$course) {
    http_response_code(500);
    echo json_encode(["error" => "Course not found for this task"]);
    exit;
}


$fieldsMap = $taskEntity->getFields();
$hasSoftDelete = isset($fieldsMap["UF_IS_DELETED"]);

if ($hasSoftDelete) {
    $result = $TaskData::update($taskId, [
        "UF_IS_DELETED" => true,
    ]);
} else {

    $result = $TaskData::delete($taskId);
}

if (!$result->isSuccess()) {
    http_response_code(500);
    echo json_encode([
        "error"   => "Failed to delete task",
        "details" => $result->getErrorMessages(),
    ]);
    exit;
}


echo json_encode([
    "success"       => true,
    "task_id"       => $taskId,
    "soft_deleted"  => $hasSoftDelete,
]);
