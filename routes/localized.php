<?php

// Alle Routen mit Sprache: wird von routes/web.php je Sprache (Präfix /de, /en, /sq) eingebunden.
// Pfade stehen auf Deutsch und werden über L::path()/L::segment() übersetzt (lang/*/routes.php).

use App\Http\Controllers\Account\BookingController as AccountBookingController;
use App\Http\Controllers\Account\DeleteAccountController;
use App\Http\Controllers\Account\ParticipantController;
use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\VoucherController as AccountVoucherController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\BookingExportController;
use App\Http\Controllers\Admin\BookingPaymentController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\CourseDateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DateParticipantController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\GalleryItemController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\NewsletterController as AdminNewsletterController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\ParticipantImportController;
use App\Http\Controllers\Admin\PayoutController;
use App\Http\Controllers\Admin\PayrollBillingController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\PersonController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SportController;
use App\Http\Controllers\Admin\SubscriberController;
use App\Http\Controllers\Admin\TrainerController;
use App\Http\Controllers\Admin\UploadController as AdminUploadController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\Admin\VoucherTemplateController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\Trainer\BankController as TrainerBankController;
use App\Http\Controllers\Trainer\BillingController as TrainerBillingController;
use App\Http\Controllers\Trainer\DateController as TrainerDateController;
use App\Http\Controllers\VoucherController;
use App\Routing\LocalizedRoutes as L;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\ConfirmablePasswordController;
use Laravel\Fortify\Http\Controllers\ConfirmedPasswordStatusController;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController;
use Laravel\Fortify\Http\Controllers\EmailVerificationPromptController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;

Route::get(L::path('/'), HomeController::class)->name('home');

Route::get(L::path('/kurse'), [CourseController::class, 'index'])->name('courses.index');
Route::get(L::path('/kurse/{course:slug}'), [CourseController::class, 'show'])->name('courses.show');
foreach (['news' => 'news', 'events' => 'event', 'jobs' => 'job'] as $prefix => $type) {
    Route::get(L::path("/$prefix"), [PostController::class, 'index'])->defaults('type', $type)->name("$prefix.index");
    Route::get(L::path("/$prefix/{slug}"), [PostController::class, 'show'])->defaults('type', $type)->name("$prefix.show");
}

