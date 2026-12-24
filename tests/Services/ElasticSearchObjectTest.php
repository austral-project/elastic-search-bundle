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

use Austral\ElasticSearchBundle\Event\ElasticSearchHydrateObjectEvent;
use Austral\ElasticSearchBundle\Event\ElasticSearchSelectObjectsEvent;
use Austral\ElasticSearchBundle\Model\DataHydrate;
use Austral\ElasticSearchBundle\Model\ObjectToHydrate;
use Austral\ElasticSearchBundle\Tests\Fixtures\ElasticSearch\TestElasticSearch;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Article;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Page;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\PageTranslate;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\PersistentCollection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Documents of an object: one by language when it is translated.
 */
final class ElasticSearchObjectTest extends TestCase
{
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

  public function testAnObjectWithoutTranslationHasOneDocument(): void
  {
    $this->elasticSearch->createOrUpdateObject(new Article('1', 'Title'));

    $documents = $this->elasticSearch->httpClient->documents();
    self::assertSame(['article_1'], array_keys($documents));
    self::assertSame('Title', $documents['article_1']['title']);
    self::assertSame('1', $documents['article_1']['object_id']);
    self::assertSame(Article::class, $documents['article_1']['object_classname']);
    self::assertArrayNotHasKey('language', $documents['article_1']);
  }

  public function testATranslatedObjectHasOneDocumentByLanguage(): void
  {
    $languages = [];
    $this->elasticSearch->dispatcher->addListener(ElasticSearchHydrateObjectEvent::EVENT_HYDRATE, static function (ElasticSearchHydrateObjectEvent $event) use (&$languages): void {
      $page = $event->getObject();
      self::assertInstanceOf(Page::class, $page);
      $languages[] = $page->getLanguageCurrent();
    });
    $page = new Page('1', ['fr' => 'Accueil', 'en' => 'Home'])->setCurrentLanguage('fr');

    $this->elasticSearch->createOrUpdateObject($page);

    self::assertSame(
      ['page_1_fr' => ['Accueil', 'fr'], 'page_1_en' => ['Home', 'en']],
      $this->titlesAndLanguages()
    );
    self::assertSame(['fr', 'en'], $languages);
    self::assertSame('fr', $page->getLanguageCurrent());
    self::assertSame('Accueil', $page->getTitle());
    self::assertSame(['POST /search-test/_bulk'], $this->elasticSearch->httpClient->requests);
  }

  public function testATranslationWithoutLanguageHasNoDocument(): void
  {
    $page = new Page('1', ['fr' => 'Accueil'])->addTranslates(new PageTranslate(null, 'Nothing'));

    $this->elasticSearch->createOrUpdateObject($page);

    self::assertSame(['page_1_fr'], array_keys($this->elasticSearch->httpClient->documents()));
  }

  /**
   * No document: no bulk request, Elasticsearch rejects an empty one.
   */
  public function testATranslatedObjectWithoutTranslationSendsNothing(): void
  {
    $this->elasticSearch->createOrUpdateObject(new Page('1'));

    self::assertSame([], $this->elasticSearch->httpClient->requests);
    self::assertSame(['section: Elastic Search - Hydrate success -> 0 item'], $this->elasticSearch->messages);
  }

  public function testNoObjectSelectedSendsNothing(): void
  {
    $this->elasticSearch->dispatcher->addListener(ElasticSearchSelectObjectsEvent::EVENT_OBJECTS, static function (ElasticSearchSelectObjectsEvent $event): void {
      $event->setObjectsToHydrate([]);
    });

    $this->elasticSearch->createOrUpdateObject(new Article('1', 'Title'));

    self::assertSame([], $this->elasticSearch->httpClient->requests);
    self::assertSame(['section: Elastic Search - Hydrate success -> 0 item'], $this->elasticSearch->messages);
  }

