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

use Austral\ElasticSearchBundle\Attribute\ElasticSearchField;
use Austral\ElasticSearchBundle\Configuration\ElasticSearchConfiguration;
use Austral\ElasticSearchBundle\EventSubscriber\ElasticSearchSelectObjectsEventSubscriber;
use Austral\ElasticSearchBundle\Mapping\ElasticSearchMapping;
use Austral\ElasticSearchBundle\Services\ElasticSearch;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Article;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Page;
use Austral\EntityBundle\EntityAttributes\EntitiesAttributes;
use Austral\EntityBundle\EntityManager\EntityManager;
use Austral\EntityBundle\Mapping\EntityMapping;
use Austral\EntityBundle\Mapping\Mapping;
use Austral\ToolsBundle\Services\Debug;
use Doctrine\ORM\EntityManagerInterface;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * The real service with a recording HTTP client: the messages are kept. The entities given are mapped, with their title
 * as a field.
 */
final class TestElasticSearch extends ElasticSearch
{
  /**
   * @var RecordingHttpClient
   */
  public readonly RecordingHttpClient $httpClient;

  /**
   * @var EventDispatcher
   */
  public readonly EventDispatcher $dispatcher;

  /**
   * @var list<string> "type: message"
   */
  public array $messages = [];

  /**
   * @var Client
   */
  private readonly Client $testClient;

  /**
   * TestElasticSearch constructor.
   *
   * @param EntityManagerInterface $doctrineEntityManager
   * @param list<class-string>     $entityClasses
   */
  public function __construct(EntityManagerInterface $doctrineEntityManager, array $entityClasses = [Article::class, Page::class])
  {
    $this->httpClient = new RecordingHttpClient();
    $this->testClient = ClientBuilder::create()->setHttpClient($this->httpClient)->setHosts(['http://elasticsearch.test:9200'])->build();
    $this->dispatcher = new EventDispatcher();
    $this->dispatcher->addSubscriber(new ElasticSearchSelectObjectsEventSubscriber());

    $entityManager = new EntityManager($doctrineEntityManager, $this->dispatcher);
    $entitiesAttributes = new \ReflectionClass(EntitiesAttributes::class)->newInstanceWithoutConstructor();
    $mapping = new Mapping($entityManager, new Debug(), $this->dispatcher, static fn (): EntitiesAttributes => $entitiesAttributes);
    foreach ($entityClasses as $entityClass)
    {
      $slugger = strtolower(new \ReflectionClass($entityClass)->getShortName());
      $elasticSearchMapping = new ElasticSearchMapping($slugger);
      $elasticSearchMapping->addFieldAttribute(new ElasticSearchField(ElasticSearchField::NAME_TITLE, 'title'));
      $mapping->addEntityMapping($entityClass, new EntityMapping($entityClass, $slugger)->addEntityClassMapping($elasticSearchMapping));
    }

    parent::__construct($this->dispatcher, $entityManager, new ElasticSearchConfiguration(['index_name' => 'search-test']), $mapping, sys_get_temp_dir(), 'test');
  }

  /**
   * {@inheritDoc}
   */
  public function getClient(): Client
  {
    return $this->testClient;
  }

  /**
   * {@inheritDoc}
   */
  protected function viewMessage(string $message, ?string $type = self::MESSAGE_TYPE_SECTION, bool $viewMessage = true): static
  {
    $this->messages[] = "{$type}: {$message}";

    return $this;
  }
}
