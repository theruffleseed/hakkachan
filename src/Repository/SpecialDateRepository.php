<?php

namespace App\Repository;

use App\Entity\SpecialDate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SpecialDate>
 */
class SpecialDateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SpecialDate::class);
    }

    public function isSpecial(\DateTimeImmutable $date): bool
    {
        return null !== $this->createQueryBuilder('s')
            ->select('s.id')
            ->andWhere('s.seatingDate = :date')
            ->setParameter('date', $date, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Extra seatings from $date on, soonest first.
     *
     * @return \DateTimeImmutable[]
     */
    public function futureDatesFrom(\DateTimeImmutable $date): array
    {
        return array_map(
            static fn (SpecialDate $special): \DateTimeImmutable => $special->getSeatingDate(),
            $this->findFutureFrom($date),
        );
    }

    /**
     * @return SpecialDate[]
     */
    public function findFutureFrom(\DateTimeImmutable $date): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.seatingDate >= :date')
            ->setParameter('date', $date, Types::DATE_IMMUTABLE)
            ->orderBy('s.seatingDate', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
