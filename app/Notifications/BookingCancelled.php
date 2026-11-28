<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking, public bool $forProvider = false)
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
        $who = $this->booking->participant->full_name;
        $when = $date->starts_on->isoFormat(__('formats.date'));

        if ($this->forProvider) {
            $user = $this->booking->participant->user;

            return (new MailMessage)
                ->subject(__('mail.cancelled.subject', ['course' => $date->course->title]))
                ->line(__('mail.cancelled.provider_line', ['course' => $date->course->title, 'date' => $when, 'who' => $who]))
                ->line(__('mail.customer', ['details' => $user->name.' · '.$user->email]));
        }

        return (new MailMessage)
            ->subject(__('mail.cancelled.subject', ['course' => $date->course->title]))
            ->line(__('mail.cancelled.line', ['who' => $who, 'course' => $date->course->title, 'date' => $when]))
            ->action(__('mail.more_courses'), route('courses.index'));
    }
}
