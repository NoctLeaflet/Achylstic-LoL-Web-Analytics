<?php

namespace App\Services\Discord;

/**
 * Text helpers shared by the webhook notifications and the slash commands.
 */
final class DiscordText
{
    /** Escape Discord markdown so a name like "*Boss*" cannot change the formatting. */
    public static function escape(string $text): string
    {
        return preg_replace('/([\\\\*_~`|>#\[\]()])/', '\\\\$1', $text);
    }

    /**
     * A link to this site, or null when APP_URL is only reachable from this
     * computer (such a link would be useless in a Discord channel).
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function siteUrl(string $route, array $parameters = []): ?string
    {
        $host = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        $local = $host === ''
            || in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.localhost');

        return $local ? null : route($route, $parameters);
    }
}
