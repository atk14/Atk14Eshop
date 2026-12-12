-- Snapshot sazeb DPH zeme zakaznika, podle ktere byla objednavka vytvorena (viz Order::getVatRatesData()).
ALTER TABLE orders ADD COLUMN vat_rates_data JSON;
