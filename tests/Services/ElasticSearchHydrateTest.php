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

use Austral\Contracts\Entity\EntityInterface;
use Austral\ElasticSearchBundle\Event\ElasticSearchSelectObjectsEvent;
use Austral\ElasticSearchBundle\Tests\Fixtures\ElasticSearch\TestElasticSearch;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Article;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Page;
use Austral\ElasticSearchBundle\Tests\Fixtures\Repository\PagedRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The objects are read by pages of 1000 until an empty page: the count is only a message.
 */
final class ElasticSearchHydrateTest extends TestCase
{
  /**
   * @var TestElasticSearch
   */
  private TestElasticSearch $elasticSearch;

  /**
   * @var PagedRepository
   */
  private PagedRepository $repository;

  /**
   * @return iterable<string, array{int}>
   */
  public static function wrongCounts(): iterable
  {
    yield 'more counted than selected' => [5];
    yield 'less counted than selected' => [1];
    yield 'nothing counted' => [0];
  }

  #[DataProvider('wrongCounts')]
  public function testItEndsWhenTheCountIsNotTheSelection(int $count): void
  {
    $this->createElasticSearch(Article::class, [new Article('1', 'One'), new Article('2', 'Two')], $count);

    $this->elasticSearch->hydrate();

    self::assertSame(['article_1', 'article_2'], array_keys($this->elasticSearch->httpClient->documents()));
    self::assertContains("section: Elastic Search - Objects 2 / {$count}", $this->elasticSearch->messages);
  }

  public function testEveryPageIsRead(): void
  {
    $articles = array_map(static fn (int $id): Article => new Article((string) $id, 'Title'), range(1, 1001));
    $this->createElasticSearch(Article::class, $articles, 1200);

    $this->elasticSearch->hydrate();

    self::assertCount(1001, $this->elasticSearch->httpClient->documents());
    self::assertCount(2, $this->elasticSearch->httpClient->requests);
    self::assertSame([0, 1000, 2000], $this->repository->offsets);
  }

  /**
   * Without order, a database can skip or repeat rows from one page to another. The order of a listener comes first.
   */
  public function testThePagesAreSortedById(): void
  {
    $this->createElasticSearch(Article::class, [new Article('1', 'One')], 1);
    $this->elasticSearch->hydrate();
    self::assertSame(['root.id ASC', 'root.id ASC'], $this->repository->orders);
    self::assertSame('', $this->repository->countOrder);

    $this->createElasticSearch(Article::class, [new Article('1', 'One')], 1);
    $this->elasticSearch->dispatcher->addListener(ElasticSearchSelectObjectsEvent::EVENT_QUERY_BUILDER, static function (ElasticSearchSelectObjectsEvent $event): void {
      if (!$event->getIsCount())
      {
        $event->getQueryBuilder()?->orderBy('root.title', 'DESC');
      }
    });
    $this->elasticSearch->hydrate();
    self::assertSame(['root.title DESC, root.id ASC', 'root.title DESC, root.id ASC'], $this->repository->orders);
    self::assertSame('', $this->repository->countOrder);
  }

  public function testATranslatedObjectHasOneDocumentByLanguage(): void
  {
    $this->createElasticSearch(Page::class, [new Page('1', ['fr' => 'Accueil', 'en' => 'Home']), new Page('2', ['fr' => 'Contact'])], 2);

    $this->elasticSearch->hydrate();

    self::assertSame(
      ['page_1_fr' => 'Accueil', 'page_1_en' => 'Home', 'page_2_fr' => 'Contact'],
      array_map(static fn (array $document): mixed => $document['title'], $this->elasticSearch->httpClient->documents())
    );
  }

  /**
   * An empty bulk request is an error for Elasticsearch.
   */
  public function testAPageWithoutDocumentSendsNothing(): void
  {
    $this->createElasticSearch(Page::class, [new Page('1')], 1);

    $this->elasticSearch->hydrate();

    self::assertSame([], $this->elasticSearch->httpClient->requests);
  }

  /**
   * @param class-string                  $entityClass
   * @param list<EntityInterface<object>> $objects
   * @param int                           $count
   *
   * @return void
   */
  private function createElasticSearch(string $entityClass, array $objects, int $count): void
  {
    $entityManager = $this->createStub(EntityManagerInterface::class);
    $this->repository = new PagedRepository($entityManager, $entityClass, $objects, $count);
    $entityManager->method('getRepository')->willReturn($this->repository);
    $this->elasticSearch = new TestElasticSearch($entityManager, [$entityClass]);
  }
}
