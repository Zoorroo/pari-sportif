<?php

namespace App\Service;

use App\Entity\GamingLimits;
use App\Entity\LimitModificationRequest;
use App\Entity\SelfExclusion;
use App\Entity\Utilisateur;
use App\Enum\LimitType;
use App\Repository\BetRepository;
use App\Repository\LimitModificationRequestRepository;
use App\Repository\SelfExclusionRepository;
use App\Repository\WalletTransactionRepository;
use Doctrine\ORM\EntityManagerInterface;

class ResponsibleGamingService
{
    private const CARENCHE_HOURS = 48;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WalletTransactionRepository $transactionRepository,
        private readonly BetRepository $betRepository,
        private readonly SelfExclusionRepository $selfExclusionRepository,
        private readonly LimitModificationRequestRepository $limitModificationRequestRepository,
    ) {
    }

    public function createDefaultLimits(Utilisateur $user): GamingLimits
    {
        $limits = new GamingLimits();
        $limits->setOwner($user);
        $user->setGamingLimits($limits);

        $this->entityManager->persist($limits);

        return $limits;
    }

    public function updateLimits(GamingLimits $limits): void
    {
        $this->entityManager->persist($limits);
        $this->entityManager->flush();
    }

    /**
     * @param array<string, ?string> $previousValues
     * @return list<string>
     */
    public function processLimitChanges(GamingLimits $limits, array $previousValues): array
    {
        $messages = [];
        $user = $limits->getOwner();
        if (!$user) {
            return $messages;
        }

        $mapping = [
            LimitType::DAILY_DEPOSIT->value => ['getDailyDepositLimit', 'setDailyDepositLimit'],
            LimitType::WEEKLY_DEPOSIT->value => ['getWeeklyDepositLimit', 'setWeeklyDepositLimit'],
            LimitType::DAILY_BET->value => ['getDailyBetLimit', 'setDailyBetLimit'],
            LimitType::WEEKLY_BET->value => ['getWeeklyBetLimit', 'setWeeklyBetLimit'],
        ];

        foreach ($mapping as $typeValue => [$getter, $setter]) {
            $type = LimitType::from($typeValue);
            $old = $this->normalizeLimit($previousValues[$typeValue] ?? null);
            $new = $this->normalizeLimit($limits->$getter());

            if ($this->limitsEqual($old, $new)) {
                $limits->$setter($old);

                continue;
            }

            if ($this->isLimitDecrease($old, $new)) {
                $limits->$setter($new);
                $messages[] = sprintf('%s : modification appliquée immédiatement.', $type->label());

                continue;
            }

            $limits->$setter($old);

            $request = new LimitModificationRequest();
            $request->setUser($user);
            $request->setLimitType($type);
            $request->setOldValue($old);
            $request->setNewValue($new);
            $request->setEffectiveAt(new \DateTimeImmutable(sprintf('+%d hours', self::CARENCHE_HOURS)));
            $this->entityManager->persist($request);

            $messages[] = sprintf(
                '%s : hausse demandée (%s → %s €). Application le %s après un délai de %d h.',
                $type->label(),
                $this->formatLimit($old),
                $this->formatLimit($new),
                $request->getEffectiveAt()->format('d/m/Y H:i'),
                self::CARENCHE_HOURS,
            );
        }

        $this->entityManager->flush();

        return $messages;
    }

    public function applyPendingLimits(): int
    {
        $requests = $this->limitModificationRequestRepository->findReadyToApply();
        $applied = 0;

        foreach ($requests as $request) {
            $user = $request->getUser();
            $limits = $user?->getGamingLimits();
            if (!$limits) {
                continue;
            }

            $setter = match ($request->getLimitType()) {
                LimitType::DAILY_DEPOSIT => 'setDailyDepositLimit',
                LimitType::WEEKLY_DEPOSIT => 'setWeeklyDepositLimit',
                LimitType::DAILY_BET => 'setDailyBetLimit',
                LimitType::WEEKLY_BET => 'setWeeklyBetLimit',
            };

            $limits->$setter($request->getNewValue());
            $request->setApplied(true);
            ++$applied;
        }

        if ($applied > 0) {
            $this->entityManager->flush();
        }

        return $applied;
    }

    /** @return list<LimitModificationRequest> */
    public function getPendingLimitRequests(Utilisateur $user): array
    {
        return $this->limitModificationRequestRepository->findPendingForUser($user);
    }

    public function createSelfExclusion(Utilisateur $user, \DateTimeImmutable $endDate): SelfExclusion
    {
        $today = new \DateTimeImmutable('today');
        if ($endDate <= $today) {
            throw new \InvalidArgumentException('La date de fin d\'exclusion doit être strictement postérieure à aujourd\'hui.');
        }

        $exclusion = new SelfExclusion();
        $exclusion->setUser($user);
        $exclusion->setEndDate($endDate);

        $this->entityManager->persist($exclusion);
        $this->entityManager->flush();

        return $exclusion;
    }

    /** @return array<string, ?string> */
    public function snapshotLimits(GamingLimits $limits): array
    {
        return [
            LimitType::DAILY_DEPOSIT->value => $limits->getDailyDepositLimit(),
            LimitType::WEEKLY_DEPOSIT->value => $limits->getWeeklyDepositLimit(),
            LimitType::DAILY_BET->value => $limits->getDailyBetLimit(),
            LimitType::WEEKLY_BET->value => $limits->getWeeklyBetLimit(),
        ];
    }

    private function normalizeLimit(?string $value): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function limitsEqual(?string $a, ?string $b): bool
    {
        if (null === $a && null === $b) {
            return true;
        }

        if (null === $a || null === $b) {
            return false;
        }

        return 0 === bccomp($a, $b, 2);
    }

    private function isLimitDecrease(?string $old, ?string $new): bool
    {
        if (null === $old && null !== $new) {
            return true;
        }

        if (null !== $old && null === $new) {
            return false;
        }

        if (null === $old || null === $new) {
            return false;
        }

        return bccomp($new, $old, 2) < 0;
    }

    private function formatLimit(?string $value): string
    {
        return null === $value ? 'illimité' : $value;
    }

    public function assertCanDeposit(Utilisateur $user, string $amount): void
    {
        $wallet = $user->getWallet();
        if (!$wallet) {
            throw new \RuntimeException('Aucun portefeuille associé à ce compte.');
        }

        $limits = $user->getGamingLimits();
        if (!$limits) {
            return;
        }

        $today = new \DateTimeImmutable('today');
        $weekStart = $today->modify('monday this week');

        if (null !== $limits->getDailyDepositLimit()) {
            $dailyTotal = $this->transactionRepository->sumDepositsSince($wallet, $today);
            $projected = bcadd($dailyTotal, $amount, 2);
            if (bccomp($projected, $limits->getDailyDepositLimit(), 2) > 0) {
                throw new \InvalidArgumentException(
                    sprintf('Ce dépôt dépasse votre plafond de dépôt quotidien (%s €).', $limits->getDailyDepositLimit())
                );
            }
        }

        if (null !== $limits->getWeeklyDepositLimit()) {
            $weeklyTotal = $this->transactionRepository->sumDepositsSince($wallet, $weekStart);
            $projected = bcadd($weeklyTotal, $amount, 2);
            if (bccomp($projected, $limits->getWeeklyDepositLimit(), 2) > 0) {
                throw new \InvalidArgumentException(
                    sprintf('Ce dépôt dépasse votre plafond de dépôt hebdomadaire (%s €).', $limits->getWeeklyDepositLimit())
                );
            }
        }
    }

    public function isSelfExcluded(Utilisateur $user): bool
    {
        $exclusion = $this->selfExclusionRepository->findActiveForUser($user);

        return null !== $exclusion && $exclusion->isActive();
    }

    public function getActiveSelfExclusion(Utilisateur $user): ?\App\Entity\SelfExclusion
    {
        return $this->selfExclusionRepository->findActiveForUser($user);
    }

    public function assertCanBet(Utilisateur $user, string $amount): void
    {
        $limits = $user->getGamingLimits();
        if (!$limits) {
            return;
        }

        $today = new \DateTimeImmutable('today');
        $weekStart = $today->modify('monday this week');

        if (null !== $limits->getDailyBetLimit()) {
            $dailyTotal = $this->betRepository->sumBetsSince($user, $today);
            $projected = bcadd($dailyTotal, $amount, 2);
            if (bccomp($projected, $limits->getDailyBetLimit(), 2) > 0) {
                throw new \InvalidArgumentException(
                    sprintf('Cette mise dépasse votre plafond de mise quotidien (%s €).', $limits->getDailyBetLimit())
                );
            }
        }

        if (null !== $limits->getWeeklyBetLimit()) {
            $weeklyTotal = $this->betRepository->sumBetsSince($user, $weekStart);
            $projected = bcadd($weeklyTotal, $amount, 2);
            if (bccomp($projected, $limits->getWeeklyBetLimit(), 2) > 0) {
                throw new \InvalidArgumentException(
                    sprintf('Cette mise dépasse votre plafond de mise hebdomadaire (%s €).', $limits->getWeeklyBetLimit())
                );
            }
        }
    }

    public function getDepositUsage(Utilisateur $user): array
    {
        $wallet = $user->getWallet();
        $limits = $user->getGamingLimits();

        if (!$wallet || !$limits) {
            return [];
        }

        $today = new \DateTimeImmutable('today');
        $weekStart = $today->modify('monday this week');

        return [
            'dailyDeposited' => $this->transactionRepository->sumDepositsSince($wallet, $today),
            'weeklyDeposited' => $this->transactionRepository->sumDepositsSince($wallet, $weekStart),
            'dailyDepositLimit' => $limits->getDailyDepositLimit(),
            'weeklyDepositLimit' => $limits->getWeeklyDepositLimit(),
            'dailyBetLimit' => $limits->getDailyBetLimit(),
            'weeklyBetLimit' => $limits->getWeeklyBetLimit(),
        ];
    }
}
