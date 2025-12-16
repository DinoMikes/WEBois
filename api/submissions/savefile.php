<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;
use Bitrix\Main\Type\DateTime;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed, use POST"]);
    die();
}

if (!Loader::includeModule("main") || !Loader::includeModule("highloadblock") || !Loader::includeModule("fileman")) {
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


$taskId = isset($_POST["task_id"]) ? (int)$_POST["task_id"] : 0;
if ($taskId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "task_id is required"]);
    die();
}


if (empty($_FILES["file"]["name"])) {
    http_response_code(400);
    echo json_encode(["error" => "file is required"]);
    die();
}


$allowedExt = ["pdf","doc","docx","png","jpg","jpeg","zip","rar"];
$fileName   = $_FILES["file"]["name"];
$fileSize   = (int)$_FILES["file"]["size"];
$tmpName    = $_FILES["file"]["tmp_name"];

$ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

if (!in_array($ext, $allowedExt)) {
    http_response_code(400);
    echo json_encode(["error" => "file type not allowed"]);
    die();
}


$maxSize = 20 * 1024 * 1024;
if ($fileSize > $maxSize) {
    http_response_code(400);
    echo json_encode(["error" => "file too large"]);
    die();
}


$fid = \CFile::SaveFile([
    "name"     => $fileName,
    "size"     => $fileSize,
    "tmp_name" => $tmpName,
    "type"     => $_FILES["file"]["type"],
    "MODULE_ID"=> "main",
], "lms_submissions");

if (!$fid) {
    http_response_code(500);
    echo json_encode(["error" => "Failed to save file"]);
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

$addResult = $SubClass::add([
    "UF_TASK_ID"     => $taskId,
    "UF_USER_ID"     => $studentId,
    "UF_FILE_PATH"   => $fid,           // храним ID файла
    "UF_STATUS"      => "submitted",
    "UF_CREATED_AT"  => new DateTime(),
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
    "file_id"       => $fid,
]);
