Synchronizace košíku s profilem uživatele
==========================================

Při vytvoření košíku (`Basket`) pro přihlášeného uživatele se do něj jednorázově zkopírují fakturační a doručovací údaje z jeho profilu (`User`). Během checkoutu si zákazník tyto údaje v košíku může libovolně přepsat — to je žádoucí a zůstává beze změny.

Problém: když zákazník později upraví svůj profil (akce `users/edit`), žádný jeho existující (otevřený) košík se nezaktualizuje. Očekávané chování je, že se zároveň se změnou profilu automaticky aktualizují i odpovídající údaje v košíku — ale jen tehdy, pokud je zákazník v košíku během checkoutu ještě ručně neupravil.

Je potřeba myslet na to, že uživatel může mít víc otevřených košíků najednou — maximálně jeden na každý nákupní region (`Region`).

Synchronizaci chceme mít možnost zapínat a vypínat přes novou option v `User::setValues()`. Výchozí hodnota bude vypnuto; zapneme ji jen tam, kde to dává smysl — tedy v akci `users/edit` ve veřejném namespace. Admin editace uživatele, API, importy apod. mají zůstat beze změny.
