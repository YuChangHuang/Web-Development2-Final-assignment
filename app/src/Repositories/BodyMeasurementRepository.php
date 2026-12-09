<?php

namespace App\Repositories;

use App\Framework\Repository;
use App\Models\BodyMeasurementModel;

class BodyMeasurementRepository extends Repository implements IBodyMeasurementRepository
{
    public function findByUserId(int $userId): ?BodyMeasurementModel
    {
        $sql = 'SELECT id, user_id, height_cm, inseam_cm, arm_span_cm, shoulder_width_cm, weight_kg, sternum_height_cm, arm_length_cm, thigh_length_cm, toe_touch, plank, riding_style, flexibility, experience, pain, consent_at, created_at, updated_at 
                FROM body_measurements WHERE user_id = :user_id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchObject(BodyMeasurementModel::class);
        return $result ?: null;
    }

    public function findById(int $id): ?BodyMeasurementModel
    {
        $sql = 'SELECT id, user_id, height_cm, inseam_cm, arm_span_cm, shoulder_width_cm, weight_kg, sternum_height_cm, arm_length_cm, thigh_length_cm, toe_touch, plank, riding_style, flexibility, experience, pain, consent_at, created_at, updated_at 
                FROM body_measurements WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchObject(BodyMeasurementModel::class);
        return $result ?: null;
    }

    public function create(BodyMeasurementModel $measurement): int
    {
        $sql = 'INSERT INTO body_measurements (user_id, height_cm, inseam_cm, arm_span_cm, shoulder_width_cm, weight_kg, sternum_height_cm, arm_length_cm, thigh_length_cm, toe_touch, plank, riding_style, flexibility, experience, pain, consent_at) 
                VALUES (:user_id, :height_cm, :inseam_cm, :arm_span_cm, :shoulder_width_cm, :weight_kg, :sternum_height_cm, :arm_length_cm, :thigh_length_cm, :toe_touch, :plank, :riding_style, :flexibility, :experience, :pain, :consent_at)';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':user_id', $measurement->user_id, \PDO::PARAM_INT);
        $stmt->bindValue(':height_cm', $measurement->height_cm);
        $stmt->bindValue(':inseam_cm', $measurement->inseam_cm);
        $stmt->bindValue(':arm_span_cm', $measurement->arm_span_cm, $measurement->arm_span_cm === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(':shoulder_width_cm', $measurement->shoulder_width_cm, $measurement->shoulder_width_cm === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(':weight_kg', $measurement->weight_kg, $measurement->weight_kg === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        foreach (['sternum_height_cm', 'arm_length_cm', 'thigh_length_cm', 'toe_touch', 'plank'] as $k) {
            $stmt->bindValue(':' . $k, $measurement->$k, $measurement->$k === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        }
        $stmt->bindValue(':riding_style', $measurement->riding_style);
        $stmt->bindValue(':flexibility', $measurement->flexibility);
        $stmt->bindValue(':experience', $measurement->experience);
        $stmt->bindValue(':pain', $measurement->pain, $measurement->pain === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(':consent_at', $measurement->consent_at, $measurement->consent_at === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->execute();
        return (int) $this->getConnection()->lastInsertId();
    }

    public function update(BodyMeasurementModel $measurement): void
    {
        $sql = 'UPDATE body_measurements SET height_cm = :height_cm, inseam_cm = :inseam_cm, 
                arm_span_cm = :arm_span_cm, shoulder_width_cm = :shoulder_width_cm, weight_kg = :weight_kg,
                sternum_height_cm = :sternum_height_cm, arm_length_cm = :arm_length_cm, thigh_length_cm = :thigh_length_cm,
                toe_touch = :toe_touch, plank = :plank,
                riding_style = :riding_style, flexibility = :flexibility, experience = :experience, pain = :pain, consent_at = :consent_at WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $measurement->id, \PDO::PARAM_INT);
        $stmt->bindValue(':height_cm', $measurement->height_cm);
        $stmt->bindValue(':inseam_cm', $measurement->inseam_cm);
        $stmt->bindValue(':arm_span_cm', $measurement->arm_span_cm, $measurement->arm_span_cm === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(':shoulder_width_cm', $measurement->shoulder_width_cm, $measurement->shoulder_width_cm === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(':weight_kg', $measurement->weight_kg, $measurement->weight_kg === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        foreach (['sternum_height_cm', 'arm_length_cm', 'thigh_length_cm', 'toe_touch', 'plank'] as $k) {
            $stmt->bindValue(':' . $k, $measurement->$k, $measurement->$k === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        }
        $stmt->bindValue(':riding_style', $measurement->riding_style);
        $stmt->bindValue(':flexibility', $measurement->flexibility);
        $stmt->bindValue(':experience', $measurement->experience);
        $stmt->bindValue(':pain', $measurement->pain, $measurement->pain === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->bindValue(':consent_at', $measurement->consent_at, $measurement->consent_at === null ? \PDO::PARAM_NULL : \PDO::PARAM_STR);
        $stmt->execute();
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM body_measurements WHERE id = :id';
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
    }
}
