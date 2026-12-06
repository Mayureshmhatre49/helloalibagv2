<?php

namespace App\Contracts;

/**
 * Turns an owner's rough notes into a listing description plus search-result
 * text. The owner always reviews and edits the result before submitting.
 */
interface ListingWriter
{
    /** False when no API key is configured or the feature is switched off. */
    public function isAvailable(): bool;

    /**
     * @param  array{category: string, category_slug: string, title: ?string, area: ?string, price: ?string, notes: string}  $input
     * @return array{description: string, meta_title: string, meta_description: string}
     *
     * @throws \App\Services\Ai\ListingWriterException when no usable draft could be produced
     */
    public function write(array $input): array;
}
