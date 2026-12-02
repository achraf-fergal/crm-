<?php

namespace App\Console\Commands;

use App\Ai\Agents\PublicRealEstateAssistant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatbotProviderSmokeTest extends Command
{
    protected $signature = 'chatbot:provider-smoke-test
                            {--provider= : Provider to test (openai or gemini)}
                            {--model= : Compatible text model to test}
                            {--check=both : Tool check to run (property, project, or both)}
                            {--live : Explicitly authorize a real provider request}';

    protected $description = 'Teste localement un fournisseur IA et les outils de recherche CRM du chatbot.';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Cette commande de diagnostic est désactivée en production.');

            return self::FAILURE;
        }

        if (! $this->option('live')) {
            $this->error('Aucun appel ne sera effectué sans l’option explicite --live.');

            return self::FAILURE;
        }

        $provider = $this->option('provider') ?: config('chatbot.ai.provider');
        $model = $this->option('model') ?: config('chatbot.ai.model');
        $check = $this->option('check');
        $providerKeys = [
            'openai' => config('ai.providers.openai.key'),
            'gemini' => config('ai.providers.gemini.key'),
        ];

        if (! is_string($provider) || ! array_key_exists($provider, $providerKeys)) {
            $this->error('Fournisseur non pris en charge. Choisissez openai ou gemini.');

            return self::FAILURE;
        }

        if (! is_string($model) || trim($model) === '') {
            $this->error('Un modèle compatible doit être indiqué avec --model ou CHATBOT_AI_MODEL.');

            return self::FAILURE;
        }

        if (! is_string($providerKeys[$provider]) || trim($providerKeys[$provider]) === '') {
            $this->error('La clé API du fournisseur sélectionné est absente de la configuration.');

            return self::FAILURE;
        }

        if (! in_array($check, ['property', 'project', 'both'], true)) {
            $this->error('Valeur --check invalide. Choisissez property, project ou both.');

            return self::FAILURE;
        }

        $checks = $check === 'both' ? ['property', 'project'] : [$check];
        $this->info("Test du fournisseur {$provider} avec le modèle {$model}.");
        $startedAt = microtime(true);
        $allPassed = true;

        foreach ($checks as $type) {
            $query = $type === 'property'
                ? 'Quels biens immobiliers sont actuellement disponibles ?'
                : 'Quels projets immobiliers sont actuellement publiés ?';
            $expectedTool = $type === 'property'
                ? 'SearchAvailableProperties'
                : 'SearchPublishedProjects';
            $checkStartedAt = microtime(true);

            try {
                $response = (new PublicRealEstateAssistant)
                    ->withoutSessionHistory()
                    ->prompt($query, provider: $provider, model: trim($model));

                $calledExpectedTool = $response->toolCalls->contains(
                    fn ($toolCall): bool => $toolCall->name === $expectedTool,
                );
                $completedExpectedTool = $response->toolResults->contains(
                    fn ($toolResult): bool => $toolResult->name === $expectedTool && $toolResult->successful(),
                );
                $hasFinalAnswer = is_string($response->text)
                && trim($response->text) !== '';
            
            $passed = $calledExpectedTool
                && $completedExpectedTool
                && $hasFinalAnswer;            } catch (Throwable $exception) {
                Log::warning('Chatbot provider smoke test failed.', [
                    'provider' => $provider,
                    'model' => trim($model),
                    'exception' => $exception::class,
                ]);
                $passed = false;
            }

            $allPassed = $allPassed && $passed;
            $elapsed = number_format(microtime(true) - $checkStartedAt, 2);
            $status = $passed ? 'RÉUSSI' : 'ÉCHEC';
            $this->line("{$expectedTool}: {$status} ({$elapsed} s)");
        }

        $elapsed = number_format(microtime(true) - $startedAt, 2);
        $this->line("Fournisseur: {$provider} | Durée totale: {$elapsed} s");

        return $allPassed ? self::SUCCESS : self::FAILURE;
    }
}
