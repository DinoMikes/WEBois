<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;
use Bitrix\Main\Entity;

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


$courseId = isset($_GET["course_id"]) ? (int)$_GET["course_id"] : 0;
if ($courseId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "course_id is required"]);
    die();
}


$HL_TASKS_ID = 4;

$hlblock = HL\HighloadBlockTable::getById($HL_TASKS_ID)->fetch();
$entity = HL\HighloadBlockTable::compileEntity($hlblock);
$TasksClass = $entity->getDataClass();

$result = $TasksClass::getList([
    "select" => [
        "ID",
        "UF_COURSE_ID",
        "UF_TITLE",
        "UF_DESCRIPTION",
        "UF_TASK_TYPE",
        "UF_MAX_SCORE",
        "UF_DEADLINE",
        "UF_SORT_ORDER"
    ],
    "filter" => ["=UF_COURSE_ID" => $courseId],
    "order"  => ["UF_SORT_ORDER" => "ASC", "ID" => "ASC"]
]);

$tasks = [];
while ($row = $result->fetch()) {
    $tasks[] = [
        "id"          => (int)$row["ID"],
        "course_id"   => (int)$row["UF_COURSE_ID"],
        "title"       => $row["UF_TITLE"],
        "description" => $row["UF_DESCRIPTION"],
        "task_type"   => $row["UF_TASK_TYPE"], // text / file / link
        "max_score"   => (int)$row["UF_MAX_SCORE"],
        "deadline"    => $row["UF_DEADLINE"],
        "sort_order"  => (int)$row["UF_SORT_ORDER"],
    ];
}

echo json_encode([
    "course_id" => $courseId,
    "tasks"     => $tasks,
]);
