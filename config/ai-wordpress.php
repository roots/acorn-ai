<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Abilities
    |--------------------------------------------------------------------------
    |
    | Here you may register the ability classes that should be registered with
    | the WordPress Abilities API (requires WordPress 6.9+). Each class should
    | extend Roots\AcornAi\Abilities\Ability and will be resolved through
    | Laravel's service container, giving your abilities full dependency
    | injection support.
    |
    */

    'abilities' => [
        // \App\Ai\Abilities\MyAbility::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Ability Categories
    |--------------------------------------------------------------------------
    |
    | Every ability must belong to a registered category. WordPress registers
    | "site" and "user" (plus "content" on 7.2+). Register your own here,
    | keyed by slug. Categories that already exist are skipped.
    |
    */

    'categories' => [
        // 'app' => [
        //     'label' => 'App',
        //     'description' => 'Abilities provided by this application.',
        // ],
    ],

];
