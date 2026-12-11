<?php

namespace App\Platform\Support;

use Illuminate\Support\Str;

/**
 * Finds the brand logo for a technology as someone would type it:
 * "Livewire 4", "Alpine.js", "Lucide Icons".
 */
final class TechLogo
{
    /** Other names, and tools without a logo of their own that borrow their family's. */
    private const ALIASES = [
        'actions' => 'githubactions', 'alpine' => 'alpinedotjs', 'artisan' => 'laravel', 'bash' => 'gnubash',
        'blade' => 'laravel', 'claudecode' => 'claude', 'compose' => 'docker', 'eloquent' => 'laravel', 'expressdotjs' => 'express',
        'gemini' => 'googlegemini', 'golang' => 'go', 'gsap' => 'greensock', 'html' => 'html5', 'java' => 'openjdk',
        'js' => 'javascript', 'k8s' => 'kubernetes', 'kafka' => 'apachekafka', 'mongo' => 'mongodb', 'nestdotjs' => 'nestjs',
        'next' => 'nextdotjs', 'node' => 'nodedotjs', 'phpunit' => 'php', 'pint' => 'laravel', 'postgres' => 'postgresql',
        'rails' => 'rubyonrails', 'shadcn' => 'shadcnui', 'springboot' => 'spring', 'tailwind' => 'tailwindcss',
        'three' => 'threedotjs', 'traefik' => 'traefikproxy', 'ts' => 'typescript', 'vue' => 'vuedotjs',
    ];

    /** Everyday words, matched only when they are the whole name. */
    private const WORDS = ['actions', 'bun', 'compose', 'express', 'framer', 'go', 'linear', 'next', 'node', 'railway', 'render', 'rust', 'spring', 'swift', 'three'];

    /** @return array{slug: string, color: string, path: string}|null */
    public static function find(string $name): ?array
    {
        static $logos;
        $logos ??= require __DIR__.'/logos.php';

        $name = preg_replace('/\s*v?\d+(\.\w+)*$/', '', Str::lower(trim($name)));
        $words = preg_split('/[^a-z0-9.]+/', $name, flags: PREG_SPLIT_NO_EMPTY);

        foreach ([implode('', $words), ...array_diff($words, self::WORDS)] as $key) {
            $key = str_replace('.', 'dot', $key);
            $slug = self::ALIASES[$key] ?? $key;

            if (isset($logos[$slug])) {
                return ['slug' => $slug, 'color' => $logos[$slug][0], 'path' => $logos[$slug][1]];
            }
        }

        return null;
    }
}
