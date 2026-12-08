<?php

declare(strict_types=1);

namespace Twini\Workbench;

/** Read-only access to the organization's repositories through the REST API. */
final class GitHubApi implements Source
{
    private const API = 'https://api.github.com';

    public function __construct(private readonly string $org, private readonly string $token)
    {
    }

    public function repositories(): array
    {
        return array_map(fn (array $r) => [
            'name' => $r['name'],
            'private' => $r['private'],
            'archived' => $r['archived'],
            'fork' => $r['fork'],
        ], $this->paginate(sprintf('/orgs/%s/repos?type=all&per_page=100', $this->org)));
    }

    public function languages(string $repository): array
    {
        return $this->get(sprintf('/repos/%s/%s/languages', $this->org, $repository))[1] ?? [];
    }

    public function commitDates(string $repository, \DateTimeImmutable $since): array
    {
        $path = sprintf('/repos/%s/%s/commits?per_page=100&since=%s', $this->org, $repository, $since->format('Y-m-d\TH:i:s\Z'));
        $dates = [];
        foreach ($this->paginate($path) as $commit) {
            $login = $commit['author']['login'] ?? '';
            $name = $commit['commit']['author']['name'] ?? '';
            if (str_ends_with($login, '[bot]') || str_ends_with($name, '[bot]')) {
                continue;
            }
            $dates[] = new \DateTimeImmutable($commit['commit']['author']['date']);
        }

        return $dates;
    }

    /** @return list<array<string, mixed>> */
    private function paginate(string $path): array
    {
        $items = [];
        $url = self::API.$path;
        while ($url !== null) {
            [$headers, $page] = $this->get($url);
            $items = [...$items, ...($page ?? [])];
            $url = preg_match('/<([^>]+)>;\s*rel="next"/', $headers['link'] ?? '', $m) ? $m[1] : null;
        }

        return $items;
    }

    /** @return array{array<string, string>, ?array<mixed>} */
    private function get(string $url): array
    {
        $url = str_starts_with($url, 'http') ? $url : self::API.$url;
        $body = @file_get_contents($url, false, stream_context_create(['http' => [
            'header' => implode("\r\n", [
                'Authorization: Bearer '.$this->token,
                'Accept: application/vnd.github+json',
                'X-GitHub-Api-Version: 2022-11-28',
                'User-Agent: agence-twini-workbench',
            ]),
            'ignore_errors' => true,
            'timeout' => 30,
        ]]));

        $raw = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
        $status = (int) (preg_match('#^HTTP/\S+\s+(\d{3})#', $raw[0] ?? '', $m) ? $m[1] : 0);
        $headers = [];
        foreach (array_slice($raw, 1) as $line) {
            [$key, $value] = array_pad(explode(':', $line, 2), 2, '');
            $headers[strtolower(trim($key))] = trim($value);
        }

        // 409: empty repository, no commits yet.
        if ($status === 409) {
            return [$headers, []];
        }
        if ($status !== 200 || $body === false) {
            throw new \RuntimeException(sprintf('GitHub API answered %d for %s', $status, $url));
        }

        return [$headers, json_decode($body, true, flags: JSON_THROW_ON_ERROR)];
    }
}
