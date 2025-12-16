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

$taskId = isset($_GET["task_id"]) ? (int)$_GET["task_id"] : 0;
if ($taskId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "task_id is required"]);
    die();
}


$HL_SUBMISSIONS_ID = 5; 
$HL_TASKS_ID       = 4; 


$hlTasks = HL\HighloadBlockTable::getById($HL_TASKS_ID)->fetch();
if (!$hlTasks) {
    http_response_code(500);
    echo json_encode(["error" => "Tasks HL block not found"]);
    die();
}
$tasksEntity = HL\HighloadBlockTable::compileEntity($hlTasks);
$TasksClass  = $tasksEntity->getDataClass();

$task = $TasksClass::getList([
    "select" => ["ID", "UF_COURSE_ID", "UF_TITLE"],
    "filter" => ["=ID" => $taskId],
])->fetch();

if (!$task) {
    http_response_code(404);
    echo json_encode(["error" => "Task not found"]);
    die();
}


$hlSub = HL\HighloadBlockTable::getById($HL_SUBMISSIONS_ID)->fetch();
if (!$hlSub) {
    http_response_code(500);
    echo json_encode(["error" => "Submissions HL block not found"]);
    die();
}
$subEntity = HL\HighloadBlockTable::compileEntity($hlSub);
$SubClass  = $subEntity->getDataClass();

$resSubs = $SubClass::getList([
    "select" => [
        "ID",
        "UF_USER_ID",
        "UF_TASK_ID",
        "UF_ANSWER_TEXT",
        "UF_FILE_PATH",
        "UF_LINK",
        "UF_SCORE",
        "UF_COMMENT",
        "UF_CREATED_AT",
        "UF_STATUS",
    ],
    "filter" => ["=UF_TASK_ID" => $taskId],
    "order"  => ["UF_CREATED_AT" => "DESC", "ID" => "DESC"],
]);

$submissions = [];
while ($row = $resSubs->fetch()) {
    $submissions[] = [
        "id"          => (int)$row["ID"],
        "student_id"  => (int)$row["UF_USER_ID"],
        "answer_text" => $row["UF_ANSWER_TEXT"],
        "file_path"   => $row["UF_FILE_PATH"],
        "link"        => $row["UF_LINK"],
        "score"       => $row["UF_SCORE"],
        "comment"     => $row["UF_COMMENT"],
        "created_at"  => $row["UF_CREATED_AT"],
        "status"      => $row["UF_STATUS"],
    ];
}

echo json_encode([
    "task"        => [
        "id"         => (int)$task["ID"],
        "course_id"  => (int)$task["UF_COURSE_ID"],
        "title"      => $task["UF_TITLE"],
    ],
    "submissions" => $submissions,
]);
