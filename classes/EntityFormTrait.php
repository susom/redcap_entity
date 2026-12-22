<?php

namespace REDCapEntity;

trait EntityFormTrait {

    protected function checkPermissions($context) {
        $is_super_user = defined('SUPER_USER') && SUPER_USER;

        if (
            $context !== 'project' ||
            !defined('PROJECT_ID') ||
            empty($this->entityTypeInfo['special_keys']['project'])
        ) {
            return $is_super_user;
        }

        if (!$is_super_user) {
            global $user_rights;
            if (empty($user_rights['design'])) {
                return false;
            }
        }

        if ($this->entity && $this->entity->getId()) {
            $project_key = $this->entityTypeInfo['special_keys']['project'];
            $data = $this->entity->getData();
            if (!array_key_exists($project_key, $data) || $data[$project_key] === null || $data[$project_key] === '') {
                return false;
            }
            return (int) $data[$project_key] === (int) PROJECT_ID;
        }

        return true;
    }
}
