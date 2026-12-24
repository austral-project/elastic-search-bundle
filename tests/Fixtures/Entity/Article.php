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

namespace Austral\ElasticSearchBundle\Tests\Fixtures\Entity;

use Austral\ElasticSearchBundle\Model\DataHydrate;
use Austral\EntityBundle\Entity\Entity;

/**
 * Entity without translation.
 *
 * @extends Entity<object>
 */
final class Article extends Entity
{
  /**
   * @var DataHydrate|null
   */
  public ?DataHydrate $elasticSearchValues = null;

  /**
   * Article constructor.
   *
   * @param string      $id
   * @param string|null $title
   */
  public function __construct(string $id, private readonly ?string $title = null)
  {
    parent::__construct();
    $this->id = $id;
  }

  /**
   * @return string|null
   */
  public function getTitle(): ?string
  {
    return $this->title;
  }

  /**
   * @return DataHydrate|null
   */
  public function getElasticSearchValues(): ?DataHydrate
  {
    return $this->elasticSearchValues;
  }
}
