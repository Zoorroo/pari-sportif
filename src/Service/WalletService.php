<?php

namespace App\Service;

use App\Entity\Utilisateur;
use App\Entity\Wallet;
use App\Entity\WalletTransaction;
use App\Enum\WalletTransactionType;
use App\Repository\WalletTransactionRepository;
use Doctrine\ORM\EntityManagerInterface;

class WalletService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WalletTransactionRepository $transactionRepository,
        private readonly ResponsibleGamingService $responsibleGamingService,
    ) {
    }

    public function createWallet(Utilisateur $user): Wallet
    {
        $wallet = new Wallet();
        $wallet->setOwner($user);
        $wallet->setBalance('0.00');
        $user->setWallet($wallet);

        $this->entityManager->persist($wallet);

        return $wallet;
    }

    public function deposit(Utilisateur $user, string $amount): WalletTransaction
    {
        if (bccomp($amount, '0', 2) <= 0) {
            throw new \InvalidArgumentException('Le montant du dépôt doit être strictement supérieur à 0 €.');
        }

        $wallet = $user->getWallet();
        if (!$wallet) {
            throw new \RuntimeException('Aucun portefeuille associé à ce compte.');
        }

        $this->responsibleGamingService->assertCanDeposit($user, $amount);

        $newBalance = bcadd($wallet->getBalance(), $amount, 2);
        $wallet->setBalance($newBalance);

        $transaction = new WalletTransaction();
        $transaction->setType(WalletTransactionType::DEPOT);
        $transaction->setAmount($amount);
        $wallet->addTransaction($transaction);

        $this->entityManager->persist($transaction);
        $this->entityManager->flush();

        return $transaction;
    }

    public function debitForBet(Utilisateur $user, string $amount): WalletTransaction
    {
        $wallet = $user->getWallet();
        if (!$wallet) {
            throw new \RuntimeException('Aucun portefeuille associé à ce compte.');
        }

        if (bccomp($wallet->getBalance(), $amount, 2) < 0) {
            throw new \InvalidArgumentException('Solde insuffisant pour couvrir cette mise.');
        }

        $wallet->setBalance(bcsub($wallet->getBalance(), $amount, 2));

        $transaction = new WalletTransaction();
        $transaction->setType(WalletTransactionType::PARI);
        $transaction->setAmount($amount);
        $wallet->addTransaction($transaction);

        $this->entityManager->persist($transaction);

        return $transaction;
    }

    public function credit(Utilisateur $user, string $amount, WalletTransactionType $type): WalletTransaction
    {
        if (bccomp($amount, '0', 2) <= 0) {
            throw new \InvalidArgumentException('Le montant à créditer doit être supérieur à 0 €.');
        }

        $wallet = $user->getWallet();
        if (!$wallet) {
            throw new \RuntimeException('Aucun portefeuille associé à ce compte.');
        }

        $wallet->setBalance(bcadd($wallet->getBalance(), $amount, 2));

        $transaction = new WalletTransaction();
        $transaction->setType($type);
        $transaction->setAmount($amount);
        $wallet->addTransaction($transaction);

        $this->entityManager->persist($transaction);

        return $transaction;
    }

    public function getBalance(Utilisateur $user): string
    {
        return $user->getWallet()?->getBalance() ?? '0.00';
    }

    public function getTransactionHistory(Utilisateur $user, int $page = 1, int $limit = 10): array
    {
        $wallet = $user->getWallet();
        if (!$wallet) {
            return ['items' => [], 'total' => 0, 'pages' => 0, 'page' => $page];
        }

        $total = $this->transactionRepository->countByWallet($wallet);
        $pages = (int) max(1, ceil($total / $limit));

        return [
            'items' => $this->transactionRepository->findByWalletPaginated($wallet, $page, $limit),
            'total' => $total,
            'pages' => $pages,
            'page' => $page,
        ];
    }
}
