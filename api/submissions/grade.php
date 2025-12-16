<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed, use POST"]);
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


$submissionId = isset($_POST["submission_id"]) ? (int)$_POST["submission_id"] : 0;
$score        = isset($_POST["score"]) ? (int)$_POST["score"] : null;
$comment      = isset($_POST["comment"]) ? trim($_POST["comment"]) : "";
$status       = isset($_POST["status"]) ? trim($_POST["status"]) : "checked"; // checked / returned

if ($submissionId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "submission_id is required"]);
    die();
}


$HL_SUBMISSIONS_ID = 5;

$hlSub = HL\HighloadBlockTable::getById($HL_SUBMISSIONS_ID)->fetch();
if (!$hlSub) {
    http_response_code(500);
    echo json_encode(["error" => "Submissions HL block not found"]);
    die();
}

$subEntity = HL\HighloadBlockTable::compileEntity($hlSub);
$SubClass  = $subEntity->getDataClass();

// Проверяем, что отправка существует
$submission = $SubClass::getList([
    "select" => ["ID", "UF_TASK_ID", "UF_USER_ID"],
    "filter" => ["=ID" => $submissionId],
])->fetch();

if (!$submission) {
    http_response_code(404);
    echo json_encode(["error" => "Submission not found"]);
    die();
}


$fields = [
    "UF_STATUS"  => $status,  
    "UF_COMMENT" => $comment,
];

if ($score !== null) {
    $fields["UF_SCORE"] = $score;
}

$updateResult = $SubClass::update($submissionId, $fields);

if (!$updateResult->isSuccess()) {
    http_response_code(500);
    echo json_encode([
        "error"   => "Failed to update submission",
        "details" => $updateResult->getErrorMessages(),
    ]);
    die();
}

echo json_encode([
    "success"       => true,
    "submission_id" => $submissionId,
    "updated"       => $fields,
]);
