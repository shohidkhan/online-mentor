<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    protected $ugcCreator;
    protected $company;
    protected $ugcFee;
    public function __construct($ugcCreator,$company,$ugcFee)
    {
        $this->ugcCreator = $ugcCreator;
        $this->company = $company;
        $this->ugcFee = $ugcFee;
    }


    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->line('The introduction to the notification.')
                    ->action('Notification Action', url('/'))
                    ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Payment Received',
            'message' => "You have received a payment of \${$this->ugcFee} from {$this->company->user->company_name}.",
            'amount' => $this->ugcFee,
        ];
    }
}
