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
    if (!defined('USERID') || empty(USERID) || USERID === '[survey respondent]' || !defined('PROJECT_ID')) {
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

    // Project-owned types are scoped to PROJECT_ID below.
    // Non-project-scoped types fail closed unless they explicitly opt in via
    // public static canReferenceInProject($project_id, $user_id, $info) returning true,
    // or 'shared_reference' => true on the entity type definition.
    if (empty($info['special_keys']['project'])) {
        $allowed = false;
        $entity_class = (!empty($info['class']) && is_string($info['class'])) ? $info['class'] : '';
        if ($entity_class !== '' && class_exists($entity_class) && method_exists($entity_class, 'canReferenceInProject')) {
            $ref = new \ReflectionMethod($entity_class, 'canReferenceInProject');
            if ($ref->isPublic() && $ref->isStatic()) {
                $allowed = ($entity_class::canReferenceInProject(PROJECT_ID, USERID, $info) === true);
            }
        } elseif (($info['shared_reference'] ?? false) === true) {
            $allowed = true;
        }
        if (!$allowed) {
            http_response_code(403);
            echo json_encode(['results' => [], 'more' => false]);
            exit;
        }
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
