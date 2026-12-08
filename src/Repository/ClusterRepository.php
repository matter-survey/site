<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Cluster;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Cluster>
 */
class ClusterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cluster::class);
    }

    public function save(Cluster $cluster, bool $flush = false): void
    {
        $this->getEntityManager()->persist($cluster);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }

    /**
     * Find a cluster by its hex ID (e.g., "0x0006").
     * Case-insensitive match to handle both 0x003F and 0x003f.
     */
    public function findByHexId(string $hexId): ?Cluster
    {
        // Normalize to uppercase for consistent matching
        $normalizedHexId = strtoupper($hexId);

        return $this->createQueryBuilder('c')
            ->where('UPPER(c.hexId) = :hexId')
            ->setParameter('hexId', $normalizedHexId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find all clusters grouped by category.
     *
     * @return array<string, Cluster[]>
     */
    public function findAllGroupedByCategory(): array
    {
        $clusters = $this->createQueryBuilder('c')
            ->orderBy('c.category', \SortDirection::Ascending)
            ->addOrderBy('c.name', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        $grouped = [];
        foreach ($clusters as $cluster) {
            $category = $cluster->getCategory() ?? 'Other';
            $grouped[$category] ??= [];
            $grouped[$category][] = $cluster;
        }

        return $grouped;
    }

    /**
     * Find clusters by category.
     *
     * @return Cluster[]
     */
    public function findByCategory(string $category): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.category = :category')
            ->setParameter('category', $category)
            ->orderBy('c.name', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Get all unique categories.
     *
     * @return string[]
     */
    public function findAllCategories(): array
    {
        $result = $this->createQueryBuilder('c')
            ->select('DISTINCT c.category')
            ->where('c.category IS NOT NULL')
            ->orderBy('c.category', \SortDirection::Ascending)
            ->getQuery()
            ->getSingleColumnResult();

        return array_filter($result);
    }

    /**
     * Find all global clusters.
     *
     * @return Cluster[]
     */
    public function findGlobalClusters(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isGlobal = :isGlobal')
            ->setParameter('isGlobal', true)
            ->orderBy('c.name', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all application clusters.
     *
     * @return Cluster[]
     */
    public function findApplicationClusters(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isGlobal = :isGlobal')
            ->setParameter('isGlobal', false)
            ->orderBy('c.name', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Search clusters by name.
     *
     * @return Cluster[]
     */
    public function search(string $query, int $limit = 20): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.name LIKE :query')
            ->setParameter('query', '%'.$query.'%')
            ->orderBy('c.name', \SortDirection::Ascending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
