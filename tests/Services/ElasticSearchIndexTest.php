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

use Austral\ElasticSearchBundle\Event\ElasticSearchEvent;
use Austral\ElasticSearchBundle\Tests\Fixtures\ElasticSearch\TestElasticSearch;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class ElasticSearchIndexTest extends TestCase
{
  private const string EXISTS = 'HEAD /search-test';
  private const string CREATE = 'PUT /search-test';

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
    $this->elasticSearch->httpClient->respond(self::EXISTS, 404);
  }

  /**
   * The default analyzer drops the words of less than 3 letters: "fr" would never be found.
   */
  public function testTheLanguageIsNotAnalyzed(): void
  {
    $this->elasticSearch->createIndex();

    $body = $this->elasticSearch->httpClient->body(self::CREATE);
    self::assertSame(['properties' => ['language' => ['type' => 'keyword']]], $body['mappings'] ?? null);
    self::assertSame(3, $body['settings']['analysis']['filter']['3_5_edgegrams']['min_gram']);
    self::assertSame(['section: Elastic Search - Create index success'], $this->elasticSearch->messages);
  }

  public function testTheEventCanChangeTheMapping(): void
  {
    $this->elasticSearch->dispatcher->addListener(ElasticSearchEvent::EVENT_CREATE_INDEX, static function (ElasticSearchEvent $event): void {
      $parameters = $event->getElasticSearchParameters();
      self::assertSame('keyword', $parameters['body']['mappings']['properties']['language']['type'] ?? null);
      $parameters['body']['mappings']['properties']['language']['type'] = 'text';
      $parameters['body']['mappings']['properties']['price'] = ['type' => 'float'];
      $event->setElasticSearchParameters($parameters);
    });

    $this->elasticSearch->createIndex();

    self::assertSame(
      ['language' => ['type' => 'text'], 'price' => ['type' => 'float']],
      $this->elasticSearch->httpClient->body(self::CREATE)['mappings']['properties']
    );
  }

  public function testAnExistingIndexIsNotCreatedAgain(): void
  {
    $this->elasticSearch->httpClient->respond(self::EXISTS, 200);

    $this->elasticSearch->createIndex();

    self::assertSame([self::EXISTS], $this->elasticSearch->httpClient->requests);
  }
}
