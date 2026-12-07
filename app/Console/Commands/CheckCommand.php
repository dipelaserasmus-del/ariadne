<?php

namespace App\Console\Commands;

use App\Archive\Archive;
use App\Archive\PackageChecker;
use Illuminate\Console\Command;

/**
 * Every year of the archive (or one) checked where it is: every file against its SHA256SUMS, the manifest, the
 * database (docs/ARCHIVE-PACKAGE.md). --quick: sizes only. Read-only. ./ariadne.sh check runs it.
 */
class CheckCommand extends Command
{
    protected $signature = 'ariadne:check {year? : ένα έτος (κενό: όλα)} {--quick : μόνο μεγέθη, χωρίς SHA-256}';

    protected $description = 'Έλεγχος των πακέτων του αρχείου: αρχεία, manifest, βάση';

    public function handle(PackageChecker $checker): int
    {
        $scan = Archive::scan();
        if (! $scan['ready']) {
            $this->error('✗ Ο φάκελος του αρχείου ('.Archive::root().') δεν βρίσκεται.');

            return self::FAILURE;
        }
        $years = array_keys($scan['years'] + $scan['problems']);
        rsort($years);
        if ($this->argument('year') !== null) {
            $years = array_values(array_filter($years, fn ($y) => $y === (int) $this->argument('year')));
            if (! $years) {
                $this->error('✗ Το έτος '.$this->argument('year').' δεν υπάρχει στο αρχείο.');

                return self::FAILURE;
            }
        }
        $bad = 0;
        foreach ($years as $year) {
            if (isset($scan['problems'][$year])) {
                $this->error("✗ $year: ".$scan['problems'][$year]);
                $bad++;

                continue;
            }
            $result = $checker->check(Archive::root().'/'.$year, ! $this->option('quick'));
            if ($result['ok']) {
                $c = $result['manifest']['counts'];
                $this->info("✓ $year: {$c['protocols']} πρωτόκολλα, {$c['files']} αρχεία, όλα σωστά".($this->option('quick') ? ' (μόνο μεγέθη)' : '').'.');
            } else {
                $bad++;
                $this->error("✗ $year:");
                foreach ($result['problems'] as $p) {
                    $this->line('  - '.$p);
                }
            }
        }

        return $bad ? self::FAILURE : self::SUCCESS;
    }
}
