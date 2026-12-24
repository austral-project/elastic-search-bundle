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

namespace Austral\ElasticSearchBundle\Tests\Model;

use Austral\ElasticSearchBundle\Model\Result;
use PHPUnit\Framework\TestCase;

/**
 * The hits have the shape of the answers of Elasticsearch 8.19: no "_type" any more.
 */
final class ResultTest extends TestCase
{
  public function testAHitOfElasticsearch8(): void
  {
    $result = new Result([
      '_index' => 'search-test',
      '_id' => 'page_1_fr',
      '_score' => 0.2876821,
      '_source' => [
        'title' => 'Accueil & contact',
        'ref_h1' => 'H1',
        'ref_title' => 'Ref title',
        'ref_description' => 'Ref description',
        'ref_url' => 'accueil',
        'content' => 'Le contact du site',
        'extra_content' => ['price' => '10'],
        'language' => 'fr',
        'object_id' => '1',
        'object_classname' => 'App\Entity\Page',
        'update' => 1766534400,
      ],
      'highlight' => [
        'title' => ['Accueil &amp; <em>contact</em>'],
        'content' => ['Le <em>contact</em>', 'du site'],
      ],
    ]);

    self::assertSame('search-test', $result->getIndex());
    self::assertNull($result->getType());
    self::assertSame('0.2876821', $result->getScore());
    self::assertSame('Accueil & contact', $result->getTitle());
    self::assertSame('H1', $result->getRefH1());
    self::assertSame('Ref title', $result->getRefTitle());
    self::assertSame('Ref description', $result->getRefDescription());
    self::assertSame('accueil', $result->getRefUrl());
    self::assertSame('Le contact du site', $result->getContent());
    self::assertSame('10', $result->getExtraContentByKey('price'));
    self::assertSame('fr', $result->getLanguage());
    self::assertSame('1', $result->getObjectId());
    self::assertSame('App\Entity\Page', $result->getObjectClassname());
    self::assertSame(1766534400, $result->getUpdate()->getTimestamp());
    self::assertSame('Accueil &amp; <em>contact</em>', $result->getHightLightByKey('title'));
    self::assertSame('Le <em>contact</em>... du site', $result->getHightLightByKey('content'));
    self::assertNull($result->getHightLightByKey('ref_h1'));
  }

  /**
   * With a sort, the score is null. Only the values written by the service on every document are required.
   */
  public function testTheOptionalFieldsAreNull(): void
  {
    $result = new Result([
      '_index' => 'search-test',
      '_id' => 'page_1',
      '_score' => null,
      '_source' => ['object_id' => '1', 'object_classname' => 'App\Entity\Page', 'update' => 1766534400, 'extra_content' => null],
      'sort' => [1766534400],
    ]);

    self::assertNull($result->getType());
    self::assertNull($result->getScore());
    self::assertNull($result->getTitle());
    self::assertNull($result->getRefH1());
    self::assertNull($result->getRefTitle());
    self::assertNull($result->getRefDescription());
    self::assertNull($result->getRefUrl());
    self::assertNull($result->getContent());
    self::assertNull($result->getLanguage());
    self::assertSame([], $result->getExtraContent());
    self::assertSame(['title' => null, 'ref_h1' => null, 'ref_title' => null, 'content' => null], $result->getHighlight());
  }

  public function testTheSettersAcceptNull(): void
  {
    $result = new Result([
      '_index' => 'search-test',
      '_type' => '_doc',
      '_score' => 1.5,
      '_source' => ['title' => 'Title', 'object_id' => '1', 'object_classname' => 'App\Entity\Page', 'update' => 1766534400],
    ]);
    self::assertSame('_doc', $result->getType());

    $result->setType(null)->setScore(null)->setTitle(null)->setContent(null)->setRefH1(null)->setRefTitle(null)
      ->setRefDescription(null)->setRefUrl(null)->setLanguage(null);

    self::assertNull($result->getType());
    self::assertNull($result->getScore());
    self::assertNull($result->getTitle());
    self::assertNull($result->getContent());
    self::assertNull($result->getRefH1());
    self::assertNull($result->getRefTitle());
    self::assertNull($result->getRefDescription());
    self::assertNull($result->getRefUrl());
    self::assertNull($result->getLanguage());
  }
}
