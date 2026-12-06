<?php

declare(strict_types=1);

namespace flight\commands;

use flight\database\PdoWrapper;

class SampleDatabaseCommand extends AbstractBaseCommand
{
    /**
     * Construct
     *
     * @param array<string,mixed> $config JSON config from .runway-config.json
     */
    public function __construct(array $config)
    {
        parent::__construct('init:torrent-db', 'Creates the torrent SQLite database and tables.', $config);
    }

    /**
     * Executes the function
     *
     * @return void
     */
    public function execute()
    {
        $io = $this->app()->io();

        $databasePath = __DIR__ . '/../../database/torrent.sqlite';
        $schemaPath = __DIR__ . '/../../database/schema.sql';
        $databaseDirectory = dirname($databasePath);

        if (!is_dir($databaseDirectory) && !mkdir($databaseDirectory, 0775, true) && !is_dir($databaseDirectory)) {
            throw new \RuntimeException('Unable to create the database directory.');
        }

        $PdoWrapper = new PdoWrapper('sqlite:' . $databasePath);
        $PdoWrapper->exec('PRAGMA foreign_keys = ON');

        $io->info('Creating tables...');
        $schema = file_get_contents($schemaPath);
        if ($schema === false) {
            throw new \RuntimeException('Unable to read the SQLite schema file.');
        }
        $PdoWrapper->exec($schema);
        $io->ok('Tables created!', true);
    }
}