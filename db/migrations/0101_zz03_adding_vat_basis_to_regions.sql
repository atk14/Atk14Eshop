-- Ktera z cen (bez/s DPH) je pro zakazniky daneho regionu fixni/nativni -- "excl_vat"
-- (velkoobchodne, default, cena bez DPH je fixni, cena s DPH se pro zahranicni zemi dopocita) nebo
-- "incl_vat" (maloobchodne, cena s DPH je fixni). Drive globalni
-- VAT_BASIS/VAT_BASIS_<KOD> konstanty v config/settings.php, ted per-region sloupec -- viz
-- Region::fixedPriceIsInclVat(), PriceFinder::fixedPriceIsInclVat().
ALTER TABLE regions ADD COLUMN vat_basis VARCHAR(255) NOT NULL DEFAULT 'excl_vat' CHECK (vat_basis IN ('excl_vat','incl_vat'));
