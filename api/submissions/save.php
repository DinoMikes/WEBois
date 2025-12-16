<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;
use Bitrix\Main\Entity;
use Bitrix\Main\Type\DateTime;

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

$studentId = (int)$USER->GetID();


$taskId         = isset($_POST["task_id"]) ? (int)$_POST["task_id"] : 0;
$answerText     = isset($_POST["answer_text"]) ? trim($_POST["answer_text"]) : "";
$submissionLink = isset($_POST["submission_link"]) ? trim($_POST["submission_link"]) : "";

if ($taskId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "task_id is required"]);
    die();
}

if ($answerText === "" && $submissionLink === "") {
    http_response_code(400);
    echo json_encode(["error" => "answer_text or submission_link is required"]);
    die();
}


$HL_SUBMISSIONS_ID = 5;

$hlblock = HL\HighloadBlockTable::getById($HL_SUBMISSIONS_ID)->fetch();
$entity = HL\HighloadBlockTable::compileEntity($hlblock);
$SubmissionsClass = $entity->getDataClass();


$addResult = $SubmissionsClass::add([
    "UF_TASK_ID"        => $taskId,
    "UF_STUDENT_ID"     => $studentId,
    "UF_ANSWER_TEXT"    => $answerText,
    "UF_SUBMISSION_LINK"=> $submissionLink,
    "UF_STATUS"         => "submitted",
    "UF_SUBMITTED_AT"   => new DateTime(),
]);

if (!$addResult->isSuccess()) {
    http_response_code(500);
    echo json_encode([
        "error"   => "Failed to save submission",
        "details" => $addResult->getErrorMessages(),
    ]);
    die();
}

echo json_encode([
    "success"       => true,
    "submission_id" => (int)$addResult->getId(),
]);
