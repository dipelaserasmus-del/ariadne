<?php

namespace Tests\Feature;

use App\Archive\CopyCheck;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Tests\Support\ArchiveSample;
use Tests\TestCase;

/**
 * AR03 (owner, 2026-12-07): the archive and its second copy checked, every file of every year, on a schedule (every
 * ARCHIVE_CHECK_DAYS, at night) and when the system operator asks; the result on «Κατάσταση», a warning on every page
 * when it found problems, an e-mail if addresses are given. Nothing in either copy is ever changed.
 */
class CopyCheckTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        parent::setUp();
        $this->base = sys_get_temp_dir().'/ariadne-copy-'.bin2hex(random_bytes(4));
        mkdir($this->base.'/archive', 0777, true);
        ArchiveSample::write($this->base.'/archive');
        File::copyDirectory($this->base.'/archive', $this->base.'/copy');
        config(['archive.root' => $this->base.'/archive', 'archive.copy_root' => $this->base.'/copy', 'archive.checks_dir' => $this->base.'/checks',
            'archive.check_days' => 7, 'archive.check_from' => 20, 'archive.check_to' => 7, 'archive.notify' => '']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->base);
        parent::tearDown();
    }

    public function test_both_copies_whole(): void
    {
        $this->artisan('ariadne:check-copies')
            ->expectsOutputToContain('✓ 2020: αρχείο ok, δεύτερο αντίγραφο ok')
            ->expectsOutputToContain('Όλα σωστά.')
            ->assertSuccessful();
        $this->assertTrue(CopyCheck::last()['ok']);
        $this->get('/status')->assertOk()->assertSee('όλα σωστά')->assertSee($this->base.'/copy')->assertDontSee('id="check-warning"', false);
    }

    public function test_a_damaged_file_in_the_copy_a_missing_year_and_another_package_are_found(): void
    {
        $file = $this->base.'/copy/2019/files/2019-03/00004/1-Απόφαση.docx';
        file_put_contents($file, strrev(file_get_contents($file)));                     // damaged, same size
        File::deleteDirectory($this->base.'/copy/2020');                                  // a year not copied
        ArchiveSample::year($this->base.'/copy', 2018, [[1, '2018-01-02', 'Φ.1', 'x', null, null]], false);   // only in the copy

        $this->artisan('ariadne:check-copies')->expectsOutputToContain('Βρέθηκαν προβλήματα')->assertFailed();

        $years = CopyCheck::last()['years'];
        $this->assertSame(['ok', 'failed'], [$years[2019]['archive'], $years[2019]['copy']]);
        $this->assertStringContainsString('Δεύτερο αντίγραφο: Το αρχείο files/2019-03/00004/1-Απόφαση.docx άλλαξε ή χάλασε', implode("\n", $years[2019]['problems']));
        $this->assertSame('missing', $years[2020]['copy']);
        $this->assertSame('missing', $years[2018]['archive']);
        $this->get('/status')->assertSee('βρέθηκαν προβλήματα')->assertSee('✗ λείπει')->assertSee('✗ χαλασμένο');
        $this->get('/')->assertSee('Ο τελευταίος έλεγχος του αρχείου βρήκε προβλήματα.');   // every page warns
    }

    public function test_a_copy_of_another_package_and_damage_in_the_archive_itself(): void
    {
        file_put_contents($this->base.'/copy/2020/SHA256SUMS', "\n", FILE_APPEND);   // another (older) package
        unlink($this->base.'/archive/2019/README.txt');

        app(CopyCheck::class)->run();

        $years = CopyCheck::last()['years'];
        $this->assertSame('different', $years[2020]['copy']);
        $this->assertSame('failed', $years[2019]['archive']);
        $this->assertStringContainsString('Αρχείο: Λείπει το README.txt', implode("\n", $years[2019]['problems']));
    }

    public function test_no_second_copy_is_a_problem_said(): void
    {
        config(['archive.copy_root' => '']);
        app(CopyCheck::class)->run();
        $this->assertSame(['Δεν έχει οριστεί δεύτερο αντίγραφο του αρχείου (ARCHIVE_COPY_DIR).'], CopyCheck::last()['problems']);
        $this->get('/status')->assertSee('δεν έχει οριστεί (ARCHIVE_COPY_DIR)');
    }

    public function test_due_every_n_days_at_night_and_at_any_hour_once_twice_as_late(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 10:00'));
        $this->assertFalse(CopyCheck::due(), 'never checked, but office hours');
        $this->assertTrue(CopyCheck::due(CarbonImmutable::parse('2026-12-07 22:00')));
        $this->assertTrue(CopyCheck::due(CarbonImmutable::parse('2026-12-08 03:00')));

        app(CopyCheck::class)->run();   // a full check, finished «now», 2026-12-07 10:00 (a quick one does not count: review of AR03)
        $this->assertFalse(CopyCheck::due(CarbonImmutable::parse('2026-12-10 22:00')), 'three days later');
        $this->assertTrue(CopyCheck::due(CarbonImmutable::parse('2026-12-14 22:00')), 'seven days later, at night');
        $this->assertFalse(CopyCheck::due(CarbonImmutable::parse('2026-12-14 12:00')), 'seven days later, office hours');
        $this->assertTrue(CopyCheck::due(CarbonImmutable::parse('2026-12-21 12:00')), 'fourteen days: at any hour');

        $this->artisan('ariadne:check-copies', ['--if-due' => true])->assertSuccessful();   // 10:00, three hours later: not due
        $this->assertCount(1, CopyCheck::history());
    }

    public function test_a_year_only_in_the_copy_is_checked_too(): void
    {
        // review of AR03: the surviving copy is what the year would be put back from
        File::moveDirectory($this->base.'/archive/2020', $this->base.'/lost-2020');
        unlink($this->base.'/copy/2020/README.txt');

        app(CopyCheck::class)->run();

        $e = CopyCheck::last()['years'][2020];
        $this->assertSame(['missing', 'failed'], [$e['archive'], $e['copy']]);
        $this->assertStringContainsString('Δεύτερο αντίγραφο: Λείπει το README.txt', implode("\n", $e['problems']));
    }

    public function test_a_quick_check_neither_postpones_the_full_one_nor_clears_its_findings(): void
    {
        // review of AR03
        $this->travelTo(CarbonImmutable::parse('2026-12-01 22:00'));
        $file = $this->base.'/copy/2019/files/2019-03/00004/1-Απόφαση.docx';
        file_put_contents($file, strrev(file_get_contents($file)));   // same size: only a full check sees it
        app(CopyCheck::class)->run();
        $this->assertFalse(CopyCheck::lastFull()['ok']);

        $this->travelTo(CarbonImmutable::parse('2026-12-09 21:00'));
        app(CopyCheck::class)->run(quick: true);
        $this->assertTrue(CopyCheck::last()['ok'], 'the quick check sees nothing');
        $this->assertSame('Ο τελευταίος έλεγχος του αρχείου βρήκε προβλήματα.', CopyCheck::warning(), 'the full one still counts');
        $this->assertTrue(CopyCheck::due(CarbonImmutable::parse('2026-12-09 22:00')), 'the full check is due: the quick one does not postpone it');
        $this->get('/status')->assertSee('Τελευταίος πλήρης έλεγχος');
    }

    public function test_a_server_never_on_at_night_gets_its_first_check_by_day(): void
    {
        // review of AR03: never checked: from the first time the schedule asked
        $this->assertFalse(CopyCheck::due(CarbonImmutable::parse('2026-12-01 10:00')));
        $this->assertFalse(CopyCheck::due(CarbonImmutable::parse('2026-12-10 10:00')), 'nine days: still waiting for a night');
        $this->assertTrue(CopyCheck::due(CarbonImmutable::parse('2026-12-15 10:00')), 'fourteen days: by day');
    }

    public function test_the_administrators_are_told_by_e_mail_when_it_finds_problems(): void
    {
        config(['mail.default' => 'array', 'mail.from.address' => 'ariadne@school.test', 'archive.notify' => 'admin@school.test, second@school.test']);
        File::deleteDirectory($this->base.'/copy/2020');

        app(CopyCheck::class)->run();

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $email = $sent[0]->getOriginalMessage();
        $this->assertSame(['admin@school.test', 'second@school.test'], array_map(fn ($a) => $a->getAddress(), $email->getTo()));
        $this->assertStringContainsString('2020: Δεύτερο αντίγραφο: το έτος λείπει.', $email->getTextBody());

        app(CopyCheck::class)->run(quick: true);   // a later check that still finds it tells them again
        $this->assertCount(2, app('mailer')->getSymfonyTransport()->messages());
    }

    public function test_nothing_in_either_copy_changes(): void
    {
        $hash = fn (string $dir) => md5(json_encode(array_map(fn ($f) => hash_file('sha256', $f->getPathname()), File::allFiles($dir, true))));
        $before = [$hash($this->base.'/archive'), $hash($this->base.'/copy')];
        app(CopyCheck::class)->run();
        $this->assertSame($before, [$hash($this->base.'/archive'), $hash($this->base.'/copy')]);
    }
}
