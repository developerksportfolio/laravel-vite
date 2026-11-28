<?php

/*
 * Englische und albanische Übersetzungen der Demo-Inhalte (DemoSeeder).
 * Schlüssel ist jeweils der deutsche Titel/Name; Deutsch selbst legt der Seeder an.
 * Die albanischen Texte sind noch nicht muttersprachlich gegengelesen.
 */

$material = [
    'en' => '<p>Max. group size as per the date, equipment is provided.</p>',
    'sq' => '<p>Madhësia maksimale e grupit sipas datës, materiali sigurohet.</p>',
];
$courseCommon = [
    'goal' => ['en' => '<p>Confidence, joy in movement and visible progress.</p>', 'sq' => '<p>Siguri, kënaqësi në lëvizje dhe përparim i dukshëm.</p>'],
    'requirements' => ['en' => '<p>Comfortable clothing or swimwear, towel, water bottle.</p>', 'sq' => '<p>Veshje të rehatshme ose rroba banje, peshqir, shishe uji.</p>'],
    'duration' => ['en' => '8 sessions of 45 minutes', 'sq' => '8 seanca nga 45 minuta'],
];
// [Titel, Kurztext, Altersgruppe] je Sprache
$course = function (array $en, array $sq) use ($material, $courseCommon): array {
    return $courseCommon + [
        'title' => ['en' => $en[0], 'sq' => $sq[0]],
        'summary' => ['en' => $en[1], 'sq' => $sq[1]],
        'description' => ['en' => "<p>{$en[1]}</p>".$material['en'], 'sq' => "<p>{$sq[1]}</p>".$material['sq']],
        'age_group' => ['en' => $en[2], 'sq' => $sq[2]],
    ];
};
$titleBody = fn (array $en, array $sq, string $body = 'body') => [
    'title' => ['en' => $en[0], 'sq' => $sq[0]],
    $body => ['en' => $en[1], 'sq' => $sq[1]],
];

