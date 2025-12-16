7<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed, use POST"]);
    die();
}

if (!Loader::includeModule("main")) {
    http_response_code(500);
    echo json_encode(["error" => "Main module not loaded"]);
    die();
}

global $USER;


if ($USER->IsAuthorized()) {
    echo json_encode(getUserInfoWithRole($USER));
    die();
}


$login    = isset($_POST['login']) ? trim($_POST['login']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

if ($login === '' || $password === '') {
    http_response_code(400);
    echo json_encode(["error" => "login and password are required"]);
    die();
}


if ($USER->IsAuthorized()) {
    $USER->Logout();
}


$arAuthResult = $USER->Login($login, $password, "Y"); // "Y" – запомнить сессию

if (is_array($arAuthResult) && $arAuthResult["TYPE"] === "ERROR") {
    http_response_code(401);
    echo json_encode(["error" => "Invalid login or password"]);
    die();
}


global $USER;

if (!$USER->IsAuthorized()) {
    http_response_code(401);
    echo json_encode(["error" => "Auth failed"]);
    die();
}


echo json_encode(getUserInfoWithRole($USER));


function getUserInfoWithRole(\CUser $USER): array
{
    $userId = (int)$USER->GetID();


    $groups = $USER->GetUserGroupArray(); 


    $studentGroupId  = 7;  
    $teacherGroupId  = 6;  

    $role = "student"; 
    if (in_array($teacherGroupId, $groups)) {
        $role = "teacher";
    } elseif (in_array($studentGroupId, $groups)) {
        $role = "student";
    }


    $rsUser = \CUser::GetByID($userId);
    $arUser = $rsUser->Fetch();

    return [
        "success" => true,
        "user" => [
            "id"        => $userId,
            "login"     => $arUser["LOGIN"],
            "full_name" => trim($arUser["NAME"] . " " . $arUser["LAST_NAME"]),
            "email"     => $arUser["EMAIL"],
            "role"      => $role,
            "groups"    => $groups,
        ],
    ];
}
