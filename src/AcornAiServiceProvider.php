<?php

namespace Roots\AcornAi;

use Illuminate\Support\ServiceProvider;
use Roots\AcornAi\Abilities\Ability;
use Roots\AcornAi\Console\Commands\AbilityListCommand;
use Roots\AcornAi\Console\Commands\MakeAbilityCommand;

class AcornAiServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ai-wordpress.php', 'ai-wordpress');

        $this->populateEnvironment();
    }

    /**
     * Populate environment variables from AI provider config
     * so WordPress AI provider plugins can access them.
     */
    protected function populateEnvironment(): void
    {
        $providers = [
            'anthropic' => 'ANTHROPIC_API_KEY',
            'gemini' => 'GOOGLE_API_KEY',
            'openai' => 'OPENAI_API_KEY',
        ];

        foreach ($providers as $provider => $envVar) {
            $key = $this->app['config']->get("ai.providers.{$provider}.key");

            if ($key && ! getenv($envVar)) {
                putenv("{$envVar}={$key}");
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeAbilityCommand::class,
                AbilityListCommand::class,
            ]);

            $this->publishes([
                __DIR__ . '/../config/ai-wordpress.php' => $this->app->configPath('ai-wordpress.php'),
            ], ['ai-wordpress', 'ai-wordpress-config']);

            $this->publishes([
                __DIR__ . '/../stubs/ability.stub' => $this->app->basePath('stubs/ability.stub'),
            ], 'ai-stubs');
        }

        if (! function_exists('wp_register_ability')) {
            return;
        }

        $this->registerCategories();
        $this->registerAbilities();
    }

    /**
     * Register configured ability categories with the WordPress Abilities API.
     */
    protected function registerCategories(): void
    {
        add_action('wp_abilities_api_categories_init', function (): void {
            foreach ($this->app['config']->get('ai-wordpress.categories', []) as $slug => $category) {
                if (wp_has_ability_category($slug)) {
                    continue;
                }

                wp_register_ability_category($slug, $category);
            }
        });
    }

    /**
     * Register configured abilities with the WordPress Abilities API.
     */
    protected function registerAbilities(): void
    {
        add_action('wp_abilities_api_init', function (): void {
            foreach ($this->app['config']->get('ai-wordpress.abilities', []) as $abilityClass) {
                /** @var Ability $ability */
                $ability = $this->app->make($abilityClass);

                wp_register_ability($ability->name(), array_filter(
                    [
                        'label' => $ability->label(),
                        'description' => $ability->description(),
                        'execute_callback' => fn (mixed $input = null) => $ability->execute($input ?? []),
                        'permission_callback' => $ability->permission(...),
                        'category' => $ability->category(),
                        'input_schema' => $ability->inputSchema() ?: null,
                        'output_schema' => $ability->outputSchema() ?: null,
                        'meta' => $ability->meta() ?: null,
                    ],
                    fn ($value) => $value !== null,
                ));
            }
        });
    }
}
