<?php

// TODO: Review — expose the same upload limits to validation and the frontend.
return [
    // Positions 128–255 are reserved for reordering within a transaction.
    'max_images_per_pin' => min(100, max(1, (int) env('PIN_IMAGE_LIMIT', 10))),
    'max_image_size_kb' => 20480,
];
