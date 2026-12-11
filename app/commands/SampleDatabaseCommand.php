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
        $this->ensureSchemaColumns($PdoWrapper);
        $io->ok('Tables created!', true);
    }

    private function ensureSchemaColumns(PdoWrapper $database): void
    {
        $newColumns = [
            'torrents' => [
                'image_path' => 'TEXT',
                'torrent_file_path' => 'TEXT',
                'deleted_at' => 'TEXT',
            ],
            'users' => [
                'email_verified_at' => 'TEXT',
                'email_verification_token_hash' => 'TEXT',
                'email_verification_expires_at' => 'TEXT',
                'pending_email' => 'TEXT',
                'pending_email_verification_token_hash' => 'TEXT',
                'pending_email_verification_expires_at' => 'TEXT',
                'uploaded_bytes' => 'INTEGER NOT NULL DEFAULT 53687091200 CHECK (uploaded_bytes >= 0)',
                'downloaded_bytes' => 'INTEGER NOT NULL DEFAULT 1073741824 CHECK (downloaded_bytes >= 0)',
            ],
            'torrent_status_history' => [
                'actor_user_id' => 'INTEGER',
                'actor_username' => "TEXT NOT NULL DEFAULT 'Utilisateur supprimé'",
            ],
        ];

        foreach ($newColumns as $table => $columnsToAdd) {
            $columns = $database->query('PRAGMA table_info(' . $table . ')')->fetchAll(\PDO::FETCH_ASSOC);
            $existingColumns = array_column($columns, 'name');
            foreach ($columnsToAdd as $column => $definition) {
                if (!in_array($column, $existingColumns, true)) {
                    $database->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
                }
            }
        }

        $historyColumns = $database->query('PRAGMA table_info(torrent_status_history)')->fetchAll(\PDO::FETCH_ASSOC);
        $historyColumnNames = array_column($historyColumns, 'name');
        if (in_array('changed_by_user_id', $historyColumnNames, true)) {
            $database->exec(
                'UPDATE torrent_status_history
                 SET actor_user_id = COALESCE(actor_user_id, changed_by_user_id)
                 WHERE changed_by_user_id IS NOT NULL'
            );
        }
        $database->exec(
            "UPDATE torrent_status_history
             SET actor_username = COALESCE(
                 (SELECT username FROM users WHERE users.id = torrent_status_history.actor_user_id),
                 'Utilisateur supprimé'
             )
             WHERE actor_username = ''"
        );

        $database->exec(
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_users_pending_email
             ON users(pending_email)
             WHERE pending_email IS NOT NULL'
        );
    }
}