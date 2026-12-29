<?php

declare(strict_types=1);

namespace App\Repository;

use App\Account\User;
use App\Billing\Invoice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Finds and saves invoices in the database. Every search asks whose invoices to look in.
 *
 * @extends ServiceEntityRepository<Invoice>
 */
final class InvoiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invoice::class);
    }

    public function save(Invoice $invoice): void
    {
        $this->getEntityManager()->persist($invoice);
        $this->getEntityManager()->flush();
    }

    /**
     * Changes an invoice while everyone else waits their turn, so two payments made at the same moment cannot both be
     * checked against the same old balance. Returns null if this person has no such invoice.
     *
     * @param callable(Invoice): void $change
     */
    public function change(User $owner, int $id, callable $change): ?Invoice
    {
        $connection = $this->getEntityManager()->getConnection();

        return $connection->transactional(function () use ($connection, $owner, $id, $change): ?Invoice {
            // Writing to the row, even without changing it, locks it until we finish. Works on every kind of database.
            $connection->executeStatement('UPDATE invoice SET id = id WHERE id = ?', [$id]);

            $invoice = $this->findOf($owner, $id); // read only after locking, so the balance is up to date
            if ($invoice !== null) {
                $change($invoice);
                $this->getEntityManager()->flush();
            }

            return $invoice;
        });
    }

    public function findOf(User $owner, int $id): ?Invoice
    {
        return $this->of($owner)->andWhere('invoice.id = :id')->setParameter('id', $id)->getQuery()->getOneOrNullResult();
    }

    /** @return list<Invoice> the latest 100 */
    public function newestFirst(User $owner): array
    {
        return $this->withDetails($this->of($owner)->orderBy('invoice.id', 'DESC')->setMaxResults(100));
    }

    /** @return list<Invoice> sent and not cancelled, so they count as money owed or received */
    public function sent(User $owner): array
    {
        return $this->withDetails($this->of($owner)->andWhere('invoice.sentAt IS NOT NULL')->andWhere('invoice.cancelledAt IS NULL'));
    }

    private function of(User $owner): QueryBuilder
    {
        return $this->createQueryBuilder('invoice')
            ->addSelect('client')
            ->join('invoice.client', 'client')
            ->where('client.owner = :owner')
            ->setParameter('owner', $owner);
    }

    /**
     * Loads all the lines and payments in two queries, instead of two more for every invoice.
     *
     * @return list<Invoice>
     */
    private function withDetails(QueryBuilder $search): array
    {
        $invoices = $search->getQuery()->getResult();

        foreach (['lines', 'payments'] as $details) {
            $this->createQueryBuilder('invoice')
                ->addSelect('detail')
                ->leftJoin('invoice.'.$details, 'detail')
                ->where('invoice IN (:invoices)')
                ->setParameter('invoices', $invoices)
                ->getQuery()
                ->getResult();
        }

        return $invoices;
    }
}
