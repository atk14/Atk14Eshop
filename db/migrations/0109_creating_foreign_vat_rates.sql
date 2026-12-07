-- Zahranicni sazby DPH (pokracovani db/migrations/0108_zz05_adding_rate_level_to_vat_rates.sql)

CREATE TABLE foreign_vat_rates (
	id SERIAL PRIMARY KEY,
	country CHAR(2) NOT NULL,
	rate_level VARCHAR(255) NOT NULL CHECK (rate_level IN ('standard','reduced','second_reduced')),
	vat_percent NUMERIC NOT NULL,
	UNIQUE(country,rate_level)
);

-- Sazby DPH ostatnich zemi EU + Velka Britanie (je v delivery_countries regionu EU, viz
-- db/migrations/0160_other_regions_migration.php). Zdroj: sazby pouzivane v referencni
-- implementaci (sesterska aplikace Dumlatek, vetev develop), zkontrolovano k datu teto migrace.
-- Sazby se meni jen obcas a kazda zmena patri do nove migrace, ne do admin UI.

-- Belgie
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('BE','standard',21);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('BE','reduced',6);

-- Bulharsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('BG','standard',20);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('BG','reduced',9);

-- Dansko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('DK','standard',25);

-- Estonsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('EE','standard',22);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('EE','reduced',9);

-- Finsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('FI','standard',25.5);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('FI','reduced',10);

-- Francie
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('FR','standard',20);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('FR','reduced',10);

-- Velka Britanie (neni v EU, ale je v delivery_countries regionu EU)
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('GB','standard',20);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('GB','reduced',5);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('GB','second_reduced',0);

-- Recko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('GR','standard',24);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('GR','reduced',6);

-- Holandsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('NL','standard',21);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('NL','reduced',9);

-- Irsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('IE','standard',23);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('IE','reduced',9);

-- Italie
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('IT','standard',22);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('IT','reduced',4);

-- Litva
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('LT','standard',21);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('LT','reduced',9);

-- Lotyssko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('LV','standard',21);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('LV','reduced',12);

-- Madarsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('HU','standard',27);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('HU','reduced',5);

-- Nemecko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('DE','standard',19);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('DE','reduced',7);

-- Polsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('PL','standard',23);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('PL','reduced',8);

-- Portugalsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('PT','standard',23);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('PT','reduced',6);

-- Rakousko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('AT','standard',20);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('AT','reduced',10);

-- Rumunsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('RO','standard',19);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('RO','reduced',9);

-- Slovensko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('SK','standard',23);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('SK','reduced',19);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('SK','second_reduced',5);

-- Slovinsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('SI','standard',22);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('SI','reduced',5);

-- Spanelsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('ES','standard',21);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('ES','reduced',4);

-- Svedsko
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('SE','standard',25);
INSERT INTO foreign_vat_rates (country,rate_level,vat_percent) VALUES('SE','reduced',6);
