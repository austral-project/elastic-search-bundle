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

namespace Austral\ElasticSearchBundle\Tests\Fixtures\Repository;

use Austral\Contracts\Entity\EntityInterface;
use Austral\EntityBundle\ORM\AustralQueryBuilder;
use Austral\EntityBundle\Repository\EntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;

/**
 * Repository without database: the pages are cut in the objects given, the count is chosen by the test.
 *
 * @extends EntityRepository<object>
 */
final class PagedRepository extends EntityRepository
{
  /**
   * @var int Selections allowed before the test is stopped
   */
  private const int MAX_SELECTIONS = 10;

  /**
   * @var list<int|null> First result of each selection
   */
  public array $offsets = [];

  /**
   * @var list<string> Order of each selection
   */
  public array $orders = [];

  /**
   * @var string|null Order of the count
   */
  public ?string $countOrder = null;

  /**
   * PagedRepository constructor.
   *
   * @param EntityManagerInterface        $entityManager
   * @param class-string                  $entityClass
   * @param list<EntityInterface<object>> $objects
   * @param int                           $count
   */
  public function __construct(
    private readonly EntityManagerInterface $entityManager,
    private readonly string $entityClass,
    private readonly array $objects,
    private readonly int $count
  ) {
    parent::__construct($entityManager, new ClassMetadata($entityClass));
  }

  /**
   * {@inheritDoc}
   */
  public function countAll(?callable $closure = null): int
  {
    $queryBuilder = new AustralQueryBuilder($this->entityManager, $this->entityClass)
      ->select('COUNT(DISTINCT(root.id))')
      ->from($this->entityClass, 'root');
    if (null !== $closure)
    {
      $closure($queryBuilder);
    }
    $this->countOrder = implode(', ', $queryBuilder->getDQLPart('orderBy'));

    return $this->count;
  }

  /**
   * {@inheritDoc}
   *
   * @throws \LogicException
   */
  public function selectByClosure(?callable $closure, string $alias = 'root'): array
  {
    if (self::MAX_SELECTIONS === \count($this->offsets))
    {
      throw new \LogicException('The selection never ends.');
    }
    $queryBuilder = new AustralQueryBuilder($this->entityManager, $this->entityClass)
      ->select($alias)
      ->from($this->entityClass, $alias);
    if (null !== $closure)
    {
      $closure($queryBuilder);
    }
    $this->offsets[] = $queryBuilder->getFirstResult();
    $this->orders[] = implode(', ', $queryBuilder->getDQLPart('orderBy'));

    return \array_slice($this->objects, (int) $queryBuilder->getFirstResult(), $queryBuilder->getMaxResults());
  }
}
