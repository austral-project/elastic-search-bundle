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
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Article;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Page;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\PageTranslate;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class ElasticSearchDeleteTest extends TestCase
{
  private const array EVERY_LANGUAGE = [
    'DELETE /search-test/_doc/page_1_fr',
    'DELETE /search-test/_doc/page_1_en',
    'DELETE /search-test/_doc/page_1_de',
  ];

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
  }

  public function testAnObjectWithoutTranslation(): void
  {
    $this->elasticSearch->deleteObject(new Article('1'));

    self::assertSame(['DELETE /search-test/_doc/article_1'], $this->elasticSearch->httpClient->requests);
    self::assertSame(['section: Elastic Search - Delete success -> 1/1 item(s) deleted'], $this->elasticSearch->messages);
  }

  public function testADocumentAlreadyAbsentIsNotAnError(): void
  {
    $this->elasticSearch->httpClient->respond(self::EVERY_LANGUAGE[1], 404, ['_index' => 'search-test', '_id' => 'page_1_en', 'result' => 'not_found']);

    $this->elasticSearch->deleteObject($this->page());

    self::assertSame(self::EVERY_LANGUAGE, $this->elasticSearch->httpClient->requests);
    self::assertSame(['section: Elastic Search - Delete success -> 2/3 item(s) deleted'], $this->elasticSearch->messages);
  }

  public function testAnErrorIsReportedAndDoesNotStopTheOthers(): void
  {
    $this->elasticSearch->httpClient->respond(self::EVERY_LANGUAGE[1], 500, ['error' => ['type' => 'internal'], 'status' => 500]);

    $this->elasticSearch->deleteObject($this->page());

    self::assertSame(self::EVERY_LANGUAGE, $this->elasticSearch->httpClient->requests);
    self::assertCount(1, $this->elasticSearch->messages);
    self::assertStringStartsWith('error: Elastic Search - Delete error : ', $this->elasticSearch->messages[0]);
  }

  public function testOnlyTheDocumentOfTheTranslationIsDeleted(): void
  {
    $translate = $this->page()->getTranslateByLanguage('en');
    self::assertNotNull($translate);

    $this->elasticSearch->deleteTranslate($translate);

    self::assertSame(['DELETE /search-test/_doc/page_1_en'], $this->elasticSearch->httpClient->requests);
  }

  public function testATranslationWithoutLanguageHasNothingToDelete(): void
  {
    $this->elasticSearch->deleteTranslate(new PageTranslate()->setMaster($this->page()));

    self::assertSame([], $this->elasticSearch->httpClient->requests);
  }

  public function testAnEntityWithoutMappingHasNothingToDelete(): void
  {
    $this->elasticSearch = new TestElasticSearch($this->createStub(EntityManagerInterface::class), [Article::class]);
    $page = $this->page();
    $translate = $page->getTranslateByLanguage('fr');
    self::assertNotNull($translate);

    $this->elasticSearch->deleteObject($page);
    $this->elasticSearch->deleteTranslate($translate);

    self::assertSame([], $this->elasticSearch->httpClient->requests);
  }

  /**
   * @return Page
   */
  private function page(): Page
  {
    return new Page('1', ['fr' => 'Accueil', 'en' => 'Home', 'de' => 'Startseite']);
  }
}
