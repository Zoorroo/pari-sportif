<?php

namespace App\EventListener;

use App\Service\ResponsibleGamingService;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

#[AsEventListener(event: KernelEvents::REQUEST, priority: -20)]
class ApplyPendingLimitsListener
{
    private const CACHE_KEY = 'limits_pending_last_apply';
    private const THROTTLE_SECONDS = 60;

    public function __construct(
        private readonly ResponsibleGamingService $responsibleGamingService,
        private readonly CacheInterface $cache,
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $route = $event->getRequest()->attributes->get('_route');
        if (\in_array($route, ['_wdt', '_profiler'], true)) {
            return;
        }

        $this->cache->get(self::CACHE_KEY, function (ItemInterface $item): int {
            $item->expiresAfter(self::THROTTLE_SECONDS);

            return $this->responsibleGamingService->applyPendingLimits();
        });
    }
}
