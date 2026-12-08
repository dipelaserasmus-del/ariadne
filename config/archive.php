<?php

/*
 * The archive folder: one package per protocol year, written by ΘΗΣΕΑΣ (docs/ARCHIVE-PACKAGE.md). In the containers
 * it is always /archive, mounted read-only from the host's ARCHIVE_DIR (.env, docker-compose.yml); its second copy
 * (AR03) /archive-copy from ARCHIVE_COPY_DIR. Tests point both to temporary folders.
 */
return [
    'root' => env('ARCHIVE_ROOT', '/archive'),
    // AR03: the second copy, and the scheduled check of both
    'copy_root' => env('ARCHIVE_COPY_ROOT', '/archive-copy'),
    'check_days' => (int) env('ARCHIVE_CHECK_DAYS', 7),
    'check_from' => (int) env('ARCHIVE_CHECK_FROM', 20),
    'check_to' => (int) env('ARCHIVE_CHECK_TO', 7),
    'notify' => env('ARCHIVE_CHECK_NOTIFY', ''),
    // AR05: /search/count stops after this many seconds (complete=false), below ΘΗΣΕΑΣ's 1 s wait for the answer
    'count_budget' => 0.8,
];
