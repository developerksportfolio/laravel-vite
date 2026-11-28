<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Legt die gelesenen aq_*-Tabellen (nur benötigte Spalten) in der Test-Legacy-DB an.
 */
function createLegacyTables(): void
{
    $schema = Schema::connection('legacy');
    $text = fn (Blueprint $t, string ...$cols) => array_map(fn ($c) => $t->text($c)->nullable(), $cols);

    $tables = [
        'aq_settings' => fn (Blueprint $t) => $text($t, 'seo_ort', 'seo_kurs', 'var_home', 'var_hometxt', 'var_logo', 'var_tele', 'var_email', 'var_web', 'var_adr', 'var_siteName'),
        'aq_news' => fn (Blueprint $t) => [$t->date('datum')->nullable(), $text($t, 'title_de', 'text_de', 'img')],
        'aq_events' => fn (Blueprint $t) => [$t->date('datum')->nullable(), $text($t, 'title_de', 'text_de', 'img')],
        'aq_jobs' => fn (Blueprint $t) => [$t->date('datum')->nullable(), $text($t, 'title_de', 'text_de')],
        'aq_place' => fn (Blueprint $t) => $text($t, 'place', 'zip_code', 'sportart'),
        'aq_menu' => fn (Blueprint $t) => [$t->integer('sortid')->default(0), $text($t, 'cat', 'zip_code', 'sportart', 'title_de', 'text_de', 'img1')],
        'aq_submenu' => fn (Blueprint $t) => [$t->integer('sortid')->default(0), $text($t, 'place', 'zip_code', 'sportart', 'cat', 'title_de', 'text_de', 'img1')],
        'aq_courses' => fn (Blueprint $t) => $text($t, 'place', 'sportart', 'cat_menu', 'cat', 'cat_nr', 'title_de', 'content_de', 'ages_de', 'courseaim_de', 'duration_de', 'certificate_de', 'info_de', 'admininfo_de'),
        'aq_courses_termin' => fn (Blueprint $t) => [
            $text($t, 'place', 'cat', 'cat_nr', 'title_de', 'coursetime_de', 'courseday_de', 'courseprice_de', 'instructor_de', 'info_de', 'admininfo_de', 'course_units'),
            $t->date('coursestart_de')->nullable(), $t->date('courseend_de')->nullable(), $t->date('coursecancel_de')->nullable(),
            $t->integer('maxnumber_de')->default(0), $t->integer('maxextra_de')->default(0), $t->integer('maxwait_de')->default(0), $t->integer('online_de')->default(0),
        ],
        'aq_admin' => fn (Blueprint $t) => $text($t, 'admin_name', 'admin_pass', 'admin_email'),
        'aq_user' => fn (Blueprint $t) => $text($t, 'user_nr', 'user_name', 'user_fname', 'user_lname', 'user_pass', 'user_email'),
        'aq_user_data' => fn (Blueprint $t) => [$text($t, 'user_nr', 'firstname', 'lastname', 'email', 'child_name'), $t->date('child_day')->nullable()],
    ];
    foreach (['aq_about', 'aq_agb', 'aq_impressum', 'aq_data', 'aq_downloads', 'aq_partners', 'aq_links'] as $page) {
        $tables[$page] = fn (Blueprint $t) => $text($t, 'title_de', 'text_de');
    }
    foreach (['aq_galerie', 'aq_galerie_photos', 'aq_trainer', 'aq_reservation', 'aq_reservation_wait', 'aq_gutscheine', 'aq_newsletter_abo'] as $empty) {
        $tables[$empty] = fn (Blueprint $t) => null;
    }

    // Zero-Dates wie im echten Dump erlauben.
    DB::connection('legacy')->statement("SET SESSION sql_mode = ''");

    foreach ($tables as $name => $columns) {
        $schema->dropIfExists($name);
        $schema->create($name, function (Blueprint $t) use ($columns) {
            $t->increments('id');
            $columns($t);
        });
    }
}

/**
 * Daten wie im echten Dump – inklusive doppelt kodierter Umlaute und Platzhalter.
 */
