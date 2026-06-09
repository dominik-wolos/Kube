<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity]
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(),
        new Post(),
        new Patch(),
        new Delete(),
    ],
    normalizationContext: ['groups' => ['category:read']],
    denormalizationContext: ['groups' => ['category:write']],
)]
#[ApiFilter(SearchFilter::class, properties: [
    'code' => 'partial',
    'name' => 'partial',
])]
#[ApiFilter(OrderFilter::class, properties: ['name', 'code', 'monthlyLimit'], arguments: ['orderParameterName' => 'order'])]
#[ORM\Table(name: 'categories')]
#[ORM\UniqueConstraint(name: 'uniq_category_code', columns: ['code'])]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['category:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Groups(['category:read', 'category:write', 'transaction:read'])]
    private string $code = '';

    #[ORM\Column(length: 255)]
    #[Groups(['category:read', 'category:write'])]
    private string $name = '';

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Groups(['category:read', 'category:write', 'transaction:read'])]
    private ?int $monthlyLimit = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): void
    {
        $this->code = trim($code);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = trim($name);
    }

    public function getMonthlyLimit(): ?int
    {
        return $this->monthlyLimit;
    }

    public function setMonthlyLimit(?int $limit): void
    {
        $this->monthlyLimit = $limit;
    }
}
