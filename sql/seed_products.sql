-- =====================================================================
--  FURSKETCH — production product seed
--
--  Replaces the eight placeholder products shipped in fursketch.sql with
--  a curated watercolour catalogue that points at the real illustration
--  files uploaded to assets/img/samples/.
--
--  How to run:
--    1. cPanel > phpMyAdmin > select the fursketch database.
--    2. Import tab > choose this file > Go.
--    3. Reload fursketch.com/shop.php — the eight tiles are now live.
--
--  Safe to re-run: the transaction removes the eight placeholders by
--  their original slugs before re-inserting, so it will not touch any
--  products you have added manually.
--
--  All eight images are Pixabay Content License (free commercial use,
--  no attribution required). Source pages are listed in comments below
--  in case you ever want to swap one out.
-- =====================================================================

SET NAMES utf8mb4;

START TRANSACTION;

-- Remove the placeholder catalogue by its original slugs, so this file
-- is idempotent and only ever affects the eight seed rows.
DELETE FROM products WHERE slug IN (
  'sitting-whippet',
  'golden-in-the-long-grass',
  'border-collie-study',
  'dachshund-twice',
  'six-small-dogs-printable-set',
  'spaniel-in-winter-light',
  'greyhound-profile',
  'terrier-unimpressed',
  -- Also clear any prior run of this seed
  'golden-wash-watercolour-retriever',
  'first-sit-puppy-in-watercolour',
  'studio-portrait-painted-pet',
  'wildflower-pup-watercolour-study',
  'little-pug-in-bloom',
  'loose-brushwork-hound',
  'colour-pop-painted-dog',
  'aquarelle-companion'
);

-- Insert the real catalogue.
INSERT INTO products
  (category_id, title, slug, description, price, sale_price,
   preview_image, dimensions, formats, is_featured, is_active, created_at)
VALUES
  -- 1. https://pixabay.com/illustrations/dog-watercolor-pet-card-3144903/
  (2, 'Golden Wash — Watercolour Retriever',
      'golden-wash-watercolour-retriever',
      'Warm ochres and honeyed browns applied in loose watercolour washes. A soft, portrait-first study drawn from a favourite reference photo — the kind of piece that sits happily above a mantelpiece.',
      22.00, NULL,
      'assets/img/samples/watercolour-1.jpg',
      '4000 x 5000 px, 300 dpi', 'PNG, JPG, PDF',
      1, 1, '2026-02-04 10:00:00'),

  -- 2. https://pixabay.com/illustrations/dog-animal-watercolor-5695088/
  (2, 'First Sit — Puppy in Watercolour',
      'first-sit-puppy-in-watercolour',
      'A puppy captured mid-sit in modern watercolour. Transparent background so the piece prints cleanly on any paper stock, from cool white to warm cream.',
      18.00, 15.00,
      'assets/img/samples/watercolour-2.png',
      '4500 x 4500 px, 300 dpi', 'PNG, JPG',
      1, 1, '2026-02-18 10:00:00'),

  -- 3. https://pixabay.com/illustrations/dog-pet-painting-portrait-8262641/
  (3, 'Studio Portrait — Painted Pet',
      'studio-portrait-painted-pet',
      'A stylised painted portrait with a character-driven feel — closer to the commissioned-portrait style people send in for gifts. High-resolution, print-perfect to A2.',
      26.00, NULL,
      'assets/img/samples/watercolour-3.png',
      '5000 x 5000 px, 300 dpi', 'PNG, JPG, PDF',
      1, 1, '2026-03-02 10:00:00'),

  -- 4. https://pixabay.com/illustrations/dog-4124525/
  (2, 'Wildflower Pup — Watercolour Study',
      'wildflower-pup-watercolour-study',
      'Loose brushwork, a scatter of wildflower colour, a dog quietly in the middle of it. Painted for anyone whose dog spends more time in the meadow than the house.',
      20.00, NULL,
      'assets/img/samples/watercolour-4.png',
      '4500 x 3400 px, 300 dpi', 'PNG, JPG',
      0, 1, '2026-03-19 10:00:00'),

  -- 5. https://pixabay.com/illustrations/pug-4096060/
  (3, 'Little Pug in Bloom',
      'little-pug-in-bloom',
      'A pug in soft, fresh watercolour, surrounded by a wash of spring colour. A gentle, cheerful piece — pug people know who they are.',
      16.00, NULL,
      'assets/img/samples/watercolour-5.png',
      '4500 x 4500 px, 300 dpi', 'PNG, JPG',
      0, 1, '2026-04-08 10:00:00'),

  -- 6. https://pixabay.com/illustrations/dog-5697776/
  (1, 'Loose Brushwork Hound',
      'loose-brushwork-hound',
      'A quieter piece — a single hound in loose brush strokes, most of the page left as breathing room. Pairs beautifully with First Sit as a two-print set.',
      18.00, NULL,
      'assets/img/samples/watercolour-6.png',
      '4500 x 4500 px, 300 dpi', 'PNG, JPG, PDF',
      0, 1, '2026-05-01 10:00:00'),

  -- 7. https://pixabay.com/illustrations/dog-7712553/
  (4, 'Colour Pop — Painted Dog',
      'colour-pop-painted-dog',
      'A more contemporary piece: bold, painterly colour over a confident outline. A statement print for a wall that wants something loud.',
      28.00, 22.00,
      'assets/img/samples/watercolour-7.jpg',
      '3000 x 4200 px, 300 dpi', 'PNG, PDF',
      1, 1, '2026-05-22 10:00:00'),

  -- 8. https://pixabay.com/illustrations/dog-5037290/
  (2, 'Aquarelle Companion',
      'aquarelle-companion',
      'A quiet aquarelle painting — soft edges, restrained palette, an unmistakably fond portrait. Delivered at high resolution so it prints crisp at any size up to A2.',
      24.00, NULL,
      'assets/img/samples/watercolour-8.jpg',
      '3800 x 2500 px, 300 dpi', 'PNG, JPG',
      1, 1, '2026-06-12 10:00:00');

COMMIT;

-- Done. Reload fursketch.com/shop.php — you should see the eight new tiles.