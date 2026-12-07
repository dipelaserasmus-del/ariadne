<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\Support\ArchiveSample;
use Tests\TestCase;

/** AR02: `ariadne:check` (./ariadne.sh check): every package of the archive checked where it is, read-only */
class CheckCommandTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/ariadne-check-'.bin2hex(random_bytes(4));
        mkdir($this->root);
        ArchiveSample::write($this->root);
        config(['archive.root' => $this->root]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public function test_every_year_whole(): void
    {
        $this->artisan('ariadne:check')
            ->expectsOutputToContain('✓ 2020: 1 πρωτόκολλα, 1 αρχεία, όλα σωστά.')
            ->expectsOutputToContain('✓ 2019: 3 πρωτόκολλα, 5 αρχεία, όλα σωστά.')
            ->assertSuccessful();
    }

    public function test_a_changed_file_is_found_and_one_year_can_be_checked(): void
    {
        $file = $this->root.'/2019/files/2019-03/00004/1-Απόφαση.docx';
        file_put_contents($file, strrev(file_get_contents($file)));

        $this->artisan('ariadne:check', ['year' => 2019, '--quick' => true])->expectsOutputToContain('✓ 2019')->assertSuccessful();
        $this->artisan('ariadne:check', ['year' => 2019])->expectsOutputToContain('άλλαξε ή χάλασε')->assertFailed();
        $this->artisan('ariadne:check', ['year' => 2020])->assertSuccessful();
        $this->artisan('ariadne:check', ['year' => 1999])->expectsOutputToContain('δεν υπάρχει στο αρχείο')->assertFailed();
    }

    public function test_the_archive_folder_missing(): void
    {
        config(['archive.root' => $this->root.'/nowhere']);
        $this->artisan('ariadne:check')->expectsOutputToContain('δεν βρίσκεται')->assertFailed();
    }
}
