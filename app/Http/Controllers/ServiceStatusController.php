<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class ServiceStatusController extends Controller
{
    /**
     * Whether each published service is reachable, keyed by service id.
     *
     * Results are cached briefly, so visitors cannot make the server probe faster than that.
     */
    public function __invoke(): JsonResponse
    {
        $services = Service::published()->get();
        $statuses = [];
        $unchecked = [];

        foreach ($services as $service) {
            $cached = Cache::get($this->cacheKey($service));

            if ($cached === null) {
                $unchecked[] = $service;
            } else {
                $statuses[$service->id] = $cached;
            }
        }

        foreach (Service::probeMany($unchecked) as $id => $milliseconds) {
            $statuses[$id] = ['online' => $milliseconds !== null, 'ms' => $milliseconds];
            Cache::put($this->cacheKey($services->firstWhere('id', $id)), $statuses[$id], 20);
        }

        return response()->json((object) $statuses);
    }

    private function cacheKey(Service $service): string
    {
        return 'service-status.'.$service->id.'.'.md5($service->url);
    }
}
