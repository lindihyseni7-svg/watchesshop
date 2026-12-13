-- Lets the admin hide products from the storefront without deleting them, and hides the
-- catalog entries that reuse another product's photo so every visible model has its own image.
ALTER TABLE orat ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER stock;
CREATE INDEX IF NOT EXISTS idx_orat_active ON orat (is_active);

UPDATE orat SET is_active = 0 WHERE slug IN (
    'audemars-piguet-royal-oak-silver',
    'jacob-co-bugatti-crystal',
    'rolex-cosmograph-daytona',
    'bulova-marine-star-blue',
    'bulova-sutton-rectangular',
    'philipp-plein-rainbow-black',
    'philipp-plein-red-crystal',
    'diesel-ms9-blue',
    'diesel-framed-red',
    'seiko-black-limited',
    'gucci-automatic-blue',
    'alpina-extreme-pink',
    'emporio-armani-solar-diver',
    'smart-watch-industrial',
    'rolex-sea-dweller-card'
);

-- o0.jpg shows a King Seiko, not a Submariner; o1.jpg shows a Day-Date, not a Daytona.
UPDATE orat SET is_active = 0 WHERE slug = 'rolex-submariner-date';
UPDATE orat SET emri = 'Rolex Day-Date 36 Turquoise', modeli = 'Day-Date 36', slug = 'rolex-day-date-36-turquoise'
WHERE slug = 'rolex-daytona-oysterflex';
