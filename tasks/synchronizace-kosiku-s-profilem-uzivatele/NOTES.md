# Implementační poznámky — Synchronizace košíku s profilem uživatele

## Výchozí stav

- `Basket::CreateNewRecord4UserAndRegion($user, $region, $options)` (`app/models/basket.php`) — jediné místo, kde se při vytvoření košíku kopírují údaje z profilu uživatele. Rozlišuje doručovací adresu podle tří případů (poslední uložená `DeliveryAddress`, fakturační adresa profilu pokud je ve shodné zemi, nebo nic) a rozhoduje, kdy přidat i fakturační adresu (vyplněné IČ/DIČ, nebo doručovací adresa se liší od fakturační).
- `Basket::GetAddressFields()` (`app/models/basket_or_order.php`) — deklarativní seznam adresních polí, sdílený s `Order`.
- `User::setValues()` (`app/models/user.php`) — dosud řešilo jen transparentní hashování hesla, žádná vazba na `Basket`.

## Rozhodnutí

1. **Žádný nový sloupec v DB.** "Dotčenost" košíku se odvozuje porovnáním: před uložením profilu se pro každý otevřený košík spočítá, jaké hodnoty by do něj zkopíroval (ještě neuložený) profil; po uložení se porovná se skutečným stavem košíku. Pokud se shoduje, košík je "nedotčený" a smí se přepsat; pokud ne, zákazník si ho v checkoutu upravil sám a nechá se na pokoji.
2. **Adresní údaje se posuzují/aktualizují ve 3 nezávislých skupinách:**
   - `billing` — fakturační adresa (+ IČ/DIČ), vyplňuje se za stejných podmínek jako dosud v `CreateNewRecord4UserAndRegion()`.
   - `delivery_contact` — e-mail, jméno a telefon pro doručení. Tato pole zůstávají editovatelná zákazníkem, i když doručovací adresu samotnou předvyplní a znepřístupní zvolené výdejní místo/box (viz `Basket::deliveryAddressEditableByUser()`).
   - `delivery_address` — samotná doručovací adresa (ulice, město, PSČ, země, poznámka).
   - Důvod rozdělení `delivery_contact` od `delivery_address`: kdyby byly v jedné skupině, zvolení výdejního místa/boxu (které předvyplní jen samotnou adresu) by vždy způsobilo rozpor v adresních polích, takže by se kvůli tomu nikdy neaktualizovala ani kontaktní pole, i kdyby je zákazník vůbec neměnil.
   - Ruční úprava jedné skupiny v checkoutu nebrání automatické aktualizaci ostatních skupin při další změně profilu.
3. **Synchronizace je opt-in** přes novou option `User::setValues($values, ["sync_baskets" => true])`, výchozí hodnota `false`. Zapnuto je to jen v `UsersController::edit()` (veřejný namespace). Admin editace uživatele, API, importy apod. volají `setValues()`/`s()` beze změny a synchronizaci tím nijak nespouští.
   - Díky tomu se synchronizace nespustí ani při starých databázových migracích, které upravují uživatele dřív, než v databázi vůbec existuje tabulka `baskets` (např. `db/migrations/0002_reset_admins_password_migration.php`, tabulka vzniká až v `db/migrations/0107_baskets.sql`) — bez opt-in by to vyžadovalo zvláštní ošetření existence tabulky.

## Implementace