  /**
   * seo-bundle makes one document by URL: its ids are not those of the languages.
   */
  public function testAnIdChosenByAListenerIsNotSplit(): void
  {
    $this->selectOnly(static fn (Page $page): ObjectToHydrate => new ObjectToHydrate('url_42', $page));
    $page = new Page('1', ['fr' => 'Accueil', 'en' => 'Home'])->setCurrentLanguage('en');

    $this->elasticSearch->createOrUpdateObject($page);

    self::assertSame(['url_42' => ['Home', null]], $this->titlesAndLanguages());
    self::assertSame('en', $page->getLanguageCurrent());
  }

  public function testALanguageChosenByAListenerIsNotSplit(): void
  {
    $this->selectOnly(static fn (Page $page): ObjectToHydrate => new ObjectToHydrate('page_1', $page)->setLanguage('en'));
    $page = new Page('1', ['fr' => 'Accueil', 'en' => 'Home'])->setCurrentLanguage('fr');

    $this->elasticSearch->createOrUpdateObject($page);

    self::assertSame(['page_1' => ['Home', 'en']], $this->titlesAndLanguages());
    self::assertSame('fr', $page->getLanguageCurrent());
  }

  /**
   * Without current language, the entity keeps its current translation: indexing is not a change to save.
   */
  #[DataProvider('dirtyStates')]
  public function testTheCurrentTranslationIsRestoredWithoutLanguage(bool $isDirty): void
  {
    $page = $this->pageOfDoctrine(['fr' => 'Accueil', 'en' => 'Home']);
    $english = $page->getTranslateByLanguage('en');
    self::assertInstanceOf(PageTranslate::class, $english);
    $page->setTranslateCurrent($english);
    $translates = $page->getTranslates();
    self::assertInstanceOf(PersistentCollection::class, $translates);
    $translates->setDirty($isDirty);

    $this->elasticSearch->createOrUpdateObject($page);

    self::assertSame(['page_1_fr' => ['Accueil', 'fr'], 'page_1_en' => ['Home', 'en']], $this->titlesAndLanguages());
    self::assertNull($page->getLanguageCurrent());
    self::assertSame($english, $page->getTranslateCurrent());
    self::assertSame(['fr', 'en'], $page->getLanguages());
    self::assertSame($isDirty, $translates->isDirty());
  }

  /**
   * @return iterable<string, array{bool}>
   */
  public static function dirtyStates(): iterable
  {
    yield 'nothing to save' => [false];
    yield 'already changed' => [true];
  }

  /**
   * The current translation is a temporary copy when no language is chosen: it must not be added to the entity.
   */
  public function testATemporaryTranslationIsNotAdded(): void
  {
    $page = $this->pageOfDoctrine(['fr' => 'Accueil', 'en' => 'Home']);
    self::assertNotContains($page->getTranslateCurrent(), $page->getTranslates());

    $this->elasticSearch->createOrUpdateObject($page);

    self::assertSame(['page_1_fr', 'page_1_en'], array_keys($this->elasticSearch->httpClient->documents()));
    self::assertCount(2, $page->getTranslates());
    $translates = $page->getTranslates();
    self::assertInstanceOf(PersistentCollection::class, $translates);
    self::assertFalse($translates->isDirty());
  }

  public function testTheLanguageIsRestoredAfterAnException(): void
  {
    $this->failInLanguage('en');
    $page = new Page('1', ['fr' => 'Accueil', 'en' => 'Home'])->setCurrentLanguage('fr');

    try
    {
      $this->elasticSearch->createOrUpdateObject($page);
      self::fail('The exception of the listener must not be hidden.');
    }
    catch (\DomainException)
    {
      self::assertSame('fr', $page->getLanguageCurrent());
      self::assertSame('Accueil', $page->getTitle());
    }
  }

