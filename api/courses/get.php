<?php
header('Content-Type: application/json; charset=utf-8');

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

if (!\Bitrix\Main\Loader::includeModule('highloadblock')) {
    echo json_encode(['error' => 'Module highloadblock not installed']);
    die();
}

use Bitrix\Highloadblock as HL;
use Bitrix\Main\Entity;


$HL_COURSES_ID = 2;   // Courses
$HL_LESSONS_ID = 3;   // Lessons
$HL_TASKS_ID   = 4;   // Tasks


$courseId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($courseId <= 0) {
    echo json_encode(['error' => 'course id is required'], JSON_UNESCAPED_UNICODE);
    die();
}


function getDataClass($hlblockId) {
    $hlblock = HL\HighloadBlockTable::getById($hlblockId)->fetch();
    if (!$hlblock) {
        return null;
    }
    $entity = HL\HighloadBlockTable::compileEntity($hlblock);
    return $entity->getDataClass();
}


$courseClass = getDataClass($HL_COURSES_ID);
if (!$courseClass) {
    echo json_encode(['error' => 'Courses HL-block not found'], JSON_UNESCAPED_UNICODE);
    die();
}

$course = $courseClass::getList([
    'select' => ['ID', 'UF_NAME', 'UF_DESCRIPTION', 'UF_STATUS'],
    'filter' => ['=ID' => $courseId],
])->fetch();

if (!$course) {
    echo json_encode(['error' => 'Course not found'], JSON_UNESCAPED_UNICODE);
    die();
}


$lessons = [];
$lessonsClass = getDataClass($HL_LESSONS_ID);

if ($lessonsClass) {
    $rsLessons = $lessonsClass::getList([
        'select' => ['ID', 'UF_TITLE', 'UF_FILE_PATH', 'UF_VIDEO_URL', 'UF_SORT_ORDER'],
        'filter' => ['=UF_COURSE_ID' => $courseId],
        'order'  => ['UF_SORT_ORDER' => 'asc', 'ID' => 'asc'],
    ]);

    while ($row = $rsLessons->fetch()) {
        $lessons[] = [
            'id'    => (int)$row['ID'],
            'title' => $row['UF_TITLE'],
            'file'  => $row['UF_FILE_PATH'],
            'video' => $row['UF_VIDEO_URL'],
            'sort'  => (int)$row['UF_SORT_ORDER'],
        ];
    }
}


$tasks = [];
$tasksClass = getDataClass($HL_TASKS_ID);

if ($tasksClass) {
    $rsTasks = $tasksClass::getList([
        'select' => [
            'ID',
            'UF_TITLE',
            'UF_DESCRIPTION',
            'UF_TASK_TYPE',
            'UF_MAX_SCORE',
            'UF_DEADLINE',
            'UF_SORT_ORDER'
        ],
        'filter' => ['=UF_COURSE_ID' => $courseId],
        'order'  => ['UF_SORT_ORDER' => 'asc', 'ID' => 'asc'],
    ]);

    while ($row = $rsTasks->fetch()) {
        $tasks[] = [
            'id'          => (int)$row['ID'],
            'title'       => $row['UF_TITLE'],
            'description' => $row['UF_DESCRIPTION'],
            'type'        => $row['UF_TASK_TYPE'],
            'max_score'   => (int)$row['UF_MAX_SCORE'],
            'deadline'    => $row['UF_DEADLINE'],
            'sort'        => (int)$row['UF_SORT_ORDER'],
        ];
    }
}


$result = [
    'id'          => (int)$course['ID'],
    'name'        => $course['UF_NAME'],
    'description' => $course['UF_DESCRIPTION'],
    'status'      => $course['UF_STATUS'],
    'lessons'     => $lessons,
    'tasks'       => $tasks,
];

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
