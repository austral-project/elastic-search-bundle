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

use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\EntityBundle\Entity\Entity;

/**
 * Translation of a page.
 *
 * @extends Entity<object>
 *
 * @implements TranslateChildInterface<object>
 */
final class PageTranslate extends Entity implements TranslateChildInterface
{
  /**
   * @var TranslateMasterInterface<object>
   */
  private TranslateMasterInterface $master;

  /**
   * @var bool
   */
  private bool $isReferent = false;

  /**
   * PageTranslate constructor.
   *
   * @param string|null $language
   * @param string|null $title
   */
  public function __construct(private ?string $language = null, private readonly ?string $title = null)
  {
    parent::__construct();
    $this->id = "translate-{$language}";
  }

  /**
   * @return string|null
   */
  public function getTitle(): ?string
  {
    return $this->title;
  }

  /**
   * {@inheritDoc}
   */
  public function setMaster(TranslateMasterInterface $master): self
  {
    $this->master = $master;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getMaster(): TranslateMasterInterface
  {
    return $this->master;
  }

  /**
   * {@inheritDoc}
   */
  public function getLanguage(): ?string
  {
    return $this->language;
  }

  /**
   * {@inheritDoc}
   */
  public function setLanguage(?string $language): self
  {
    $this->language = $language;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function setIsReferent(bool $isReferent): self
  {
    $this->isReferent = $isReferent;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getIsReferent(): bool
  {
    return $this->isReferent;
  }
}
