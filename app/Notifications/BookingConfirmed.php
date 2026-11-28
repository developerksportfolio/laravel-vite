<?php

namespace App\Notifications;

use App\Actions\Bookings\BookingResult;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Support\BookingPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Bestätigung an den Kunden – mit Anmelde-PDF je bestätigter Buchung.
 */
class BookingConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BookingResult $result)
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
            ->subject(__('mail.confirmed.subject', ['course' => $date->course->title]))
            ->greeting(__('mail.hello'))
            ->line(__('mail.confirmed.line', ['course' => $date->course->title, 'date' => $date->starts_on->isoFormat(__('formats.date_weekday'))]));

        foreach ([...$this->result->confirmed, ...$this->result->waitlisted] as $booking) {
            $mail->line('• '.$booking->participant->full_name.': '.($booking->status === BookingStatus::Waitlist
                ? __('mail.confirmed.waitlist', ['position' => $booking->waitlist_position])
                : __('mail.confirmed.confirmed')));
        }

        foreach ($this->result->confirmed as $booking) {
            $mail->attachData(BookingPdf::render($booking), BookingPdf::filename($booking), ['mime' => 'application/pdf']);
        }

        return $mail->action(__('mail.my_bookings'), route('account'))
            ->line(__('mail.confirmed.cancel_hint'));
    }
}
