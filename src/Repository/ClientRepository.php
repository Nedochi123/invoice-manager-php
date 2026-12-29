<?php

declare(strict_types=1);

namespace App\Repository;

use App\Account\User;
use App\Billing\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Finds and saves clients in the database. Every search asks whose clients to look in.
 *
 * @extends ServiceEntityRepository<Client>
 */
final class ClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    public function save(Client $client): void
    {
        $this->getEntityManager()->persist($client);
        $this->getEntityManager()->flush();
    }

    public function findOf(User $owner, int $id): ?Client
    {
        return $this->findOneBy(['id' => $id, 'owner' => $owner]);
    }

    /** @return list<Client> */
    public function byName(User $owner): array
    {
        return $this->findBy(['owner' => $owner], ['name' => 'ASC', 'id' => 'ASC']);
    }
}
