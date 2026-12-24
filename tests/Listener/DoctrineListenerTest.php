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

namespace Austral\ElasticSearchBundle\Tests\Listener;

use Austral\ElasticSearchBundle\Configuration\ElasticSearchConfiguration;
use Austral\ElasticSearchBundle\Listener\DoctrineListener;
use Austral\ElasticSearchBundle\Tests\Fixtures\ElasticSearch\TestElasticSearch;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Page;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\PageTranslate;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use PHPUnit\Framework\TestCase;

final class DoctrineListenerTest extends TestCase
{
  /**
   * @var EntityManagerInterface
   */
  private EntityManagerInterface $entityManager;

  /**
   * @var TestElasticSearch
   */
  private TestElasticSearch $elasticSearch;

  /**
   * @var Page
   */
  private Page $page;

  /**
   * @var PageTranslate
   */
  private PageTranslate $translate;

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void
  {
    $this->entityManager = $this->createStub(EntityManagerInterface::class);
    $this->elasticSearch = new TestElasticSearch($this->entityManager);
    $this->page = new Page('1', ['fr' => 'Accueil']);
    $this->translate = new PageTranslate('en', 'Home');
    $this->page->addTranslates($this->translate);
  }

  public function testNothingIsSentWhenElasticsearchIsDisabled(): void
  {
    $listener = $this->listener(false);

    $listener->postPersist(new PostPersistEventArgs($this->page, $this->entityManager));
    $listener->postUpdate(new PostUpdateEventArgs($this->page, $this->entityManager));
    $listener->preRemove(new PreRemoveEventArgs($this->page, $this->entityManager));
    $listener->preRemove(new PreRemoveEventArgs($this->translate, $this->entityManager));

    self::assertSame([], $this->elasticSearch->httpClient->requests);
  }

  public function testAnObjectWhichIsNotAnAustralEntityIsIgnored(): void
  {
    $this->listener()->postUpdate(new PostUpdateEventArgs(new \stdClass(), $this->entityManager));
    $this->listener()->preRemove(new PreRemoveEventArgs(new \stdClass(), $this->entityManager));

    self::assertSame([], $this->elasticSearch->httpClient->requests);
  }

  /**
   * The other languages stay in the index.
   */
  public function testATranslationRemovedDeletesOnlyItsDocument(): void
  {
    $this->listener()->preRemove(new PreRemoveEventArgs($this->translate, $this->entityManager));

    self::assertSame(['DELETE /search-test/_doc/page_1_en'], $this->elasticSearch->httpClient->requests);
  }

  public function testAnEntityRemovedDeletesTheDocumentOfEveryLanguage(): void
  {
    $this->listener()->preRemove(new PreRemoveEventArgs($this->page, $this->entityManager));

    self::assertSame(
      ['DELETE /search-test/_doc/page_1_fr', 'DELETE /search-test/_doc/page_1_en'],
      $this->elasticSearch->httpClient->requests
    );
  }

  public function testATranslationSavedIndexesItsEntity(): void
  {
    $this->listener()->postPersist(new PostPersistEventArgs($this->translate, $this->entityManager));
    self::assertSame(['page_1_fr', 'page_1_en'], array_keys($this->elasticSearch->httpClient->documents()));

    $this->elasticSearch->httpClient->requests = $this->elasticSearch->httpClient->bodies = [];
    $this->listener()->postUpdate(new PostUpdateEventArgs($this->translate, $this->entityManager));
    self::assertSame(['page_1_fr', 'page_1_en'], array_keys($this->elasticSearch->httpClient->documents()));
  }

  /**
   * @param bool $enabled
   *
   * @return DoctrineListener
   */
  private function listener(bool $enabled = true): DoctrineListener
  {
    return new DoctrineListener($this->elasticSearch, new ElasticSearchConfiguration(['enabled' => $enabled]));
  }
}