- `Basket::_GetValuesFromUserProfile($user, $delivery_countries_allowed)` (`app/models/basket.php`) — vytažená a rozdělená mapovací logika z `CreateNewRecord4UserAndRegion()`. Vrací `["billing" => [...], "delivery_contact" => [...], "delivery_address" => [...]]`. `CreateNewRecord4UserAndRegion()` teď jen slije všechny skupiny do `$update_ar` — beze změny chování.
- `Basket::SyncAddressDataForUser($user, $baskets, $old_values_by_basket_id)` — pro každý košík nezávisle projde všechny skupiny vrácené `_GetValuesFromUserProfile()`, porovná starou hodnotu s aktuálním stavem košíku (`_ValuesUnchangedByUser()`) a tu skupinu, která se neliší, přepíše novými hodnotami z profilu.
- `User::setValues()` (`app/models/user.php`):
  1. Nová option `sync_baskets` (default `false`) se z `$options` před voláním `parent::setValues()` odstraní (dál se nepředává).
  2. Pokud je `sync_baskets` zapnuté a jde o existujícího, neanonymního uživatele (`isAnonymous()` — `User::ID_ANONYMOUS` je sdílený systémový účet, ne skutečný profil), najdou se `Basket::FindAll("user_id", $this)` a pro každý se zapamatuje `_GetValuesFromUserProfile()` se starými hodnotami.
  3. Zavolá se `parent::setValues()`.
  4. Zavolá se `Basket::SyncAddressDataForUser()` s nasbíranými starými hodnotami.
- `UsersController::edit()` (`app/controllers/users_controller.php`) — jediné místo, které zapíná `$this->logged_user->s($d, ["sync_baskets" => true])`.

## Vedlejší zjištění: fallback na fakturační adresu bez IČ/DIČ

`Basket::CreateNewRecord4UserAndRegion()` už předtím (nezávisle na této úloze) vyplňovala fakturační adresu i bez IČ/DIČ, pokud se nepodařilo zjistit doručovací adresu — tedy když neexistuje uložená `DeliveryAddress` a zároveň adresa z profilu není v zemích povolených pro doručení daného regionu. V takovém případě porovnání "liší se doručovací a fakturační adresa" vyjde kladně, protože doručovací adresa je prázdná. Ověřeno existujícím testem `test_CreateNewRecord4UserAndRegion` (případ B) a porovnáním se stavem kódu před touto úlohou — nejde o regresi způsobenou touto změnou; `_GetValuesFromUserProfile()` tuto logiku přebírá beze změny.

## Testy

- `test/models/tc_basket.php`:
  - `test_sync_baskets_option_defaults_to_off` — bez explicitní option se košík při změně profilu nezmění.
  - `test_sync_baskets_option_enabled_explicitly_works` — s `["sync_baskets" => true]` se aktualizuje.
  - `test_address_data_synced_from_user_profile` — uživatel se dvěma košíky (region `CR` i `czechoslovakia`); změna profilu aktualizuje oba nedotčené košíky; po ruční úpravě jednoho košíku další změna profilu už ten košík nepřepíše, druhý ano.
  - `test_billing_and_delivery_data_synced_independently` — ruční úprava jen doručovacího kontaktu nebrání automatické aktualizaci fakturační skupiny při další změně profilu (a naopak).
  - `test_delivery_contact_and_delivery_address_synced_independently` — simulace výběru výdejního místa/boxu; doručovací kontakt se dál aktualizuje z profilu, adresa zůstává "zamrzlá" na hodnotě z boxu.
- `cd test/models && ATK14_ENV=test ../../scripts/run_unit_tests tc_basket` — 50/50 OK.
- `ATK14_ENV=test ../../scripts/run_unit_tests tc_user` (models) a `tc_users` (controllers, veřejný namespace i admin) — OK.
- `./scripts/run_all_tests` — čistý běh bez chyb.
- Ověřeno i přehrání celé migrační historie od prázdné databáze (`./scripts/create_database && ./scripts/migrate`) — bez explicitně zapnuté option `sync_baskets` se staré migrace manipulující s uživatelem (např. `0002_reset_admins_password_migration.php`) tabulky `baskets` vůbec nedotknou.

## Mimo rozsah

- Žádná migrace/schema change.
- Žádné promítnutí zpět z košíku do profilu.
- Fallback na fakturační adresu bez IČ/DIČ (viz výše) — jde o existující chování, neřešeno v rámci této úlohy.
