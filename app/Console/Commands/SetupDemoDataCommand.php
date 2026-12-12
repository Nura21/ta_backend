<?php

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

class SetupDemoDataCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'ta:setup {--fresh : Drop all tables and re-run migrations before seeding}';

    /**
     * @var string
     */
    protected $description = 'Run migrations and seed demo data for the Digital Book Catalog Platform';

    public function handle(): int
    {
        $isFresh = (bool) $this->option('fresh');

        $this->info($isFresh ? 'Dropping all tables and running fresh migrations...' : 'Running database migrations...');

        $migrateExitCode = $this->call($isFresh ? 'migrate:fresh' : 'migrate', [
            '--force' => true,
        ]);

        if ($migrateExitCode !== self::SUCCESS) {
            $this->error('Database migration failed.');

            return self::FAILURE;
        }

        $this->info('Seeding demo data (Users, Authors, Publishers, Books)...');

        $seedExitCode = $this->call('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ]);

        if ($seedExitCode !== self::SUCCESS) {
            $this->error('Database seeding failed.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Digital Book Catalog Platform setup completed successfully!');
        $this->table(
            ['Role', 'Email', 'Password'],
            [
                ['Admin', 'admin@catalog.test', 'Password123!'],
                ['Editor', 'editor@catalog.test', 'Password123!'],
            ]
        );

        return self::SUCCESS;
    }
}
