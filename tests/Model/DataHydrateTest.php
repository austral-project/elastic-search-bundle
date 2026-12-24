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

use Austral\ElasticSearchBundle\Model\DataHydrate;
use Austral\ElasticSearchBundle\Tests\Fixtures\Entity\Article;
use PHPUnit\Framework\TestCase;

final class DataHydrateTest extends TestCase
{
  public function testNothingIsRequired(): void
  {
    $dataHydrate = DataHydrate::create(new Article('1'));

    self::assertSame([
      'title' => null,
      'ref_h1' => null,
      'ref_title' => null,
      'ref_description' => null,
      'ref_url' => null,
      'language' => null,
      'status' => null,
      'content' => null,
      'extra_content' => [],
    ], $dataHydrate->toArray());
    self::assertNull($dataHydrate->getTitle());
    self::assertNull($dataHydrate->getRefH1());
    self::assertNull($dataHydrate->getLanguage());
  }

  public function testEveryValueIsInTheArray(): void
  {
    $dataHydrate = DataHydrate::create(new Article('1'))
      ->setTitle('Title')
      ->setRefH1('H1')
      ->setRefTitle('Ref title')
      ->setRefDescription('Ref description')
      ->setRefUrl('url')
      ->setLanguage('fr')
      ->setStatus('published')
      ->setContent('Content')
      ->addExtraContent('price', '10');

    self::assertSame([
      'title' => 'Title',
      'ref_h1' => 'H1',
      'ref_title' => 'Ref title',
      'ref_description' => 'Ref description',
      'ref_url' => 'url',
      'language' => 'fr',
      'status' => 'published',
      'content' => 'Content',
      'extra_content' => ['price' => '10'],
    ], $dataHydrate->toArray());
  }
}
