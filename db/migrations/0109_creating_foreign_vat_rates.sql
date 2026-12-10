-- Zahranicni sazby DPH (pokracovani db/migrations/0108_zz05_adding_rate_level_to_vat_rates.sql)
--
-- Jen schema, zamerne bez dat. Atk14Eshop je obecny skeleton (viz CLAUDE.md), ne konkretni
-- klientska appka -- kdyby tahle migrace vyplnovala konkretni sazby, pritekly by mergem
-- do kazde appky, ktera z nej dedi, bez ohledu na to, jestli o ne stoji. Konkretni vyplneni
-- je zalezitost jednotlive instalace: az ji admin eshopu vyzada, pridej v tamnim repu novou
-- migraci s INSERT prikazy -- hotovy seznam k prekopirovani je v
-- tasks/zahranicni-sazby-dph/reference_foreign_vat_rates.sql.
--
-- Do te doby zustava tabulka prazdna a VatRate::GetVatPercentForCountry()/
-- GetCorrespondingVatPercentForCountry() se chovaji podle sveho fallbacku -- pouziji se
-- tuzemske sazby z vat_rates pro kazdou zemi.

CREATE SEQUENCE seq_foreign_vat_rates;
CREATE TABLE foreign_vat_rates (
	id INTEGER PRIMARY KEY DEFAULT NEXTVAL('seq_foreign_vat_rates'),
	country CHAR(2) NOT NULL,
	rate_level VARCHAR(255) NOT NULL CHECK (rate_level IN ('standard','reduced','second_reduced')),
	vat_percent NUMERIC NOT NULL,

	UNIQUE(country,rate_level)
);
