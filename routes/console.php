<?php

use Illuminate\Support\Facades\Schedule;

// AR03: the archive and its second copy checked, every file of every year, when due (CopyCheck::due(): every
// ARCHIVE_CHECK_DAYS, in the evening or at night). Asked every hour by the scheduler container; in the background.
Schedule::command('ariadne:check-copies --if-due')->hourly()->withoutOverlapping(1440)->runInBackground();
