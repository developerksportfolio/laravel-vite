<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Support\BookingPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaitlistPromoted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $date = $this->booking->courseDate;

        return (new MailMessage)
            ->subject(__('mail.promoted.subject', ['course' => $date->course->title]))
            ->greeting(__('mail.promoted.greeting'))
            ->line(__('mail.promoted.line', ['who' => $this->booking->participant->full_name, 'course' => $date->course->title, 'date' => $date->starts_on->isoFormat(__('formats.date_weekday'))]))
            ->attachData(BookingPdf::render($this->booking), BookingPdf::filename($this->booking), ['mime' => 'application/pdf'])
            ->action(__('mail.my_bookings'), route('account'))
            ->line(__('mail.promoted.cancel_hint'));
    }
}
