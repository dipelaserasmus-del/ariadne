<?php

namespace App\Console\Commands;

use App\Archive\CopyCheck;
use Illuminate\Console\Command;

/**
 * AR03: the archive and its second copy, every file of every year (CopyCheck). --if-due: only when the schedule says
 * so (the scheduler container asks every hour). ./ariadne.sh check-copies runs it at once.
 */
class CheckCopiesCommand extends Command
{
    protected $signature = 'ariadne:check-copies {--quick : μόνο μεγέθη, χωρίς SHA-256} {--if-due : μόνο αν είναι η ώρα του (το scheduler)}';

    protected $description = 'Έλεγχος του αρχείου και του δεύτερου αντιγράφου του, κάθε αρχείο κάθε έτους';

    public function handle(CopyCheck $check): int
    {
        if ($this->option('if-due') && ! CopyCheck::due()) {
            return self::SUCCESS;
        }
        if (CopyCheck::running() !== null) {
            $this->line('Τρέχει ήδη ένας έλεγχος.');

            return self::SUCCESS;
        }
        $result = $check->run((bool) $this->option('quick'));
        foreach ($result['problems'] as $p) {
            $this->error('✗ '.$p);
        }
        foreach ($result['years'] as $year => $e) {
            $status = $e['problems'] === [] ? '✓' : '✗';
            $this->line("$status $year: αρχείο {$e['archive']}, δεύτερο αντίγραφο {$e['copy']}");
            foreach ($e['problems'] as $p) {
                $this->line('  - '.$p);
            }
        }
        $this->line($result['ok'] ? 'Όλα σωστά.' : 'Βρέθηκαν προβλήματα: δείτε τη σελίδα «Κατάσταση».');

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
