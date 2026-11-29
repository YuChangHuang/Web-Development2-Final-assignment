<?php

namespace App\Repositories;

use App\Framework\Repository;
use App\Models\BikeOfferModel;

class BikeOfferRepository extends Repository
{
    private const COLUMNS = 'id, brand, model, retailer_key, retailer_name, product_url, price, currency,
                is_active, sort_order, created_at, updated_at';

    /** @return BikeOfferModel[] */
    public function findAllActive(): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ' FROM bike_offers WHERE is_active = 1 ORDER BY brand, model, sort_order, id';
        return $this->getConnection()->query($sql)->fetchAll(\PDO::FETCH_CLASS, BikeOfferModel::class);
    }

    /** @return BikeOfferModel[] */
    public function findActiveByModel(string $brand, string $model): array
    {
        $sql = 'SELECT ' . self::COLUMNS . ' FROM bike_offers
                WHERE is_active = 1 AND brand = :brand AND model = :model
                ORDER BY sort_order, id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':brand', $brand);
        $stmt->bindValue(':model', $model);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_CLASS, BikeOfferModel::class);
    }

    public function findActiveById(int $id): ?BikeOfferModel
    {
        $sql = 'SELECT ' . self::COLUMNS . ' FROM bike_offers WHERE id = :id AND is_active = 1';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchObject(BikeOfferModel::class);
        return $result ?: null;
    }

    public function logClick(int $offerId, ?int $bikeId, ?string $sourcePage): void
    {
        $sql = 'INSERT INTO affiliate_clicks (offer_id, bike_id, source_page) VALUES (:offer_id, :bike_id, :source_page)';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':offer_id', $offerId, \PDO::PARAM_INT);
        $stmt->bindValue(':bike_id', $bikeId, $bikeId === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->bindValue(':source_page', $sourcePage, $sourcePage === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->execute();
    }
}
