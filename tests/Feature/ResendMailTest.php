<?php

namespace Tests\Feature;

use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ResendMailTest extends TestCase
{
    // The free host blocks normal email (SMTP), so the live site depends on
    // this. It fails if the resend/resend-php package is ever removed.
    public function test_email_can_go_through_resend(): void
    {
        config(['services.resend.key' => 'test']);

        $this->assertInstanceOf(ResendTransport::class, Mail::mailer('resend')->getSymfonyTransport());
    }
}
