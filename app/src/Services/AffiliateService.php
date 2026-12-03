<?php

namespace App\Services;

use App\Config;
use App\Models\BikeOfferModel;
use App\Repositories\BikeOfferRepository;
use App\Repositories\BikeRepository;

/**
 * "Check price" shop links. The browser only ever sees our own /go/{offerId} link;
 * the redirect adds the affiliate tracking on the server.
 */
class AffiliateService
{
    /** Pages allowed in the ?from= value of an outbound link, so the click log stays clean. */
    public const SOURCE_PAGES = ['detail', 'compare', 'ranking', 'guide'];

    private BikeOfferRepository $offers;

    public function __construct(?BikeOfferRepository $offers = null)
    {
        $this->offers = $offers ?? new BikeOfferRepository();
    }

    /** @return list<array<string, mixed>> */
    public function offersForModel(string $brand, string $model, ?int $bikeId, string $sourcePage): array
    {
        return array_map(
            fn (BikeOfferModel $o) => $this->toArray($o, $bikeId, $sourcePage),
            $this->offers->findActiveByModel($brand, $model)
        );
    }

    /**
     * All active offers grouped by "brand|model". Use for pages that list many bikes.
     *
     * @return array<string, list<BikeOfferModel>>
     */
    public function allOffersByModel(): array
    {
        $grouped = [];
        foreach ($this->offers->findAllActive() as $o) {
            $grouped[self::modelKey($o->brand, $o->model)][] = $o;
        }
        return $grouped;
    }

    /**
     * @param array<string, list<BikeOfferModel>> $grouped from allOffersByModel()
     * @return list<array<string, mixed>>
     */
    public function pick(array $grouped, string $brand, string $model, ?int $bikeId, string $sourcePage): array
    {
        return array_map(
            fn (BikeOfferModel $o) => $this->toArray($o, $bikeId, $sourcePage),
            $grouped[self::modelKey($brand, $model)] ?? []
        );
    }

    public function findOffer(int $offerId): ?BikeOfferModel
    {
        return $offerId > 0 ? $this->offers->findActiveById($offerId) : null;
    }

    public function buildOutboundUrl(BikeOfferModel $offer): string
    {
        $productUrl = $offer->product_url;
        $program = Config::AFFILIATE_RETAILERS[$offer->retailer_key] ?? null;

        if (!$program || empty($program['enabled']) || empty($program['link_template'])) {
            return $productUrl;
        }

        return strtr($program['link_template'], [
            '{url}' => rawurlencode($productUrl),
            '{raw_url}' => $productUrl,
        ]);
    }

    public function logClick(BikeOfferModel $offer, ?int $bikeId, ?string $sourcePage): void
    {
        if (!in_array($sourcePage, self::SOURCE_PAGES, true)) {
            $sourcePage = null;
        }
        if ($bikeId !== null && !$this->bikeMatchesOffer($bikeId, $offer)) {
            $bikeId = null; // ?bike= is user-editable; only keep it if it is a size of this offer's model
        }
        $this->offers->logClick((int) $offer->id, $bikeId, $sourcePage);
    }

    private function bikeMatchesOffer(int $bikeId, BikeOfferModel $offer): bool
    {
        if ($bikeId < 1) {
            return false;
        }
        $bike = (new BikeRepository())->findById($bikeId);
        return $bike !== null && $bike->brand === $offer->brand && $bike->model === $offer->model;
    }

    /** @return array<string, mixed> */
    private function toArray(BikeOfferModel $o, ?int $bikeId, string $sourcePage): array
    {
        $query = ['from' => $sourcePage];
        if ($bikeId !== null) {
            $query['bike'] = $bikeId;
        }
        return [
            'id' => (int) $o->id,
            'retailer' => $o->retailer_name,
            'price' => $o->price !== null ? (float) $o->price : null,
            'currency' => $o->currency,
            'url' => '/go/' . (int) $o->id . '?' . http_build_query($query),
        ];
    }

    private static function modelKey(string $brand, string $model): string
    {
        return $brand . '|' . $model;
    }
}
