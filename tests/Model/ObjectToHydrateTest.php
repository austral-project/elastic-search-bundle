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

use Austral\ElasticSearchBundle\Model\ObjectToHydrate;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Article;
use PHPUnit\Framework\TestCase;

final class ObjectToHydrateTest extends TestCase
{
  public function testNoLanguageIsChosenByDefault(): void
  {
    $article = new Article('1');
    $objectToHydrate = ObjectToHydrate::create('article_1', $article);

    self::assertSame('article_1', $objectToHydrate->getElasticSearchId());
    self::assertSame($article, $objectToHydrate->getObject());
    self::assertNull($objectToHydrate->getLanguage());
  }

  public function testTheLanguageCanBeChosenAndRemoved(): void
  {
    $objectToHydrate = ObjectToHydrate::create('article_1', new Article('1'));

    self::assertSame($objectToHydrate, $objectToHydrate->setLanguage('fr'));
    self::assertSame('fr', $objectToHydrate->getLanguage());
    self::assertNull($objectToHydrate->setLanguage(null)->getLanguage());
  }
}
