<?php

namespace App\Console\Commands;

use App\Models\ReplyTemplate;
use Database\Seeders\ReplyTemplateSeeder;
use Illuminate\Console\Command;

class SeedBotTemplatesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bot:seed-templates {--fresh : Truncate existing reply_templates before seeding}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed the reply_templates table with standard áscents FRAGRANCE booth packages, pricing, and scent accords supporting {name} placeholders';

    /**
     * Execute the console command.
     */
    public function handle(ReplyTemplateSeeder $seeder): int
    {
        if ($this->option('fresh')) {
            ReplyTemplate::query()->delete();
            $this->components->info('Cleared existing reply_templates records.');
        }

        $seeder->run();

        $count = ReplyTemplate::count();
        $this->components->info("Seeded áscents FRAGRANCE reply templates successfully ({$count} total templates in database).");

        return self::SUCCESS;
    }
}