function seedLegacyFixture(): void
{
    $db = DB::connection('legacy');

    $db->table('aq_settings')->insert([
        'var_siteName' => 'Schwimmschule Alt', 'var_home' => 'Home', 'var_hometxt' => '<p>Willkommen in der Schwimmschule</p>',
        'var_logo' => 'logo.png', 'var_tele' => 'Telefon: +43/ (0) 1234567', 'var_email' => 'E-Mail: info@example.test',
        'var_web' => 'Website: www.example.test', 'var_adr' => 'Adresse: Musterstraße 1 - 6020 IBK',
        'seo_ort' => 'Innsbruck', 'seo_kurs' => 'Schwimmkurse',
    ]);
    $db->table('aq_about')->insert(['title_de' => 'Ãœber Uns', 'text_de' => '<p><strong>&Uuml;ber uns</strong></p>']);
    foreach (['aq_agb' => 'AGB', 'aq_impressum' => 'Impressum', 'aq_data' => 'Datenschutzrichtlinien', 'aq_downloads' => 'Downloads', 'aq_partners' => 'Bussiness Partners', 'aq_links' => 'Links'] as $table => $title) {
        $db->table($table)->insert(['title_de' => $title, 'text_de' => "<p><strong>$title</strong></p>"]);
    }
    $db->table('aq_news')->insert([
        ['datum' => '2021-06-09', 'title_de' => 'News 1', 'text_de' => '<p>News 1</p>', 'img' => '1_2021-06-09.png'],
        ['datum' => '2021-06-09', 'title_de' => 'News 2', 'text_de' => '<p>News 2</p>', 'img' => '2_2021-06-09.png'],
    ]);
    $db->table('aq_events')->insert(['datum' => '2021-06-09', 'title_de' => 'Events 1', 'text_de' => '<p>Events 1</p>', 'img' => '1_2021-06-09.png']);
    $db->table('aq_jobs')->insert(['datum' => '2021-06-09', 'title_de' => 'Jobs', 'text_de' => '<p>Jobs</p>']);
    $db->table('aq_place')->insert(['place' => 'Innsbruck', 'zip_code' => '6020', 'sportart' => 'Schwimmen']);
    $db->table('aq_menu')->insert(['sortid' => 7, 'cat' => 'Innsbruck', 'zip_code' => '6020', 'sportart' => 'Schwimmen', 'title_de' => 'Menu 7', 'text_de' => '<p>Menu 7</p>', 'img1' => '1_Menu 7.png']);
    $db->table('aq_submenu')->insert(['sortid' => 1, 'place' => 'Innsbruck', 'zip_code' => '6020', 'sportart' => 'Schwimmen', 'cat' => 'Menu 7', 'title_de' => 'AnfÃ¤nger', 'text_de' => '<p>A-Anf&auml;nger</p>', 'img1' => '']);
    $db->table('aq_courses')->insert([
        'place' => 'Innsbruck', 'sportart' => 'Schwimmen', 'cat_menu' => 'Menu 7', 'cat' => 'AnfÃ¤nger AnfÃ¤nger', 'cat_nr' => '01',
        'title_de' => 'AnfÃ¤nger', 'content_de' => '<p>AnfÃ¤nger lernen schwimmen</p>', 'ages_de' => '<br>', 'duration_de' => '<br>',
        'courseaim_de' => '', 'certificate_de' => '', 'info_de' => '', 'admininfo_de' => '',
    ]);
    $db->table('aq_courses_termin')->insert([
        ['place' => 'Innsbruck', 'cat' => 'AnfÃ¤nger', 'cat_nr' => '01', 'title_de' => 'AnfÃ¤nger', 'coursestart_de' => '0000-00-00', 'courseend_de' => '0000-00-00', 'coursecancel_de' => '0000-00-00',
            'coursetime_de' => '', 'courseday_de' => '', 'courseprice_de' => '', 'instructor_de' => 'Bitte AuswÃ¤hlen', 'maxnumber_de' => 0, 'maxextra_de' => 0, 'maxwait_de' => 0, 'online_de' => 0],
        ['place' => 'Innsbruck', 'cat' => 'AnfÃ¤nger', 'cat_nr' => '01', 'title_de' => 'AnfÃ¤nger', 'coursestart_de' => '2027-03-01', 'courseend_de' => '2027-04-19', 'coursecancel_de' => '2027-02-22',
            'coursetime_de' => '16:00 - 17:00', 'courseday_de' => 'Montag', 'courseprice_de' => '89,00', 'instructor_de' => 'Bitte AuswÃ¤hlen', 'maxnumber_de' => 10, 'maxextra_de' => 0, 'maxwait_de' => 3, 'online_de' => 1],
    ]);
    $db->table('aq_admin')->insert(['admin_name' => 'Admin Alt', 'admin_pass' => md5('admin-alt'), 'admin_email' => 'Admin@Example.test']);
    $db->table('aq_user')->insert(['user_nr' => '', 'user_name' => 'Maria Muster', 'user_fname' => 'Maria', 'user_lname' => 'Muster', 'user_pass' => md5('kunde-alt'), 'user_email' => 'maria@example.test']);
    $db->table('aq_user_data')->insert(['user_nr' => '', 'firstname' => 'Maria', 'lastname' => 'Muster', 'email' => 'maria@example.test', 'child_name' => 'Lena', 'child_day' => '2019-05-04']);
}
