<?php

/*
 * The archive folder: one package per protocol year, written by ΘΗΣΕΑΣ (docs/ARCHIVE-PACKAGE.md). In the containers
 * it is always /archive, mounted read-only from the host's ARCHIVE_DIR (.env, docker-compose.yml). Tests point it to
 * a temporary folder.
 */
return [
    'root' => env('ARCHIVE_ROOT', '/archive'),
];
