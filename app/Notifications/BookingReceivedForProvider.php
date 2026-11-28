<?php

namespace App\Notifications;

use App\Actions\Bookings\BookingResult;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Info an den Anbieter (Kontakt-E-Mail aus den Einstellungen).
 */
class BookingReceivedForProvider extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BookingResult $result, public User $customer)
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
        /** @var Booking $first */
        $first = $this->result->confirmed[0] ?? $this->result->waitlisted[0];
        $date = $first->courseDate;

        $mail = (new MailMessage)
            ->subject(__('mail.provider.subject', ['course' => $date->course->title]))
            ->line(__('mail.provider.line', ['course' => $date->course->title, 'date' => $date->starts_on->isoFormat(__('formats.date'))]))
            ->line(__('mail.customer', ['details' => $this->customer->name.' · '.$this->customer->email.($this->customer->phone ? ' · '.$this->customer->phone : '')]));

        foreach ([...$this->result->confirmed, ...$this->result->waitlisted] as $booking) {
            $mail->line('• '.$booking->participant->full_name.' – '.$booking->status->label()
                .($booking->waitlist_position ? ' '.__('mail.provider.position', ['position' => $booking->waitlist_position]) : ''));
        }

        return $mail;
    }
}