  public function testTheCurrentTranslationIsRestoredAfterAnException(): void
  {
    $this->failInLanguage('fr');
    $page = $this->pageOfDoctrine(['fr' => 'Accueil', 'en' => 'Home']);
    $english = $page->getTranslateByLanguage('en');
    self::assertInstanceOf(PageTranslate::class, $english);
    $page->setTranslateCurrent($english);

    try
    {
      $this->elasticSearch->createOrUpdateObject($page);
      self::fail('The exception of the listener must not be hidden.');
    }
    catch (\DomainException)
    {
      self::assertNull($page->getLanguageCurrent());
      self::assertSame($english, $page->getTranslateCurrent());
    }
  }

  /**
   * DataHydrate gives every field, null when the entity has nothing to say.
   */
  public function testANullValueDoesNotReplaceAValueAlreadyGiven(): void
  {
    $this->selectOnly(static fn (Article $article): ObjectToHydrate => new ObjectToHydrate('article_1', $article)
      ->addValuesParameters('content', 'Given by the listener')
      ->addValuesParameters('status', 'draft'));
    $article = new Article('1', 'Title');
    $article->elasticSearchValues = DataHydrate::create($article)->setStatus('published');

    $this->elasticSearch->createOrUpdateObject($article);

    $document = $this->elasticSearch->httpClient->documents()['article_1'];
    self::assertSame('Given by the listener', $document['content']);
    self::assertSame('published', $document['status']);
    self::assertArrayHasKey('ref_url', $document);
    self::assertNull($document['ref_url']);
  }

  public function testTheLanguageIsKeptWhenDataHydrateHasNone(): void
  {
    $page = new Page('1', ['fr' => 'Accueil', 'en' => 'Home']);
    $page->elasticSearchValues = DataHydrate::create($page)->setContent('Content');

    $this->elasticSearch->createOrUpdateObject($page);

    self::assertSame(['page_1_fr' => ['Accueil', 'fr'], 'page_1_en' => ['Home', 'en']], $this->titlesAndLanguages());
  }

  public function testTheEntityCanGiveItsOwnLanguage(): void
  {
    $page = new Page('1', ['fr' => 'Accueil']);
    $page->elasticSearchValues = DataHydrate::create($page)->setLanguage('fr_CA');

    $this->elasticSearch->createOrUpdateObject($page);

    self::assertSame(['page_1_fr' => ['Accueil', 'fr_CA']], $this->titlesAndLanguages());
  }

  /**
   * Title and language of the documents sent, by id.
   *
   * @return array<string, array{mixed, mixed}>
   */
  private function titlesAndLanguages(): array
  {
    return array_map(static fn (array $document): array => [$document['title'], $document['language'] ?? null], $this->elasticSearch->httpClient->documents());
  }

  /**
   * Listener of the application: its object to hydrate replaces the default one.
   *
   * @param \Closure $objectToHydrate
   *
   * @return void
   */
  private function selectOnly(\Closure $objectToHydrate): void
  {
    $this->elasticSearch->dispatcher->addListener(ElasticSearchSelectObjectsEvent::EVENT_OBJECTS, static function (ElasticSearchSelectObjectsEvent $event) use ($objectToHydrate): void {
      $selected = $objectToHydrate($event->getObjects()[0]);
      $event->setObjectsToHydrate([$selected->getElasticSearchId() => $selected]);
    });
  }

  /**
   * @param string $language
   *
   * @return void
   */
  private function failInLanguage(string $language): void
  {
    $this->elasticSearch->dispatcher->addListener(ElasticSearchHydrateObjectEvent::EVENT_HYDRATE, static function (ElasticSearchHydrateObjectEvent $event) use ($language): void {
      if ($language === $event->getValueParameterByKey('language'))
      {
        throw new \DomainException('Listener error');
      }
    });
  }

  /**
   * Page loaded by Doctrine: its translations are in a collection which knows whether it was changed.
   *
   * @param array<string, string> $titles
   *
   * @return Page
   */
  private function pageOfDoctrine(array $titles): Page
  {
    $page = new Page('1', $titles);
    $page->translates = new PersistentCollection($this->createStub(EntityManagerInterface::class), new ClassMetadata(PageTranslate::class), $page->translates);

    return $page;
  }
}
