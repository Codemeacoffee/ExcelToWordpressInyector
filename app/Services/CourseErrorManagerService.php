<?php

namespace App\Services;

class CourseErrorManagerService
{
    protected array $errorRecipients = [];

    public function __construct(array $recipientsConfig)
    {
        foreach ($recipientsConfig as $recipient) {
            $this->errorRecipients[] = [
                'email' => $recipient['email'],
                'type' => $recipient['type'],
                'errors' => ''
            ];
        }
    }

    public function addError(string $errorText, $type = null): void
    {
        if (!is_string($type) || trim($type) === '') $type = 'GENERAL';

        foreach ($this->errorRecipients as &$recipient) {
            if (str_contains($type, $recipient['type'])) {
                $recipient['errors'] .= $errorText;
            }
        }
    }

    public function getRecipientsWithErrors(): array
    {
        return $this->errorRecipients;
    }
}
