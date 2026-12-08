<?php

namespace Tests\Feature;

use App\Archive\Format;
use App\Archive\Search;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use PDO;
use Tests\Support\ArchiveSample;
use Tests\TestCase;

/**
 * ΑΡΙΑΔΝΗ (AR02, owner 2026-12-07): the read-only archive of old protocol years. It reads the year packages ΘΗΣΕΑΣ
 * writes (docs/ARCHIVE-PACKAGE.md): the years, a search across them (accents, capitals and final ς do not matter), a
 * year's register by month, a protocol with its files and history, a file, the deleted protocols, the state. No
 * sign-in (owner). Nothing is ever written to the archive.
 */
class ArchiveTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/ariadne-'.bin2hex(random_bytes(4));
        mkdir($this->root);
        ArchiveSample::write($this->root);
        config(['archive.root' => $this->root]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    private function fingerprint(): string
    {
        $all = [];
        foreach (File::allFiles($this->root, true) as $f) {
            $all[$f->getRelativePathname()] = hash_file('sha256', $f->getPathname()).filemtime($f->getPathname());
        }
        ksort($all);

        return md5(json_encode($all));
    }

    public function test_the_years_of_the_archive_newest_first_and_folders_that_are_not_years_ignored(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Σχολείο Δοκιμής')
            ->assertSeeInOrder(['2020', '2019'])
            ->assertSee('07/01/2019 – 15/03/2019')
            ->assertDontSee('2021')   // .2021.partial: being written by ΘΗΣΕΑΣ
            ->assertDontSee('Έτη που δεν διαβάζονται');
    }

    public function test_a_year_of_an_unknown_format_or_another_year_is_said_never_guessed(): void
    {
        ArchiveSample::year($this->root, 2018, [[1, '2018-01-02', 'Φ.1', 'x', null, null]], false);
        (new PDO('sqlite:'.$this->root.'/2018/year.sqlite'))->exec('PRAGMA user_version = 2');
        File::copyDirectory($this->root.'/2020', $this->root.'/2017');   // a package of 2020 in the folder 2017
        mkdir($this->root.'/2016');

        $this->get('/')->assertOk()
            ->assertSee('Έτη που δεν διαβάζονται')
            ->assertSee('2018: Μορφή πακέτου 2: χρειάζεται νεότερη έκδοση της ΑΡΙΑΔΝΗΣ για να διαβαστεί.')
            ->assertSee('2017: Το πακέτο λέει έτος 2020, ο φάκελος 2017.')
            ->assertSee('2016: Λείπει το year.sqlite');
        $this->get('/2018')->assertNotFound();
    }

    public function test_the_archive_folder_missing_is_said(): void
    {
        config(['archive.root' => $this->root.'/nowhere']);
        $this->get('/')->assertOk()->assertSee('Ο φάκελος του αρχείου δεν βρίσκεται');
        $this->get('/status')->assertOk()->assertSee('δεν βρίσκεται');
    }

    public function test_search_ignores_accents_capitals_and_final_sigma_across_years(): void
    {
        $this->get('/search?q=ΑΙΤΗΣΗ')->assertOk()
            ->assertSee('2 αποτελέσματα')
            ->assertSeeInOrder(['1/2020', '1/2019']);   // newest first
        $this->get('/search?q=εκπαιδευτικου')->assertSee('1 αποτέλεσμα')->assertSee('Αίτηση άδειας ΕΚΠΑΙΔΕΥΤΙΚΟΎ');
        $this->get('/search?q=λειτουργιασ σχολ')->assertSee('4/2019');      // every word, as the start of a word
        $this->get('/search?q=παπαδοπ')->assertSee('4 αποτελέσματα');       // who registered it
        $this->get('/search?q='.urlencode('ΑΙΤΗΣΗ').'&year=2019')->assertSee('1 αποτέλεσμα');
        $this->get('/search?q=φ.2.1&from=2019-03-01&to=2019-12-31')->assertSee('1 αποτέλεσμα')->assertSee('4/2019');
        $this->get('/search?folder='.urlencode('Φ.11'))->assertSee('2/2019');
        $this->get('/search?q=ανυπαρκτο')->assertSee('Κανένα αποτέλεσμα.');
        $this->get('/search')->assertSee('Γράψτε τι ψάχνετε.');
    }

    public function test_a_number_finds_that_protocol_in_every_year_or_one(): void
    {
        $this->get('/search?q=1')->assertSee('1/2020')->assertSee('1/2019');
        $this->get('/search?q='.urlencode('1/2019'))->assertSee('1/2019')->assertDontSee('1/2020');
    }

    public function test_search_text_is_never_an_fts_query(): void
    {
        foreach (['"', '*', 'AND', 'NEAR(', '" OR "', 'αίτηση"*'] as $q) {
            $this->get('/search?q='.urlencode($q))->assertOk();
        }
        $this->assertSame('"αιτησ"* "αδεια"*', Search::match(Search::words('ΑΙΤΗΣ* "ΆΔΕΙΑ"')));
    }

    public function test_a_year_and_its_register_by_month_printable(): void
    {
        $this->get('/2019')->assertOk()->assertSee('3 πρωτόκολλα')->assertSee('01/2019')->assertSee('03/2019')
            ->assertSee('Διαγραμμένα (1)')->assertSee('1 αρχεία έλειπαν ήδη');
        $this->get('/2019/register/2019-01')->assertOk()
            ->assertSee('Βιβλίο πρωτοκόλλου 2019: 01/2019')
            ->assertSee('Πρόσκληση σε σύσκεψη &lt;b&gt;&amp;&lt;/b&gt;', false)   // escaped
            ->assertSee('window.print()', false);
        $this->get('/2019/register/2019-07')->assertNotFound();
        $this->get('/2031')->assertNotFound()->assertSee('Το έτος 2031 δεν υπάρχει στο αρχείο.');
    }

    public function test_a_protocol_with_its_fields_files_and_history(): void
    {
        $this->get('/2019/protocol/4')->assertOk()
            ->assertSee('Πρωτόκολλο 4/2019')
            ->assertSee('15/03/2019')                           // dates as people read them
            ->assertSee('Περιφέρεια Δοκιμής')
            ->assertSee('Απόφαση.docx')
            ->assertSee('Στον κάδο όταν γράφτηκε στο αρχείο')->assertSee('παλιό.pdf')->assertSee('16/03/2019 08:00')
            ->assertSee('Έλειπαν ήδη από την εφαρμογή όταν γράφτηκε το έτος: χαμένο.pdf.')
            ->assertSee('‹ Προηγούμενο');
        $this->get('/2019/protocol/1')->assertSee('Πρωτόκολλο: Δημιουργία')->assertSee('07/01/2019 09:00')->assertSee('Επόμενο ›')
            ->assertDontSee('Πρωτόκολλο: Στον κάδο')    // the history of the deleted protocol that had number 1 too
            ->assertSee('Με τον ίδιο αριθμό υπήρχε και πρωτόκολλο που διαγράφηκε');
        $this->get('/2019/protocol/3')->assertNotFound();   // never registered (number 3 is missing)
        $this->get('/2019/deleted')->assertOk()->assertSee('Καταχωρίστηκε κατά λάθος')->assertSee('λάθος.pdf');
    }

    public function test_a_file_shown_or_downloaded_under_its_own_name(): void
    {
        $pdf = $this->get('/2019/file/1')->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline; filename*=UTF-8\'\''.rawurlencode('Αίτηση: άδεια?.pdf'), $pdf->headers->get('Content-Disposition'));
        $this->assertSame("%PDF-1.4 2019\n", $pdf->streamedContent());

        $docx = $this->get('/2019/file/2')->assertOk();
        $this->assertStringStartsWith('attachment;', $docx->headers->get('Content-Disposition'));

        // a stored HTML file never runs as a page of the archive
        $html = $this->get('/2019/file/5')->assertOk();
        $this->assertStringStartsWith('attachment;', $html->headers->get('Content-Disposition'));
        $this->assertStringContainsString('sandbox', $html->headers->get('Content-Security-Policy'));
        $this->assertSame('nosniff', $html->headers->get('X-Content-Type-Options'));

        $this->get('/2019/file/99')->assertNotFound();
        $this->get('/2020/file/2')->assertNotFound();   // the ids are each year's own
    }

    public function test_a_file_path_leaving_the_package_or_a_link_is_never_served(): void
    {
        $db = new PDO('sqlite:'.$this->root.'/2020/year.sqlite');
        $db->exec("INSERT INTO attachments (id, number, name, path, size, sha256) VALUES (7, 1, 'x', '../2019/year.sqlite', 1, 'x'),
            (8, 1, 'y', 'files/link.pdf', 1, 'y')");
        $db = null;
        symlink($this->root.'/2019/files/2019-01/00001/1-Αίτηση- άδεια-.pdf', $this->root.'/2020/files/link.pdf');

        $this->get('/2020/file/7')->assertNotFound();
        $this->get('/2020/file/8')->assertNotFound();
    }

    public function test_the_state_of_the_archive(): void
    {
        $this->get('/status')->assertOk()->assertSee('διαθέσιμος (μόνο για ανάγνωση)')->assertSee('15/01/2024 21:30')->assertSee('./ariadne.sh check');
    }

    public function test_read_only_every_route_is_a_get_and_the_archive_never_changes(): void
    {
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (str_starts_with($route->uri(), '_') || str_starts_with($route->uri(), 'storage') || $route->uri() === 'up') {
                continue;   // the framework's own
            }
            $this->assertSame(['GET', 'HEAD'], $route->methods(), $route->uri().' must only read');
        }
        $before = $this->fingerprint();
        foreach (['/', '/search?q=αιτηση', '/search/count?q=x', '/search?q=x&years=2019', '/2019', '/2019/register/2019-03', '/2019/protocol/4', '/2019/file/1', '/2019/deleted', '/status'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->post('/search', ['q' => 'x'])->assertStatus(405);
        $this->post('/search/count', ['q' => 'x'])->assertStatus(405);
        $this->assertSame($before, $this->fingerprint(), 'nothing in the archive changed');
        $this->assertFileDoesNotExist($this->root.'/2019/year.sqlite-journal');
        $this->assertFileDoesNotExist($this->root.'/2019/year.sqlite-wal');
    }

    public function test_times_are_shown_in_the_office_s_time_zone(): void
    {
        $this->assertSame('Europe/Athens', config('app.timezone'));
        $this->assertSame('07/12/2026 14:30', \App\Archive\Show::time('2026-12-07T12:30:00+00:00'));
        $this->assertSame('15/07/2019 09:00', \App\Archive\Show::time('2019-07-15T09:00:00+03:00'));
        $this->assertSame('15/03/2019', \App\Archive\Show::date('2019-03-15'));
    }

    public function test_the_contract_is_format_1_and_folds_as_thiseas_does(): void
    {
        $this->assertSame(1, Format::manifestSchema()['properties']['format']['const']);
        $db = new PDO('sqlite::memory:');
        $db->exec(Format::schemaSql());
        $this->assertSame(1, (int) $db->query('PRAGMA user_version')->fetchColumn());
        $this->assertSame('αιτηση εκπαιδευτικου σ', Format::fold('ΑΊΤΗΣΗ Εκπαιδευτικού ς'));
    }
}
