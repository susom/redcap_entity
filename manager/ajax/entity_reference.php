<?php

header('Content-type: application/json');

global $isAjax;

if (!$isAjax || empty($_GET['entity_type']) || !is_string($_GET['entity_type'])) {
    exit;
}

$factory = new \REDCapEntity\EntityFactory();
if (!$info = $factory->getEntityTypeInfo($_GET['entity_type'])) {
    exit;
}

$is_super_user = defined('SUPER_USER') && SUPER_USER;
if (!$is_super_user) {
    if (!defined('USERID') || empty(USERID) || !defined('PROJECT_ID') || empty($info['special_keys']['project'])) {
        http_response_code(403);
        echo json_encode(['results' => [], 'more' => false]);
        exit;
    }

    global $user_rights;
    $has_project_access = !empty($user_rights);
    if (!$has_project_access && class_exists('\REDCap') && method_exists('\REDCap', 'getUserRights')) {
        $rights = \REDCap::getUserRights(USERID);
        $has_project_access = !empty($rights[USERID]);
    }
    if (!$has_project_access) {
        http_response_code(403);
        echo json_encode(['results' => [], 'more' => false]);
        exit;
    }
}

$query = $factory->query($_GET['entity_type']);

if (!empty($_GET['term']) && is_string($_GET['term'])) {
    $term = '%' . $_GET['term'] . '%';
    $term_conditions = [['id', $term, 'LIKE']];

    if (!empty($info['special_keys']['label']) && preg_match('/^[a-zA-Z0-9_]+$/', $info['special_keys']['label']) === 1) {
        $key = $info['special_keys']['label'];
        $term_conditions[] = [$key, $term, 'LIKE'];
        $query->orderBy($key);
    }

    $query->conditionGroup($term_conditions, false);
}

if (defined('PROJECT_ID') && !empty($info['special_keys']['project'])) {
    $query->condition($info['special_keys']['project'], PROJECT_ID);
}

if (!$entities = $query->execute(true, true)) {
    echo json_encode(['results' => [], 'more' => false]);
    exit;
}

$results = [];
foreach ($entities as $id => $entity) {
    $results[] = ['id' => $id, 'text' => $entity->getLabel()];
}

echo json_encode(['results' => $results, 'more' => false]);