Route::get(L::path('/newsletter'), [NewsletterController::class, 'show'])->name('newsletter.show');
Route::post(L::path('/newsletter'), [NewsletterController::class, 'subscribe'])->middleware('throttle:6,1')->name('newsletter.subscribe');
Route::get(L::path('/newsletter/bestaetigen/{token}'), [NewsletterController::class, 'confirmForm'])->name('newsletter.confirm');
Route::post(L::path('/newsletter/bestaetigen/{token}'), [NewsletterController::class, 'confirm'])->middleware('throttle:20,1')->name('newsletter.confirm.store');
Route::get(L::path('/newsletter/abmelden/{token}'), [NewsletterController::class, 'unsubscribeForm'])->name('newsletter.unsubscribe');
Route::post(L::path('/newsletter/abmelden/{token}'), [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe.store');
// Ein-Klick-Abmeldung aus dem Mailprogramm (RFC 8058): ohne Login und ohne CSRF-Token, der Token ist der Nachweis.
Route::get(L::path('/newsletter/abmelden/{token}/sofort'), fn (string $token) => redirect()->route('newsletter.unsubscribe', $token));
Route::post(L::path('/newsletter/abmelden/{token}/sofort'), [NewsletterController::class, 'oneClick'])->middleware('throttle:30,1')->name('newsletter.unsubscribe.oneclick');
Route::get(L::path('/gutscheine'), [VoucherController::class, 'index'])->name('vouchers.index');
Route::get(L::path('/gutscheine/{template:slug}'), [VoucherController::class, 'show'])->name('vouchers.show');
Route::get(L::path('/galerie'), [GalleryController::class, 'index'])->name('galleries.index');
Route::get(L::path('/galerie/{gallery:slug}'), [GalleryController::class, 'show'])->name('galleries.show');

// Profil & Passwort auch ohne bestätigte E-Mail erreichbar – sonst sperrt ein Tippfehler bei der neuen Adresse aus.
Route::middleware('auth')->group(function () {
    Route::get(L::path('/konto/profil'), [ProfileController::class, 'edit'])->name('account.profile.edit');
    Route::put(L::path('/konto/profil'), [ProfileController::class, 'update'])->name('account.profile.update');
    Route::delete(L::path('/konto'), DeleteAccountController::class)->middleware('throttle:6,1')->name('account.destroy');
    Route::put(L::path('/konto/passwort'), [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('account.password.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get(L::path('/konto'), AccountController::class)->name('account');
    Route::post(L::path('/gutscheine/{template:slug}'), [VoucherController::class, 'store'])->middleware('throttle:10,1')->name('vouchers.store');
    Route::get(L::path('/konto/gutscheine'), [AccountVoucherController::class, 'index'])->name('account.vouchers.index');
    Route::get(L::path('/konto/gutscheine/{voucher}/pdf'), [AccountVoucherController::class, 'pdf'])->whereNumber('voucher')->name('account.vouchers.pdf');
    Route::get(L::path('/buchen/{courseDate}'), [BookingController::class, 'create'])->name('bookings.create');
    Route::post(L::path('/buchen/{courseDate}'), [BookingController::class, 'store'])->middleware('throttle:10,1')->name('bookings.store');

    Route::post(L::path('/konto/buchungen/{booking}/stornieren'), [AccountBookingController::class, 'cancel'])
        ->middleware('can:cancel,booking')->name('account.bookings.cancel');
    Route::get(L::path('/konto/buchungen/{booking}/pdf'), [AccountBookingController::class, 'pdf'])
        ->middleware('can:view,booking')->name('account.bookings.pdf');

    Route::prefix(L::path('konto/teilnehmer'))->name('account.participants.')->controller(ParticipantController::class)->group(function () {
        Route::get(L::path('/'), 'index')->name('index');
        Route::get(L::path('/neu'), 'create')->name('create');
        Route::post(L::path('/'), 'store')->name('store');
        Route::get(L::path('/{participant}/bearbeiten'), 'edit')->name('edit');
        Route::put(L::path('/{participant}'), 'update')->name('update');
        Route::delete(L::path('/{participant}'), 'destroy')->name('destroy');
    });

    // Trainer-Bereich: eigene Termine und Abrechnungen (Namen trainer.*), im Admin-Layout.
    Route::prefix(L::path('admin/mein-bereich'))->name('trainer.')->middleware('can:trainer-area')->group(function () {
        Route::get(L::path('/termine'), [TrainerDateController::class, 'index'])->name('dates.index');
        Route::get(L::path('/termine/{date}'), [TrainerDateController::class, 'show'])->name('dates.show');
        Route::controller(TrainerBillingController::class)->prefix(L::path('abrechnungen'))->name('billings.')->group(function () {
            Route::get(L::path('/'), 'index')->name('index');
            Route::get(L::path('/neu'), 'create')->name('create');
            Route::post(L::path('/'), 'store')->name('store');
            Route::get(L::path('/{billing}/bearbeiten'), 'edit')->whereNumber('billing')->name('edit');
            Route::put(L::path('/{billing}'), 'update')->whereNumber('billing')->name('update');
            Route::delete(L::path('/{billing}'), 'destroy')->whereNumber('billing')->name('destroy');
            Route::post(L::path('/{billing}/einreichen'), 'submit')->whereNumber('billing')->name('submit');
        });
        Route::get(L::path('/bankdaten'), [TrainerBankController::class, 'edit'])->name('bank.edit');
        Route::put(L::path('/bankdaten'), [TrainerBankController::class, 'update'])->name('bank.update');
    });

    Route::prefix(L::path('admin'))->name('admin.')->middleware('can:access-admin')->group(function () {
        Route::get(L::path('/'), DashboardController::class)->name('dashboard');
        Route::middleware('can:manage-system')->group(function () {
            Route::get(L::path('/einstellungen'), [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put(L::path('/einstellungen'), [SettingsController::class, 'update'])->name('settings.update');
            Route::put(L::path('/personen/{user}/rolle'), [PersonController::class, 'updateRole'])->name('persons.role');
            Route::prefix(L::path('abrechnung'))->name('payroll.')->group(function () {
                Route::get(L::path('/'), [PayrollController::class, 'index'])->name('index');
                Route::get(L::path('/trainer/{trainer}'), [PayrollController::class, 'show'])->name('show');
                Route::get(L::path('/abrechnungen/{billing}'), [PayrollBillingController::class, 'show'])->name('billing');
                Route::post(L::path('/abrechnungen/{billing}/freigeben'), [PayrollBillingController::class, 'approve'])->name('approve');
                Route::post(L::path('/abrechnungen/{billing}/zurueckgeben'), [PayrollBillingController::class, 'return'])->name('return');
                Route::post(L::path('/trainer/{trainer}/auszahlungen'), [PayoutController::class, 'store'])->name('payouts.store');
                Route::delete(L::path('/trainer/{trainer}/auszahlungen/{payout}'), [PayoutController::class, 'destroy'])->scopeBindings()->name('payouts.destroy');
            });
            Route::post(L::path('/personen/{user}/anonymisieren'), [PersonController::class, 'anonymize'])->name('persons.anonymize');
        });

        Route::middleware('can:manage-bookings')->group(function () {
            Route::get(L::path('/buchungen'), [AdminBookingController::class, 'index'])->name('bookings.index');
            Route::resource(L::path('newsletter/ausgaben'), AdminNewsletterController::class)->except('show')
                ->parameters([L::segment('ausgaben') => 'newsletter'])->names('newsletters');
            Route::get(L::path('/newsletter/ausgaben/{newsletter}/vorschau'), [AdminNewsletterController::class, 'preview'])->name('newsletters.preview');
            Route::post(L::path('/newsletter/ausgaben/{newsletter}/test'), [AdminNewsletterController::class, 'test'])->middleware('throttle:10,1')->name('newsletters.test');
            Route::post(L::path('/newsletter/ausgaben/{newsletter}/senden'), [AdminNewsletterController::class, 'send'])->name('newsletters.send');
            Route::post(L::path('/newsletter/ausgaben/{newsletter}/fortsetzen'), [AdminNewsletterController::class, 'resume'])->name('newsletters.resume');
            Route::get(L::path('/newsletter/abonnenten'), [SubscriberController::class, 'index'])->name('subscribers.index');
            Route::get(L::path('/newsletter/abonnenten/export.csv'), [SubscriberController::class, 'export'])->name('subscribers.export');
            Route::delete(L::path('/newsletter/abonnenten/{subscriber}'), [SubscriberController::class, 'destroy'])->name('subscribers.destroy');
            Route::prefix(L::path('gutscheine'))->name('vouchers.')->controller(AdminVoucherController::class)->group(function () {
                Route::get(L::path('/'), 'index')->name('index');
                Route::get(L::path('/neu'), 'create')->name('create');
                Route::post(L::path('/'), 'store')->name('store');
                Route::get(L::path('/{voucher}'), 'show')->name('show');
                Route::post(L::path('/{voucher}/freischalten'), 'activate')->name('activate');
                Route::post(L::path('/{voucher}/stornieren'), 'cancel')->name('cancel');
                Route::get(L::path('/{voucher}/pdf'), 'pdf')->name('pdf');
            });
            Route::resource(L::path('gutschein-vorlagen'), VoucherTemplateController::class)->except('show')
                ->parameters([L::segment('gutschein-vorlagen') => 'voucherTemplate'])->names('voucher-templates');
            Route::resource(L::path('personen'), PersonController::class)->except('destroy')->parameters([L::segment('personen') => 'user'])->names('persons');
            Route::get(L::path('/import-vorlage.csv'), [ParticipantImportController::class, 'template'])->name('import.template');
            Route::get(L::path('/buchungen/export.csv'), [BookingExportController::class, 'csv'])->name('bookings.export.csv');
            Route::get(L::path('/buchungen/export.xlsx'), [BookingExportController::class, 'xlsx'])->name('bookings.export.xlsx');
            Route::get(L::path('/buchungen/{booking}'), [AdminBookingController::class, 'show'])->name('bookings.show');
            Route::post(L::path('/buchungen/{booking}/stornieren'), [AdminBookingController::class, 'cancel'])->name('bookings.cancel');
            Route::post(L::path('/buchungen/{booking}/gutschein'), [AdminBookingController::class, 'redeemVoucher'])->middleware('throttle:30,1')->name('bookings.voucher');
            Route::put(L::path('/buchungen/{booking}/notiz'), [AdminBookingController::class, 'updateNote'])->name('bookings.note');
            Route::scopeBindings()->group(function () {
                Route::post(L::path('/buchungen/{booking}/zahlungen'), [BookingPaymentController::class, 'store'])->name('bookings.payments.store');
                Route::delete(L::path('/buchungen/{booking}/zahlungen/{payment}'), [BookingPaymentController::class, 'destroy'])->name('bookings.payments.destroy');
            });
            Route::scopeBindings()->prefix(L::path('kurse/{course}/termine/{date}/teilnehmer'))->name('courses.dates.participants.')
                ->controller(DateParticipantController::class)->group(function () {
                    Route::get(L::path('/'), 'index')->name('index');
                    Route::post(L::path('/'), 'store')->name('store');
                    Route::put(L::path('/nachruecken'), 'autoAdvance')->name('autoAdvance');
                    Route::get(L::path('/import'), [ParticipantImportController::class, 'create'])->name('import');
                    Route::post(L::path('/import'), [ParticipantImportController::class, 'store'])->middleware('throttle:20,1')->name('import.store');
                    Route::get(L::path('/pdf'), [BookingExportController::class, 'pdf'])->name('pdf');
                    Route::get(L::path('/drucken'), [BookingExportController::class, 'print'])->name('print');
                    Route::post(L::path('/{booking}/hoch'), 'up')->name('up');
                    Route::post(L::path('/{booking}/runter'), 'down')->name('down');
                    Route::post(L::path('/{booking}/nachruecken'), 'promote')->name('promote');
                });
        });

        Route::middleware('can:manage-content')->group(function () {
            Route::post(L::path('/uploads'), [AdminUploadController::class, 'store'])->middleware('throttle:30,1')->name('uploads.store');

            Route::get(L::path('/seiten'), [AdminPageController::class, 'index'])->name('pages.index');
            Route::get(L::path('/seiten/{slug}'), [AdminPageController::class, 'edit'])->name('pages.edit');
            Route::put(L::path('/seiten/{slug}'), [AdminPageController::class, 'update'])->name('pages.update');

            Route::resource(L::path('beitraege'), AdminPostController::class)->except('show')
                ->parameters([L::segment('beitraege') => 'post'])->names('posts');

            Route::resource(L::path('sportarten'), SportController::class)->except('show')->parameters([L::segment('sportarten') => 'sport'])->names('sports');
            Route::resource(L::path('kategorien'), CategoryController::class)->except('show')->parameters([L::segment('kategorien') => 'category'])->names('categories');
            Route::resource(L::path('orte'), LocationController::class)->except('show')->parameters([L::segment('orte') => 'location'])->names('locations');
            Route::resource(L::path('trainer'), TrainerController::class)->except('show')->parameters([L::segment('trainer') => 'trainer'])->names('trainers');

            Route::resource(L::path('galerien'), AdminGalleryController::class)->except('show')
                ->parameters([L::segment('galerien') => 'gallery'])->names('galleries');
            Route::scopeBindings()->group(function () {
                Route::post(L::path('/galerien/{gallery}/fotos'), [GalleryItemController::class, 'storePhotos'])->name('galleries.photos.store');
                Route::post(L::path('/galerien/{gallery}/videos'), [GalleryItemController::class, 'storeVideo'])->name('galleries.videos.store');
                Route::put(L::path('/galerien/{gallery}/eintraege/{item}'), [GalleryItemController::class, 'update'])->name('galleries.items.update');
                Route::delete(L::path('/galerien/{gallery}/eintraege/{item}'), [GalleryItemController::class, 'destroy'])->name('galleries.items.destroy');
            });
            Route::resource(L::path('kurse'), AdminCourseController::class)->except('show')->parameters([L::segment('kurse') => 'course'])->names('courses');
            Route::post(L::path('/kurse/{course}/kopieren'), [AdminCourseController::class, 'copy'])->name('courses.copy');
            Route::scopeBindings()->prefix(L::path('kurse/{course}/termine'))->name('courses.dates.')->controller(CourseDateController::class)->group(function () {
                Route::get(L::path('/neu'), 'create')->name('create');
                Route::post(L::path('/'), 'store')->name('store');
                Route::get(L::path('/{date}/bearbeiten'), 'edit')->name('edit');
                Route::put(L::path('/{date}'), 'update')->name('update');
                Route::delete(L::path('/{date}'), 'destroy')->name('destroy');
            });
        });
    });
});

// Inhaltsseiten zuletzt, damit sie keine anderen Routen überdecken.
Route::get(L::path('/{page}'), PageController::class)->whereIn('page', array_map(fn (string $slug) => L::segment($slug), PageController::SLUGS))->name('pages.show');

// Anmeldung, Registrierung, Passwort, E-Mail-Bestätigung (Fortify-Routen, hier je Sprache registriert – Fortify::ignoreRoutes()).
Route::get(L::path('/login'), [AuthenticatedSessionController::class, 'create'])->middleware('guest')->name('login');
Route::post(L::path('/login'), [AuthenticatedSessionController::class, 'store'])->middleware(['guest', 'throttle:login'])->name('login.store');
Route::post(L::path('/logout'), [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get(L::path('/forgot-password'), [PasswordResetLinkController::class, 'create'])->middleware('guest')->name('password.request');
Route::get(L::path('/reset-password/{token}'), [NewPasswordController::class, 'create'])->middleware('guest')->name('password.reset');
Route::post(L::path('/forgot-password'), [PasswordResetLinkController::class, 'store'])->middleware('guest')->name('password.email');
Route::post(L::path('/reset-password'), [NewPasswordController::class, 'store'])->middleware('guest')->name('password.update');
Route::get(L::path('/register'), [RegisteredUserController::class, 'create'])->middleware('guest')->name('register');
Route::post(L::path('/register'), [RegisteredUserController::class, 'store'])->middleware('guest')->name('register.store');
Route::get(L::path('/email/verify'), EmailVerificationPromptController::class)->middleware('auth')->name('verification.notice');
Route::get(L::path('/email/verify/{id}/{hash}'), VerifyEmailController::class)->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post(L::path('/email/verification-notification'), [EmailVerificationNotificationController::class, 'store'])->middleware(['auth', 'throttle:6,1'])->name('verification.send');
Route::get(L::path('/user/confirm-password'), [ConfirmablePasswordController::class, 'show'])->middleware('auth')->name('password.confirm');
Route::get(L::path('/user/confirmed-password-status'), [ConfirmedPasswordStatusController::class, 'show'])->middleware('auth')->name('password.confirmation');
Route::post(L::path('/user/confirm-password'), [ConfirmablePasswordController::class, 'store'])->middleware('auth')->name('password.confirm.store');
