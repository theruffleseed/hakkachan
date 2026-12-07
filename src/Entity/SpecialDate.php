<?php

namespace App\Entity;

use App\Repository\SpecialDateRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * An extra seating the admin has opened outside the regular Friday/Saturday
 * schedule — a one-off Thursday, a moved night, and so on.
 */
#[ORM\Entity(repositoryClass: SpecialDateRepository::class)]
#[ORM\Table(name: 'special_date')]
class SpecialDate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, unique: true)]
    private \DateTimeImmutable $seatingDate;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(\DateTimeImmutable $seatingDate)
    {
        $this->seatingDate = $seatingDate;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSeatingDate(): \DateTimeImmutable
    {
        return $this->seatingDate;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
