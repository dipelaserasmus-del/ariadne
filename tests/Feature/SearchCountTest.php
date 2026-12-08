<?php

namespace Tests\Feature;

use App\Archive\Archive;
use App\Archive\Search;
use Illuminate\Support\Facades\File;
use Tests\Support\ArchiveSample;
use Tests\TestCase;

/**
 * AR05: /search/count, ΑΡΙΑΔΝΗ's count for ΘΗΣΕΑΣ's box under its own search results. The same search as /search,
 * counted per year (only numbers come back); «years=» limits both to the years ΘΗΣΕΑΣ no longer holds, so the box and
 * the page its button opens always agree. Past a time budget it says complete=false.
 */
class SearchCountTest extends TestCase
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

    /** @return list<array<string, string>> every search of ArchiveTest */
    private static function searches(): array
    {
        return [
            ['q' => 'ΑΙΤΗΣΗ'],
            ['q' => 'εκπαιδευτικου'],
            ['q' => 'λειτουργιασ σχολ'],
            ['q' => 'παπαδοπ'],
            ['q' => 'ΑΙΤΗΣΗ', 'year' => '2019'],
            ['q' => 'φ.2.1', 'from' => '2019-03-01', 'to' => '2019-12-31'],
            ['folder' => 'Φ.11'],
            ['q' => 'ανυπαρκτο'],
            ['q' => '1'],
            ['q' => '1/2019'],
            ['q' => '4'],
            ['from' => '2019-01-01'],
            ['q' => 'αιτηση', 'years' => '2020'],
            ['q' => 'αιτηση', 'years' => '2019,2020'],
        ];
    }

    public function test_the_counts_per_year_add_up_to_the_search_s_total_for_every_search(): void
    {
        $years = Archive::scan()['years'];
        foreach (self::searches() as $params) {
            $json = $this->getJson('/search/count?'.http_build_query($params))->assertOk()->json();
            $this->assertSame(1, $json['format']);
            $this->assertTrue($json['ready']);
            $this->assertTrue($json['complete']);
            $this->assertSame(Search::run($years, $params + ['year' => null])['total'], array_sum($json['years']), json_encode($params));
            $this->assertNotContains(0, $json['years'], 'years with none are left out');
        }
    }

    public function test_the_years_found_with_their_counts(): void
    {
        $this->get('/search/count?q=αιτηση')->assertExactJson(['format' => 1, 'ready' => true, 'complete' => true, 'years' => ['2019' => 1, '2020' => 1]]);
        $this->assertSame('{"format":1,"ready":true,"complete":true,"years":{"2019":3}}', $this->get('/search/count?q=παπαδοπ&years=2019')->getContent());
        $this->get('/search/count?q=παπαδοπ&year=2020')->assertJsonPath('years', ['2020' => 1]);
    }

    public function test_years_limits_the_count_and_the_search_and_invalid_years_find_nothing(): void
    {
        $this->get('/search/count?q=παπαδοπ&years=2019')->assertJsonPath('years', ['2019' => 3]);
        $this->get('/search/count?q=παπαδοπ&years=2019,abc,20201')->assertJsonPath('years', ['2019' => 3]);
        $this->assertStringContainsString('"years":{}', $this->get('/search/count?q=παπαδοπ&years=abc')->getContent());
        $this->get('/search/count?q=παπαδοπ&years=2018')->assertJsonPath('years', []);
        $this->get('/search/count?q=παπαδοπ&years=')->assertJsonPath('years', ['2019' => 3, '2020' => 1]);   // empty: every year

        // the page the button opens searches the same years, and keeps them in its form
        $this->get('/search?q=παπαδοπ&years=2019')->assertOk()->assertSee('3 αποτελέσματα')->assertDontSee('1/2020')
            ->assertSee('<input type="hidden" name="years" value="2019">', false)
            ->assertSee('Μόνο στα έτη: 2019');
        $this->get('/search?q=παπαδοπ&years=abc')->assertOk()->assertSee('Κανένα αποτέλεσμα.');
        $this->get('/search?q=παπαδοπ')->assertSee('4 αποτελέσματα')->assertDontSee('name="years"', false)->assertDontSee('Μόνο στα έτη');
        $this->assertSame([2019, 2020], Search::years(' 2019 ,2020,2019,19,x'));
        $this->assertCount(50, Search::years(implode(',', range(1901, 2000))));
        $this->assertNull(Search::years(' '));
    }

    public function test_an_empty_search_counts_nothing(): void
    {
        foreach (['', '?q=', '?year=2019', '?q=%20%20', '?from=nodate'] as $query) {
            $response = $this->get('/search/count'.$query)->assertOk();
            $this->assertStringContainsString('"years":{}', $response->getContent());
            $response->assertJsonPath('complete', true);
        }
    }

    public function test_search_text_is_never_an_fts_query(): void
    {
        foreach (['"', '*', 'AND', 'NEAR(', '" OR "', 'αίτηση"*', '{x}', ')(', '^a', 'NOT αιτηση'] as $q) {
            $response = $this->get('/search/count?q='.urlencode($q))->assertOk();
            $this->assertIsArray(json_decode($response->getContent(), true, 8, JSON_THROW_ON_ERROR));
            $response->assertJsonPath('ready', true);
        }
    }

    public function test_the_archive_folder_missing_is_not_ready(): void
    {
        config(['archive.root' => $this->root.'/nowhere']);
        $response = $this->get('/search/count?q=αιτηση')->assertOk();
        $this->assertSame('{"format":1,"ready":false,"complete":true,"years":{}}', $response->getContent());
    }

    public function test_past_the_time_budget_it_is_not_complete(): void
    {
        $this->assertSame(['years' => [], 'complete' => false], Search::count(Archive::scan()['years'], ['q' => 'αιτηση'], 0.0));
        $this->assertSame(['years' => [2019 => 1, 2020 => 1], 'complete' => true], Search::count(Archive::scan()['years'], ['q' => 'αιτηση']));

        config(['archive.count_budget' => 0]);
        $this->get('/search/count?q=αιτηση')->assertOk()->assertJsonPath('complete', false);
        // nothing to search: complete, whatever the budget
        $this->get('/search/count')->assertJsonPath('complete', true);
    }

    public function test_only_numbers_come_back_never_stored_and_never_for_other_sites(): void
    {
        $response = $this->get('/search/count?q=αιτηση', ['Origin' => 'https://elsewhere.example'])->assertOk();
        $this->assertSame('application/json', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertNull($response->headers->get('Access-Control-Allow-Origin'));
        $this->assertStringNotContainsString('Αίτηση', $response->getContent());
        $this->post('/search/count', ['q' => 'x'])->assertStatus(405);
    }
}
