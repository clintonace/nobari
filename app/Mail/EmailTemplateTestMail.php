<?php

namespace App\Mail;

use App\Support\Email\EmailTemplateKey;

/**
 * "Send me a test" in Admin → Email templates: the saved template with
 * example values, sent to the staff member who asked for it.
 */
class EmailTemplateTestMail extends TemplatedMail
{
    public function __construct(public EmailTemplateKey $key) {}

    public function templateKey(): EmailTemplateKey
    {
        return $this->key;
    }

    protected function placeholderValues(): array
    {
        return $this->key->sampleValues();
    }

    protected function buttonUrl(): ?string
    {
        return url('/');
    }
}
