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

namespace Austral\ElasticSearchBundle\Tests\Services;

use Austral\ElasticSearchBundle\Tests\Fixtures\ElasticSearch\TestElasticSearch;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ElasticSearchSearchTest extends TestCase
{
  private const string SEARCH = 'POST /search-test/_search';
  private const string COUNT = 'POST /search-test/_count';

  /**
   * @var TestElasticSearch
   */
  private TestElasticSearch $elasticSearch;

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void
  {
    $this->elasticSearch = new TestElasticSearch($this->createStub(EntityManagerInterface::class));
    $this->elasticSearch->httpClient->respond(self::COUNT, 200, ['count' => 0]);
    $this->elasticSearch->httpClient->respond(self::SEARCH, 200, ['hits' => ['total' => ['value' => 0, 'relation' => 'eq'], 'max_score' => null, 'hits' => []]]);
  }

  /**
   * @return iterable<string, array{string}>
   */
  public static function typedQueries(): iterable
  {
    yield 'words' => ['page de contact'];
    yield 'quote alone' => ['"contact'];
    yield 'parenthesis alone' => ['contact ('];
    yield 'slash' => ['24/7'];
    yield 'empty' => [''];
  }

  /**
   * The text goes unchanged in a query without syntax: Elasticsearch has nothing to reject.
   */
  #[DataProvider('typedQueries')]
  public function testTheWordsTypedAreSearchedWithoutSyntax(string $query): void
  {
    $this->elasticSearch->searchByQuery($query);

    $expected = ['bool' => ['must' => ['multi_match' => ['query' => $query, 'fields' => ['*'], 'operator' => 'and', 'lenient' => true]]]];
    self::assertSame($expected, $this->elasticSearch->httpClient->body(self::COUNT)['query']);
    self::assertSame($expected, $this->elasticSearch->httpClient->body(self::SEARCH)['query']);
  }

  public function testTheLanguageIsAnExactFilter(): void
  {
    $this->elasticSearch->searchByQuery('contact', language: 'fr');

    self::assertSame(['term' => ['language' => 'fr']], $this->elasticSearch->httpClient->body(self::COUNT)['query']['bool']['filter']);
    self::assertSame(['term' => ['language' => 'fr']], $this->elasticSearch->httpClient->body(self::SEARCH)['query']['bool']['filter']);
  }

  /**
   * The number of results is the total, not the size of the page.
   */
  public function testAPageOfResults(): void
  {
    $this->elasticSearch->httpClient->respond(self::COUNT, 200, ['count' => 12]);
    $this->elasticSearch->httpClient->respond(self::SEARCH, 200, [
      'took' => 7,
      'timed_out' => false,
      '_shards' => ['total' => 1, 'successful' => 1, 'skipped' => 0, 'failed' => 0],
      'hits' => [
        'total' => ['value' => 12, 'relation' => 'eq'],
        'max_score' => null,
        'hits' => [[
          '_index' => 'search-test',
          '_id' => 'page_1_fr',
          '_score' => null,
          '_source' => ['title' => 'Contact', 'language' => 'fr', 'object_id' => '1', 'object_classname' => 'App\Entity\Page', 'update' => 1766534400],
          'sort' => [1766534400],
        ]],
      ],
    ]);

    $results = $this->elasticSearch->searchByQuery('contact', 10, 5, sort: [['update' => 'desc']]);

    $body = $this->elasticSearch->httpClient->body(self::SEARCH);
    self::assertSame([['update' => 'desc']], $body['sort']);
    self::assertSame([self::COUNT, self::SEARCH], $this->elasticSearch->httpClient->requests);
    self::assertSame(['', 'from=10&size=5'], $this->elasticSearch->httpClient->queries);
    self::assertSame(12.0, $results->getNbResults());
    self::assertCount(1, $results->getSearchObjects());
    self::assertSame('Contact', $results->getSearchObjects()[0]->getTitle());
    self::assertNull($results->getSearchObjects()[0]->getScore());
  }

  /**
   * The excerpts are displayed as raw HTML: the text must be escaped by Elasticsearch.
   */
  public function testTheDefaultHighlightEscapesTheText(): void
  {
    $this->elasticSearch->searchByQuery('contact');

    $highlight = $this->elasticSearch->httpClient->body(self::SEARCH)['highlight'];
    self::assertSame('html', $highlight['encoder'] ?? null);
    self::assertSame(['title', 'ref_h1', 'ref_title', 'content'], array_keys($highlight['fields']));
    self::assertArrayNotHasKey('highlight', $this->elasticSearch->httpClient->body(self::COUNT));
  }

  public function testAChosenHighlightIsKept(): void
  {
    $highlight = ['fields' => ['title' => ['number_of_fragments' => 1]]];
    $this->elasticSearch->searchByQuery('contact', body: ['highlight' => $highlight]);

    self::assertSame($highlight, $this->elasticSearch->httpClient->body(self::SEARCH)['highlight']);
  }

  /**
   * The advanced syntax goes through searchByFiltres(): the query is sent as it is given.
   */
  public function testTheFiltersAreSentUnchanged(): void
  {
    $filters = ['query_string' => ['query' => 'title:contact OR "about us"']];
    $this->elasticSearch->searchByFiltres($filters);

    self::assertSame($filters, $this->elasticSearch->httpClient->body(self::SEARCH)['query']);
  }
}
