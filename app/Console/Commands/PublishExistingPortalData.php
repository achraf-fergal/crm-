<?php

namespace App\Console\Commands;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PublishExistingPortalData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'portal:publish-existing-data
                            {--featured : Mettre en avant les 3 premiers projets et biens publiés}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Publie sur le portail les projets, tranches et biens existants.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        DB::transaction(function () {
            $this->publishProjects();
            $this->publishPhases();
            $this->publishProperties();

            if ($this->option('featured')) {
                $this->featureSomeRecords();
            }
        });

        $this->info('Données existantes publiées sur le portail.');

        return self::SUCCESS;
    }

    private function publishProjects(): void
    {
        $count = Project::query()
            ->where('status', true)
            ->where('is_published', false)
            ->update([
                'is_published' => true,
                'published_at' => now(),
            ]);

        $this->info("{$count} projet(s) publié(s).");
    }

    private function publishPhases(): void
    {
        $count = Phase::query()
            ->where('status', true)
            ->where('is_published', false)
            ->whereHas('project', function ($q) {
                $q->where('is_published', true);
            })
            ->update([
                'is_published' => true,
                'published_at' => now(),
            ]);

        $this->info("{$count} tranche(s) publiée(s).");
    }

    private function publishProperties(): void
    {
        $availableStatusId = PropertyStatus::where('code', 'available')->value('id');

        if (! $availableStatusId) {
            $this->warn('Aucun statut "available" trouvé. Aucun bien publié.');

            return;
        }

        $count = Property::query()
            ->where('is_published', false)
            ->where('property_status_id', $availableStatusId)
            ->whereHas('phase', function ($q) {
                $q->where('is_published', true)
                    ->where('status', true);
            })
            ->whereHas('phase.project', function ($q) {
                $q->where('is_published', true)
                    ->where('status', true);
            })
            ->update([
                'is_published' => true,
                'published_at' => now(),
            ]);

        $this->info("{$count} bien(s) publié(s).");
    }

    private function featureSomeRecords(): void
    {
        Project::query()
            ->where('is_published', true)
            ->where('is_featured', false)
            ->limit(3)
            ->update(['is_featured' => true]);

        Property::query()
            ->where('is_published', true)
            ->where('is_featured', false)
            ->limit(3)
            ->update(['is_featured' => true]);

        $this->info('Projets et biens mis en avant.');
    }
}
