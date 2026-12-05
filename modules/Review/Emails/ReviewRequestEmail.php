<?php
namespace Modules\Review\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReviewRequestEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $serviceName;
    public $reviewUrl;
    public $reminder;

    public function __construct(string $serviceName, string $reviewUrl, bool $reminder = false)
    {
        $this->serviceName = $serviceName;
        $this->reviewUrl = $reviewUrl;
        $this->reminder = $reminder;
    }

    public function build()
    {
        return $this->subject(__($this->reminder ? 'A reminder to review :name' : 'How was your stay at :name?', ['name' => $this->serviceName]))
            ->view('Review::emails.request');
    }
}
