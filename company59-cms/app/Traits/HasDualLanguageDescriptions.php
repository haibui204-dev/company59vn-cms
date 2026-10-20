<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasDualLanguageDescriptions
{
    /**
     * Save or update bilingual (VI/EN) descriptions for composite primary key models.
     *
     * @param Model $model Parent Eloquent model instance
     * @param string $descriptionModelClass Description model class name (e.g. CongtrinhxaydungDescription::class)
     * @param string $foreignKey Column name linking to parent (e.g. 'congtrinhxaydung_id')
     * @param array $viData Vietnamese attributes (language_id = 1)
     * @param array $enData English attributes (language_id = 2)
     * @param array $fallbackFields Fields that fallback to VI when EN is null/empty
     * @return void
     */
    public function syncDualLanguageDescriptions(
        Model $model,
        string $descriptionModelClass,
        string $foreignKey,
        array $viData,
        array $enData,
        array $fallbackFields = ['name', 'title', 'intro', 'description']
    ): void {
        $parentId = $model->getAttribute($foreignKey) ?? $model->getKey();

        // 1. Process English fallbacks
        foreach ($fallbackFields as $field) {
            if (empty($enData[$field]) && !empty($viData[$field])) {
                $enData[$field] = $viData[$field];
            }
        }

        // 2. Sync Vietnamese (language_id = 1)
        $this->persistLanguageDescription(
            $descriptionModelClass,
            $foreignKey,
            $parentId,
            1,
            $viData
        );

        // 3. Sync English (language_id = 2)
        $this->persistLanguageDescription(
            $descriptionModelClass,
            $foreignKey,
            $parentId,
            2,
            $enData
        );
    }

    /**
     * Perform deterministic composite key update or create to prevent 'WHERE id IS NULL' errors.
     */
    protected function persistLanguageDescription(
        string $descriptionModelClass,
        string $foreignKey,
        mixed $parentId,
        int $languageId,
        array $attributes
    ): void {
        $exists = $descriptionModelClass::where($foreignKey, $parentId)
            ->where('language_id', $languageId)
            ->exists();

        if ($exists) {
            $descriptionModelClass::where($foreignKey, $parentId)
                ->where('language_id', $languageId)
                ->update($attributes);
        } else {
            $descriptionModelClass::create(array_merge(
                [
                    $foreignKey   => $parentId,
                    'language_id' => $languageId,
                ],
                $attributes
            ));
        }
    }
}
