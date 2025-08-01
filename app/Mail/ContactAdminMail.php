<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $subjectLine;
    public $messageBody;

    public function __construct($user, $subjectLine, $messageBody)
    {
        $this->user = $user;
        $this->subjectLine = $subjectLine;
        $this->messageBody = $messageBody;
    }

    public function build()
    {
        return $this->from($this->user->email, $this->user->name)
                    ->subject($this->subjectLine)
                    ->view('email.contact_admin');
    }
}

