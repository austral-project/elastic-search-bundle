<?php

/*
 * This file is part of the Austral ElasticSearch Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\ElasticSearchBundle\Tests\Fixtures\ElasticSearch;

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * HTTP client of the Elasticsearch client of the tests: no server is contacted, the requests are kept with their body
 * and the answers can be chosen by request.
 */
final class RecordingHttpClient implements ClientInterface
{
  /**
   * @var list<string> "METHOD path"
   */
  public array $requests = [];

  /**
   * @var list<string> Body of each request, in the same order
   */
  public array $bodies = [];

  /**
   * @var list<string> Query string of each request, in the same order
   */
  public array $queries = [];

  /**
   * @var array<string, array{int, string}> Status and body of the answers, by "METHOD path"
   */
  private array $responses = [];

  /**
   * Chooses the answer to a request.
   *
   * @param string               $request "METHOD path"
   * @param int                  $status
   * @param array<string, mixed> $body
   *
   * @return void
   */
  public function respond(string $request, int $status, array $body = []): void
  {
    $this->responses[$request] = [$status, json_encode($body, \JSON_THROW_ON_ERROR)];
  }

  /**
   * {@inheritDoc}
   */
  public function sendRequest(RequestInterface $request): ResponseInterface
  {
    $key = $request->getMethod().' '.$request->getUri()->getPath();
    $body = (string) $request->getBody();
    $this->requests[] = $key;
    $this->bodies[] = $body;
    $this->queries[] = $request->getUri()->getQuery();
    [$status, $content] = $this->responses[$key] ?? [200, $this->defaultContent($key, $body)];

    return new Response($status, ['X-Elastic-Product' => 'Elasticsearch', 'Content-Type' => 'application/json'], $content);
  }

  /**
   * Decoded JSON body of the only request sent with this key.
   *
   * @param string $request "METHOD path"
   *
   * @return array<string, mixed>
   *
   * @throws \LogicException
   */
  public function body(string $request): array
  {
    $indexes = array_keys($this->requests, $request, true);
    if (1 !== \count($indexes))
    {
      throw new \LogicException(sprintf('"%s" was sent %d time(s).', $request, \count($indexes)));
    }

    return json_decode($this->bodies[$indexes[0]], true, flags: \JSON_THROW_ON_ERROR);
  }

  /**
   * Documents sent by the bulk requests, by id.
   *
   * @return array<string, array<string, mixed>>
   */
  public function documents(): array
  {
    $documents = [];
    foreach ($this->requests as $index => $request)
    {
      if (!str_ends_with($request, '/_bulk'))
      {
        continue;
      }
      foreach (array_chunk($this->lines($this->bodies[$index]), 2) as [$action, $values])
      {
        $documents[$action['index']['_id']] = $values;
      }
    }

    return $documents;
  }

  /**
   * @param string $request
   * @param string $body
   *
   * @return string
   */
  private function defaultContent(string $request, string $body): string
  {
    if (!str_ends_with($request, '/_bulk'))
    {
      return '{}';
    }
    $items = [];
    foreach (array_chunk($this->lines($body), 2) as [$action])
    {
      $items[] = ['index' => ['_id' => $action['index']['_id'], 'result' => 'created', 'status' => 201]];
    }

    return json_encode(['errors' => false, 'items' => $items], \JSON_THROW_ON_ERROR);
  }

  /**
   * @param string $body
   *
   * @return list<array<string, mixed>>
   */
  private function lines(string $body): array
  {
    $lines = [];
    foreach (array_filter(explode("\n", $body)) as $line)
    {
      $lines[] = json_decode($line, true, flags: \JSON_THROW_ON_ERROR);
    }

    return $lines;
  }
}
