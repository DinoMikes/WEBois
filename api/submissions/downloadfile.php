<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;

if (!Loader::includeModule("main") || !Loader::includeModule("highloadblock")) {
    http_response_code(500);
    echo "Modules not loaded";
    die();
}

global $USER;
if (!$USER->IsAuthorized()) {
    http_response_code(401);
    echo "Unauthorized";
    die();
}

$submissionId = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($submissionId <= 0) {
    http_response_code(400);
    echo "id is required";
    die();
}

$HL_SUBMISSIONS_ID = 5;

$hlSub = HL\HighloadBlockTable::getById($HL_SUBMISSIONS_ID)->fetch();
if (!$hlSub) {
    http_response_code(500);
    echo "Submissions HL block not found";
    die();
}
$subEntity = HL\HighloadBlockTable::compileEntity($hlSub);
$SubClass  = $subEntity->getDataClass();

$submission = $SubClass::getList([
    "select" => ["ID", "UF_USER_ID", "UF_FILE_PATH"],
    "filter" => ["=ID" => $submissionId],
])->fetch();

if (!$submission || !$submission["UF_FILE_PATH"]) {
    http_response_code(404);
    echo "File not found";
    die();
}


$fileArray = \CFile::GetFileArray($submission["UF_FILE_PATH"]);
if (!$fileArray) {
    http_response_code(404);
    echo "File not found";
    die();
}

\CFile::ViewByUser($fileArray, [
    "force_download" => true,
]);
