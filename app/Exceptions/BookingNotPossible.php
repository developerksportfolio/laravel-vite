<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Buchung ist grundsätzlich nicht möglich (Termin nicht buchbar, ungültige Teilnehmer …).
 */
final class BookingNotPossible extends RuntimeException {}
