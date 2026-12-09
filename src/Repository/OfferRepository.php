<?php

namespace App\Repository;

use App\Entity\Offer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Offer> */
class OfferRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Offer::class);
    }

    public function buildSearchQuery(array $filters = []): Query
    {
        $qb = $this->createQueryBuilder('o')
            ->leftJoin('o.skill', 's')->addSelect('s')
            ->leftJoin('o.mentor', 'm')->addSelect('m')
            ->andWhere('o.status = :approved')
            ->setParameter('approved', Offer::STATUS_APPROVED);

        if (!empty($filters['q'])) {
            $qb->andWhere('o.title LIKE :q OR o.description LIKE :q OR s.name LIKE :q')
                ->setParameter('q', '%' . trim((string) $filters['q']) . '%');
        }
        if (!empty($filters['skill'])) {
            $qb->andWhere('o.skill = :skill')->setParameter('skill', $filters['skill']);
        }
        if (!empty($filters['level'])) {
            $qb->andWhere('o.level = :level')->setParameter('level', $filters['level']);
        }
        if (!empty($filters['language'])) {
            $qb->andWhere('o.language = :language')->setParameter('language', $filters['language']);
        }
        if (!empty($filters['minRating'])) {
            $qb->andWhere('o.averageRating >= :minRating')->setParameter('minRating', (float) $filters['minRating']);
        }
        if (!empty($filters['availableOnly'])) {
            $qb->innerJoin('o.availabilities', 'a')
                ->andWhere('a.isBooked = false')
                ->andWhere('a.startAt > :now')
                ->setParameter('now', new \DateTimeImmutable())
                ->distinct();
        }

        return $qb->orderBy('o.createdAt', 'DESC')->getQuery();
    }
}
