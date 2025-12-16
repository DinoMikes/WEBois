<?php
header('Content-Type: application/json; charset=utf-8');

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Loader;

global $USER;

if (!Loader::includeModule('main')) {
    echo json_encode([
        'status'  => 'error',
        'message' => 'Main module not loaded',
    ], JSON_UNESCAPED_UNICODE);
    die();
}

// Если не авторизован — гость
if (!$USER || !$USER->IsAuthorized()) {
    echo json_encode([
        'status' => 'guest',
        'user'   => null,
    ], JSON_UNESCAPED_UNICODE);
    die();
}

$userId = (int)$USER->GetID();
$name   = $USER->GetFullName();
$email  = $USER->GetEmail();
$groups = $USER->GetUserGroupArray();


$role = 'student'; 

if (in_array(6, $groups, true)) {          
    $role = 'teacher';
} elseif (in_array(7, $groups, true)) {   
    $role = 'student';
}

echo json_encode([
    'status' => 'ok',
    'user'   => [
        'id'    => $userId,
        'name'  => $name,
        'email' => $email,
        'role'  => $role,
    ],
], JSON_UNESCAPED_UNICODE);