return [
    'settings' => [
        'tagline' => ['en' => 'Book courses – quick & easy', 'sq' => 'Rezervo kurse – shpejt dhe lehtë'],
        'home_title' => ['en' => 'Find your course.', 'sq' => 'Gjej kursin tënd.'],
        'home_text' => ['en' => '<p>Swimming, fitness, yoga &amp; more – free spots live.</p>', 'sq' => '<p>Not, fitnes, joga &amp; më shumë – vende të lira drejtpërdrejt.</p>'],
    ],

    'sports' => [
        'Schwimmen' => ['name' => ['en' => 'Swimming', 'sq' => 'Not']],
        'Fitness' => ['name' => ['en' => 'Fitness', 'sq' => 'Fitnes']],
        'Yoga' => ['name' => ['en' => 'Yoga', 'sq' => 'Joga']],
    ],

    'categories' => [
        'Schwimmkurse' => ['name' => ['en' => 'Swimming courses', 'sq' => 'Kurse noti']],
        'Fitness & Gesundheit' => ['name' => ['en' => 'Fitness & health', 'sq' => 'Fitnes & shëndet']],
        'Kinderschwimmen' => ['name' => ['en' => 'Swimming for kids', 'sq' => 'Not për fëmijë']],
        'Erwachsenenschwimmen' => ['name' => ['en' => 'Swimming for adults', 'sq' => 'Not për të rritur']],
        'Aqua-Fitness' => ['name' => ['en' => 'Aqua fitness', 'sq' => 'Fitnes në ujë']],
        'Yoga & Pilates' => ['name' => ['en' => 'Yoga & Pilates', 'sq' => 'Joga & Pilates']],
    ],

    'courses' => [
        'Kinderschwimmen – Wassergewöhnung' => $course(
            ['Kids swimming – getting used to water', 'Discover the water through play: gliding, diving, jumping.', '4–5 years'],
            ['Not për fëmijë – mësimi me ujin', 'Zbulo ujin duke luajtur: rrëshqitje, zhytje, kërcime.', '4–5 vjeç']),
        'Kinderschwimmen – Seepferdchen' => $course(
            ['Kids swimming – first swimming badge', 'Learn to swim safely up to the first swimming badge.', '5–7 years'],
            ['Not për fëmijë – distinktivi i parë', 'Mëso të notosh me siguri deri te distinktivi i parë i notit.', '5–7 vjeç']),
        'Kinderschwimmen – Fortgeschrittene' => $course(
            ['Kids swimming – advanced', 'Improve technique: front crawl, backstroke and endurance.', '7–10 years'],
            ['Not për fëmijë – të avancuar', 'Përmirëso teknikën: krol, not në shpinë dhe qëndrueshmëri.', '7–10 vjeç']),
        'Schwimmen für Erwachsene – Anfänger' => $course(
            ['Swimming for adults – beginners', 'Finally learn to swim – in a small group without pressure.', '16 and over'],
            ['Not për të rritur – fillestarë', 'Më në fund mëso të notosh – në grup të vogël, pa presion.', 'nga 16 vjeç']),
        'Kraultechnik für Erwachsene' => $course(
            ['Front crawl technique for adults', 'Efficient front crawl with video analysis and breathing technique.', '16 and over'],
            ['Teknika e krolit për të rritur', 'Krol efikas me analizë video dhe teknikë frymëmarrjeje.', 'nga 16 vjeç']),
        'Aqua-Fitness' => $course(
            ['Aqua fitness', 'Joint-friendly full-body workout in the water.', 'Adults'],
            ['Fitnes në ujë', 'Stërvitje e gjithë trupit në ujë, e butë për nyjet.', 'Të rritur']),
        'Yoga Basics' => $course(
            ['Yoga basics', 'Basic poses, breathing and relaxation for beginners.', 'Adults'],
            ['Bazat e jogës', 'Pozicione bazë, frymëmarrje dhe relaksim për fillestarë.', 'Të rritur']),
        'Pilates – Starke Mitte' => $course(
            ['Pilates – strong core', 'Targeted training for back, abs and posture.', 'Adults'],
            ['Pilates – qendër e fortë', 'Stërvitje e synuar për shpinën, barkun dhe qëndrimin.', 'Të rritur']),
    ],

    // Feste Seiten: Schlüssel ist der Slug
    'pages' => [
        'ueber-uns' => $titleBody(
            ['About us', '<p>We get people moving – from the first swimming stroke to a relaxed yoga class. Our qualified trainers coach children and adults in small groups.</p>'],
            ['Rreth nesh', '<p>Ne i vëmë njerëzit në lëvizje – nga goditja e parë në not deri te një orë e qetë joge. Trajnerët tanë të kualifikuar udhëheqin fëmijë dhe të rritur në grupe të vogla.</p>']),
        'agb' => $titleBody(
            ['Terms and conditions', '<h2>Registration</h2><p>Registration is binding once the booking confirmation has been issued.</p><h2>Cancellation</h2><p>Free cancellation is possible up to the stated cancellation deadline.</p>'],
            ['Kushtet e përgjithshme', '<h2>Regjistrimi</h2><p>Regjistrimi është i detyrueshëm me konfirmimin e rezervimit.</p><h2>Anulimi</h2><p>Anulimi pa pagesë është i mundur deri në afatin e caktuar të anulimit.</p>']),
        'impressum' => $titleBody(
            ['Legal notice', '<p><strong>Musterfirma GmbH</strong><br>Musterstraße 1<br>6020 Innsbruck, Austria</p><p>Email: hallo@kursplatz.example.test</p>'],
            ['Impresum', '<p><strong>Musterfirma GmbH</strong><br>Musterstraße 1<br>6020 Innsbruck, Austri</p><p>Email: hallo@kursplatz.example.test</p>']),
        'datenschutz' => $titleBody(
            ['Privacy policy', '<p>We process your data solely to handle your course bookings. You will find the details in this policy.</p>'],
            ['Mbrojtja e të dhënave', '<p>Ne i përpunojmë të dhënat e tua vetëm për të kryer rezervimet e kurseve. Hollësitë i gjen në këtë deklaratë.</p>']),
        'downloads' => $titleBody(
            ['Downloads', '<ul><li>Registration form (PDF)</li><li>Swimming pool rules (PDF)</li></ul>'],
            ['Shkarkime', '<ul><li>Formulari i regjistrimit (PDF)</li><li>Rregullorja e pishinës (PDF)</li></ul>']),
        'partner' => $titleBody(
            ['Partners', '<p>We work together with swimming pools, sports clubs and health centres in the region.</p>'],
            ['Partnerët', '<p>Ne bashkëpunojmë me pishina, klube sportive dhe qendra shëndetësore në rajon.</p>']),
        'links' => $titleBody(
            ['Links', '<ul><li><a href="https://www.example.test">Swimming association (example)</a></li></ul>'],
            ['Lidhje', '<ul><li><a href="https://www.example.test">Federata e notit (shembull)</a></li></ul>']),
    ],

    'posts' => [
        'Neue Kurse im Frühjahr' => $titleBody(['New courses in spring', '<p>New kids swimming and yoga courses start in March. Book your spot now!</p>'], ['Kurse të reja në pranverë', '<p>Në mars nisin kurse të reja noti për fëmijë dhe joge. Rezervo vendin tënd tani!</p>']),
        'Online buchen in einer Minute' => $titleBody(['Book online in one minute', '<p>Our new booking platform shows free spots live – including the waiting list.</p>'], ['Rezervo online në një minutë', '<p>Platforma jonë e re e rezervimeve tregon vendet e lira drejtpërdrejt – përfshirë listën e pritjes.</p>']),
        'Trainerteam wächst' => $titleBody(['Our trainer team is growing', '<p>We welcome two new trainers for aqua fitness and Pilates.</p>'], ['Ekipi i trajnerëve po rritet', '<p>Mirëpresim dy trajnere të reja për fitnes në ujë dhe Pilates.</p>']),
        'Hallenbad West wieder geöffnet' => $titleBody(['Hallenbad West has reopened', '<p>After the renovation, courses are taking place at Hallenbad West again.</p>'], ['Pishina Hallenbad West u rihap', '<p>Pas rinovimit, kurset zhvillohen sërish në pishinën Hallenbad West.</p>']),
        'Schnuppertag im Hallenbad' => $titleBody(['Taster day at the indoor pool', '<p>Try it for free: kids swimming and aqua fitness to get to know us.</p>'], ['Ditë prove në pishinë', '<p>Provo falas: not për fëmijë dhe fitnes në ujë për të na njohur.</p>']),
        'Sommerfest' => $titleBody(['Summer party', '<p>Games, music and performances by our course groups.</p>'], ['Festa e verës', '<p>Lojëra, muzikë dhe shfaqje nga grupet tona të kurseve.</p>']),
        'Yoga im Park' => $titleBody(['Yoga in the park', '<p>An open yoga class for everyone – in the city park when the weather is nice.</p>'], ['Joga në park', '<p>Orë e hapur joge për të gjithë – në parkun e qytetit kur moti është i mirë.</p>']),
        'Schwimmtrainer:in (Teilzeit)' => $titleBody(['Swimming coach (part-time)', '<p>We are looking for support for our kids swimming courses in Innsbruck.</p>'], ['Trajner/e noti (me kohë të pjesshme)', '<p>Kërkojmë përforcim për kurset tona të notit për fëmijë në Innsbruck.</p>']),
    ],

    'galleries' => [
        'Sommerfest 2026' => ['title' => ['en' => 'Summer party 2026', 'sq' => 'Festa e verës 2026']],
        'Kinderschwimmen im Hallenbad West' => ['title' => ['en' => 'Kids swimming at Hallenbad West', 'sq' => 'Not për fëmijë në Hallenbad West']],
    ],

    // Bildunterschriften: Schlüssel ist die deutsche Unterschrift
    'captions' => [
        'Begrüßung' => ['en' => 'Welcome', 'sq' => 'Mirëseardhja'],
        'Staffellauf' => ['en' => 'Relay race', 'sq' => 'Vrapim me stafetë'],
        'Kinderturnen' => ['en' => 'Kids gymnastics', 'sq' => 'Gjimnastikë për fëmijë'],
        'Wasserspiele' => ['en' => 'Water games', 'sq' => 'Lojëra me ujë'],
        'Siegerehrung' => ['en' => 'Award ceremony', 'sq' => 'Ceremonia e çmimeve'],
        'Abschlussfoto' => ['en' => 'Group photo', 'sq' => 'Foto e përbashkët'],
        'Aufwärmen' => ['en' => 'Warm-up', 'sq' => 'Ngrohja'],
        'Gleitübung' => ['en' => 'Gliding exercise', 'sq' => 'Ushtrim rrëshqitjeje'],
        'Tauchring' => ['en' => 'Dive ring', 'sq' => 'Unaza e zhytjes'],
        'Sprung vom Rand' => ['en' => 'Jump from the edge', 'sq' => 'Kërcim nga buza'],
        'Rückenlage' => ['en' => 'Floating on the back', 'sq' => 'Pozicioni në shpinë'],
        'Urkunden' => ['en' => 'Certificates', 'sq' => 'Certifikatat'],
        'Rückblick als Video' => ['en' => 'Highlights video', 'sq' => 'Kujtime në video'],
        'Brille auf und los' => ['en' => 'Goggles on and go', 'sq' => 'Syzet dhe nisu'],
        'Unter Wasser' => ['en' => 'Underwater', 'sq' => 'Nën ujë'],
        'Wellen im Becken' => ['en' => 'Waves in the pool', 'sq' => 'Valë në pishinë'],
    ],

    'voucher_templates' => [
        'Schwimm-Gutschein' => $titleBody(['Swimming voucher', '<p>The perfect gift for water lovers big and small – redeemable for all courses.</p>'], ['Kupon noti', '<p>Dhurata e përsosur për adhuruesit e ujit, të mëdhenj e të vegjël – i vlefshëm për të gjitha kurset.</p>'], 'description'),
        'Fitness & Yoga' => $titleBody(['Fitness & yoga', '<p>Time for yourself: yoga, Pilates or aqua fitness.</p>'], ['Fitnes & joga', '<p>Kohë për veten: joga, Pilates ose fitnes në ujë.</p>'], 'description'),
    ],
];
