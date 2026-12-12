-- Zahranicni sazby DPH
--
-- vat_rates zustava pouze pro tuzemske (ceske) sazby, pribyva jen rate_level (pro mapovani
-- urovne sazby, viz VatRate::GetCorrespondingVatPercentForCountry()). Zahranicni sazby jdou
-- do samostatne tabulky foreign_vat_rates (viz db/migrations/0109_creating_foreign_vat_rates.sql),
-- aby se vat_rates nemusela nijak rozlisovat na "editovatelne v adminu" vs. "jen pro migrace" --
-- zahranicni sazby v adminu proste vubec nejsou, nejsou Rankable ani Translatable, jen cisty
-- ciselnik pro vypocet.

ALTER TABLE vat_rates ADD COLUMN rate_level VARCHAR(255) CHECK (rate_level IN ('standard','reduced','second_reduced'));
CREATE UNIQUE INDEX unq_vatrates_ratelevel ON vat_rates(rate_level) WHERE rate_level IS NOT NULL;

-- Klasifikace stavajicich (ceskych) sazeb podle urovne.
-- Historicke/nepouzivane kody (reduced_15, reduced_10) zustavaji bez rate_level --
-- nejsou soucasti mapovani urovni, jsou jen FK cilem starych objednavek.
UPDATE vat_rates SET rate_level='standard' WHERE code='default';
UPDATE vat_rates SET rate_level='reduced' WHERE code='reduced_12';
UPDATE vat_rates SET rate_level='second_reduced' WHERE code='zero';
