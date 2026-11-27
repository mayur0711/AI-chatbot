<?php

namespace App\Services\Crawler;

class RobotsTxtParser
{
    /** @var list<string> */
    private array $disallowedPrefixes = [];

    public static function parse(string $robotsTxt): self
    {
        $parser = new self;
        $applies = false;

        foreach (preg_split('/\r\n|\r|\n/', $robotsTxt) ?: [] as $rawLine) {
            $line = trim((string) preg_replace('/#.*$/', '', $rawLine));
            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }

            [$directive, $value] = array_map('trim', explode(':', $line, 2));
            $directive = strtolower($directive);

            if ($directive === 'user-agent') {
                $applies = $value === '*';

                continue;
            }

            if ($applies && $directive === 'disallow' && $value !== '') {
                $parser->disallowedPrefixes[] = $value;
            }
        }

        return $parser;
    }

    public function isAllowed(string $url): bool
    {
        $path = (string) (parse_url($url, PHP_URL_PATH) ?: '/');

        foreach ($this->disallowedPrefixes as $prefix) {
            if ($prefix === '/') {
                return false;
            }
            if (str_starts_with($path, $prefix)) {
                return false;
            }
        }

        return true;
    }
}
