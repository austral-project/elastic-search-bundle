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
use Austral\ElasticSearchBundle\Model\DataHydrate;
use Austral\EntityBundle\Entity\Entity;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * Translated entity: the current language and the current translation behave like those of entity-translate-bundle,
 * which is not a dependency.
 *
 * @extends Entity<object>
 *
 * @implements TranslateMasterInterface<object>
 */
final class Page extends Entity implements TranslateMasterInterface
{
  /**
   * @var DataHydrate|null
   */
  public ?DataHydrate $elasticSearchValues = null;

  /**
   * @var Collection<int, TranslateChildInterface<object>>
   */
  public Collection $translates;

  /**
   * @var string|null
   */
  private ?string $languageCurrent = null;

  /**
   * @var TranslateChildInterface<object>|null
   */
  private ?TranslateChildInterface $translateCurrent = null;

  /**
   * Page constructor.
   *
   * @param string                     $id
   * @param array<string, string|null> $titles Title of each translation, by language
   */
  public function __construct(string $id, array $titles = [])
  {
    parent::__construct();
    $this->id = $id;
    $this->translates = new ArrayCollection();
    foreach ($titles as $language => $title)
    {
      $this->addTranslates(new PageTranslate($language, $title));
    }
  }

  /**
   * {@inheritDoc}
   */
  public function __get(string $name): mixed
  {
    return null;
  }

  /**
   * {@inheritDoc}
   *
   * @throws \LogicException
   */
  public function __set(string $name, mixed $value): void
  {
    throw new \LogicException(sprintf('The field "%s" does not exist.', $name));
  }

  /**
   * @return string|null
   */
  public function getTitle(): ?string
  {
    $translate = $this->getTranslateCurrent();

    return $translate instanceof PageTranslate ? $translate->getTitle() : null;
  }

  /**
   * @return DataHydrate|null
   */
  public function getElasticSearchValues(): ?DataHydrate
  {
    return $this->elasticSearchValues;
  }

  /**
   * {@inheritDoc}
   */
  public function createNewTranslateByLanguage(): TranslateChildInterface
  {
    return new PageTranslate($this->languageCurrent)->setMaster($this);
  }

  /**
   * {@inheritDoc}
   */
  public function getTranslateClassname(): string
  {
    return PageTranslate::class;
  }

  /**
   * {@inheritDoc}
   */
  public function addTranslates(TranslateChildInterface $translate): self
  {
    if ($this->translates->contains($translate))
    {
      $this->translates->set($this->translates->indexOf($translate), $translate);
    }
    else
    {
      $this->translates->add($translate);
      $translate->setMaster($this);
    }

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function removeTranslates(TranslateChildInterface $translate): self
  {
    $this->translates->removeElement($translate);

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getTranslates(): Collection
  {
    return $this->translates;
  }

  /**
   * {@inheritDoc}
   */
  public function removeAllTranslates(): self
  {
    $this->translates = new ArrayCollection();
    $this->translateCurrent = null;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getLanguages(): array
  {
    return array_keys($this->getTranslatesByLanguage());
  }

  /**
   * {@inheritDoc}
   */
  public function getLanguageCurrent(): ?string
  {
    return $this->languageCurrent;
  }

  /**
   * {@inheritDoc}
   */
  public function setCurrentLanguage(?string $value): self
  {
    $this->languageCurrent = $value;
    $this->translateCurrent = null;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getTranslateValueByKey(TranslateChildInterface $translate, string $fieldKey): mixed
  {
    return $translate->getValueByFieldname($fieldKey);
  }

  /**
   * {@inheritDoc}
   */
  public function setTranslateValueByKey(TranslateChildInterface $translate, string $fieldKey, mixed $value = null): self
  {
    $translate->setValueByFieldname($fieldKey, $value);

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function getTranslatesByLanguage(): array
  {
    $translatesByLanguage = [];
    foreach ($this->translates as $translate)
    {
      $translatesByLanguage[(string) $translate->getLanguage()] = $translate;
    }

    return $translatesByLanguage;
  }

  /**
   * {@inheritDoc}
   */
  public function getTranslateReferent(): ?TranslateChildInterface
  {
    foreach ($this->translates as $translate)
    {
      if ($translate->getIsReferent())
      {
        return $translate;
      }
    }

    return $this->translates->first() ?: null;
  }

  /**
   * {@inheritDoc}
   */
  public function getTranslateByLanguage(string $langue): ?TranslateChildInterface
  {
    return $this->getTranslatesByLanguage()[$langue] ?? null;
  }

  /**
   * {@inheritDoc}
   *
   * Without translation in the current language, a temporary copy of the referent one is given.
   */
  public function getTranslateCurrent(): ?TranslateChildInterface
  {
    if (null === $this->translateCurrent && null !== $this->languageCurrent)
    {
      $this->translateCurrent = $this->getTranslateByLanguage($this->languageCurrent);
    }
    if (null === $this->translateCurrent && $referent = $this->getTranslateReferent())
    {
      $copy = clone $referent;
      $this->translateCurrent = $copy->setLanguage($this->languageCurrent);
    }

    return $this->translateCurrent;
  }

  /**
   * Not in the interface, as in entity-translate-bundle.
   *
   * @param TranslateChildInterface<object> $child
   *
   * @return $this
   */
  public function setTranslateCurrent(TranslateChildInterface $child): self
  {
    $this->addTranslateByLanguage($child);
    $this->translateCurrent = $child;

    return $this;
  }

  /**
   * {@inheritDoc}
   */
  public function addTranslateByLanguage(TranslateChildInterface $child): self
  {
    return $this->addTranslates($child);
  }
}
