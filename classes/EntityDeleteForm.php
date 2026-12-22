<?php

namespace REDCapEntity;

use ExternalModules\ExternalModules;
use RCView;
use REDCapEntity\Entity;
use REDCapEntity\StatusMessageQueue;

class EntityDeleteForm extends Page {
    use EntityFormTrait;

    protected $entity;
    protected $entityTypeInfo;

    function __construct(Entity $entity) {
        $this->entity = $entity;
        $this->entityTypeInfo = $entity->getEntityTypeInfo();
    }

    protected function renderPageBody() {
        $return_url = isset($_GET['__return_url']) ? $this->getSafeReturnUrl($_GET['__return_url']) : null;

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (!$this->checkCsrfToken()) {
                if (!headers_sent()) {
                    http_response_code(403);
                }
                StatusMessageQueue::enqueue('Invalid or missing CSRF token.', 'error');
            }
            else {
                $label = empty($this->entityTypeInfo['label']) ? 'entity' : strtolower($this->entityTypeInfo['label']);

                if ($this->entity->delete()) {
                    StatusMessageQueue::enqueue('The ' . $label . ' has been deleted successfully.');

                    $url = $return_url !== null ? $return_url : APP_PATH_WEBROOT_PARENT;
                    redirect($url);
                }

                StatusMessageQueue::enqueue('There was an error while deleting the ' . $label . '.', 'error');
            }
        }

        $output = $this->getCsrfTokenInput() . RCView::button(['type' => 'submit', 'class' => 'btn btn-danger'], 'Delete');
        if ($return_url !== null) {
            $output = RCView::a(['class' => 'btn btn-default', 'href' => htmlspecialchars($return_url, ENT_QUOTES, 'UTF-8')], 'Return to list') . $output;
        }

        $output = RCView::div([], 'Are you sure do you want to proceed? This action cannot be undone.') .
                  RCView::div(['class' => 'text-right actions'], $output);

        echo RCView::form(['id' => 'entity-delete-form', 'method' => 'post'], $output);
    }

    function render($context, $title = null, $icon = 'blog_minus') {
        if (!$title) {
            $title = empty($this->entityTypeInfo['label']) ? 'entity' : $this->entityTypeInfo['label'];
            $title = 'Delete ' . $title . ' - ' . $this->entity->getLabel();
        }

        parent::render($context, $title, $icon);
    }
}
