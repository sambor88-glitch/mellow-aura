# MellowAura

Sklep i strona pracowni ceramiki Kasi Samborskiej z Krakowa. W repozytorium jest prototyp, dokumentacja
i szkielet aplikacji Laravel 13 (katalogi `app/`, `config/`, `public/` itd.). Serwer serwuje wyłącznie `public/`.

## Język odpowiedzi

Decyzja Macieja 27.10: **Claude zawsze pisze po polsku** — w każdej sesji, wątku i podsesji, także po
powiadomieniach z GitLaba, harmonogramu i innych sesji. Dotyczy czatu, komentarzy i worklogów w Jirze, tytułów
i opisów MR-ów, komentarzy na GitLabie, wiadomości commitów, raportów i wiadomości do innych sesji.
Po angielsku zostaje tylko kod (sekcja „Język kodu”) i terminy techniczne z krótkim polskim wyjaśnieniem.
Także krótkie komunikaty w trakcie pracy („Sprawdzam CI…”), podsumowania na koniec tury i odpowiedzi po
przypomnieniach systemowych — 30.10 sesja MA-295 pisała je po angielsku mimo tej zasady (przypomnienie Macieja).

## Źródła prawdy

| Plik | Rozstrzyga |
| --- | --- |
| `Aura - strona glowna.html`, `Aura - ekrany.html` | wygląd i ruch (kierunek „Aura” od 22.09.2026) — przenoś do Blade, nie projektuj od nowa |
| `Aura - panel.html` | wygląd panelu: „Na dziś”, menu w grupach z licznikami, menu na telefonie, niezapisane zmiany, wymagany Paczkomat w kasie (MA-248…MA-251) |
| `MellowAura.dc.html` | teksty, ceny, przebieg i zachowanie każdego ekranu; jego wygląd zastąpiła Aura |
| `Specyfikacja wdrozenia - MellowAura.dc.html` | adresy, tytuły, opisy, JSON-LD, zakres panelu, integracje |
| `Plan wdrozenia - Laravel krok po kroku.dc.html` | stos, schemat bazy; daty z harmonogramu są nieaktualne (sekcja „Termin startu”) |
| `Plan wdrozenia - dwujezycznosc i sprzedaz UE.dc.html` | drugi język, druga waluta, strefy wysyłki, próg WSTO — rozstrzyga wszystko, co dotyczy `/en/` i euro |
| `.claude/skills/` | paleta, efekty, komponenty, UX, teksty, dostępność — kolory, kroje i efekty zmieniasz tylko w `mellowaura-design` |

Pliki `.dc.html` otwierają się w przeglądarce i muszą leżeć obok `support.js`
(dokumenty do druku także obok `doc-page.js`).

## Termin startu

Data startu nie jest ustalona — może przesunąć się na nowy rok (decyzja Macieja 1.11). Nie planuj, nie ustalaj
priorytetów i nie skracaj zakresu pod konkretną datę. Daty w starszych dokumentach i zadaniach (30.11, „do 10 listopada”,
„przed świętami”) są nieaktualne.

## Stos

Laravel 13 + Blade, Alpine.js, GSAP z ScrollTrigger, Lenis, three.js (tylko kubek 3D), `@google/model-viewer` (tylko „Zobacz u siebie”, AR — MA-310) i SortableJS (tylko przeciąganie w panelu: kolejność produktów — MA-307, drzewo kategorii — MA-351) przez npm, MySQL, własny panel na Blade (nie Filament), paczki Spatie: medialibrary,
sitemap, schema-org. Powiadomienia push panelu (MA-345) bez paczki — szyfrowanie i VAPID na OpenSSL w `Admin\Support\Push\WebPush`,
bo `minishlink/web-push` wymaga Guzzle 7, a Laravel 13 ma Guzzle 8. Serwer na Forge, przed nim Cloudflare. PHP 8.4 lokalnie i na serwerze.
Bez Next.js, Astro i WooCommerce — uzasadnienie w planie, punkt 3.

Kasia sprzedaje **bez JDG i nie będzie jej zakładać** — decyzja Macieja 29.12.2026. To działalność nierejestrowana
(art. 5 Prawa przedsiębiorców), więc nie proponuj rejestracji firmy, NIP-u, REGON-u ani umowy z operatorem jako kroku do startu.
Cała sprzedaż w kwartale (sklep, warsztaty, wypał, SumUp) musi zmieścić się w limicie: 10 813,50 zł w 2026, 11 137,50 zł od 1.01.2027.
Pilnuje go licznik w panelu (MA-360).

Płatności bez operatora (MA-359): **BLIK na telefon** na numer z panelu i **przelew tradycyjny**. Klientka płaci sama po złożeniu
zamówienia, a Kasia potwierdza wpłatę w panelu („Wpłata doszła”, `Checkout\Actions\ConfirmManualPayment`). Obsługuje to
`Payments\Gateways\ManualGateway`, działa też na produkcji. Zamówienie ma termin zapłaty `orders.payment_due_at`
(liczba dni z panelu, `payment_due_days`); do tego czasu sztuki są zarezerwowane, a ze stanu schodzą dopiero po potwierdzeniu wpłaty.
Bez numeru w panelu (`blik_phone`) kasa pokazuje sam przelew. Numeru, adresu i rachunku nie wpisujemy do repozytorium.
**Bez Stripe** — decyzja Macieja, usunięty w MA-167. Kod Przelewy24 (`Przelewy24Gateway`, BLIK kodem, karta, szybki przelew)
zostaje wyłączony: `PRZELEWY24_ENABLED=false` jest domyślne. Testy bramki włączają ją w `phpunit.xml`. Wyłączonej bramki
nie usuwaj i nie opisuj klientkom metod, których nie ma — pytaj `PaymentMethod::for` i `PaymentMethod::online`.
Odbiór osobisty jest pod adresem sprzedawcy z panelu (`company_address`), nie w pracowni. Adres pracowni nadal nigdzie się nie pokazuje.

## Moduły

Kod jest modularny: każdy obszar sklepu to osobny moduł w `app/Modules/<Name>`, w przestrzeni nazw
`App\Modules\<Name>`. Bez paczek do modułów — zwykłe mechanizmy Laravela.

```text
app/Modules/Catalog/
├── CatalogServiceProvider.php   # dziedziczy po Shared\ModuleServiceProvider; wpis w bootstrap/providers.php
├── Actions/                     # jedna operacja biznesowa na klasę, np. DecrementStock
├── Database/Factories/  Database/Migrations/  Database/Seeders/
├── Events/  Listeners/
├── Http/Controllers/Admin/      # ekrany panelu tego modułu
├── Http/Requests/
├── Models/
├── resources/views/             # widoki pod przestrzenią catalog::
└── routes/web.php  routes/admin.php
```

- `App\Modules\Shared\ModuleServiceProvider` sam wczytuje trasy, widoki i migracje modułu oraz wskazuje
  Laravelowi fabryki modeli w `Database/Factories`. Provider modułu tylko po nim dziedziczy.
- Katalogi z klasami PHP zawsze z wielkiej litery (`Database/Factories`, nie `database/factories`).
  macOS nie rozróżnia wielkości liter, Linux na serwerze tak — zła nazwa działa lokalnie i psuje się dopiero na Forge.
- Moduł zapisuje tylko do swoich tabel. Inny moduł zmienia jego dane wyłącznie przez jego akcje
  (`Checkout` wywołuje `Catalog\Actions\DecrementStock`, nie pisze do `product_variants`).
- Czytać cudze dane przez relację Eloquent wolno.
- Zdarzenia służą do skutków ubocznych: maile, etykiety InPost, logi. Stanu magazynu nie zdejmuje się
  w listenerze z kolejki — musi zejść w tej samej transakcji co potwierdzenie płatności.
- Mail dziedziczy po `Shared\Mail\QueuedMail`: idzie przez kolejkę, ponawia się przez dwie godziny, a jeśli nie wyjdzie,
  trafia do panelu „Niewysłane maile” z opisem z `description()`. Wyjątek to odpowiedź na reklamację — Kasia musi
  od razu wiedzieć, czy wyszła. Alerty techniczne (`Monitoring\Support\Alerts`) idą od razu, nigdy przez kolejkę.
- Ekrany panelu należą do modułu, którego dotyczą. `Admin` daje tylko logowanie, układ panelu, menu i wyszukiwarkę
  (MA-308) — wyniki do niej każdy moduł dodaje sam, przez `SearchProvider` w swoim providerze.
- Testy: `tests/Feature/<Name>` i `tests/Unit/<Name>`.

Pierwsza fala: `Shared` (układ strony, komponenty Blade, formatowanie kwot, SEO), `Localization` (prefiks
`/en/`, slugi per język, przełącznik — wchodzi przed modułami z tłumaczonymi treściami), `Settings`, `Admin`,
`Catalog`, `Cart`, `Checkout`, `Payments`, `Shipping`, `MugConfigurator`, `Gifts`, `Content`, `Consent` (zgody na cookies i Google Analytics),
`Monitoring` (niewysłane maile w panelu, alerty o błędach, pilnowanie kolejki i harmonogramu),
`CustomOrders` (zamówienia indywidualne: formularz ze zdjęciami, panel z wyceną, zaliczka — przed startem
z decyzji Macieja 26.10, epik MA-16),
`Customers` (ekran „Klienci”: osoba zebrana po e-mailu, kopia danych i usunięcie na żądanie RODO — MA-241;
każdy moduł usuwa dane ze swoich tabel własną akcją `AnonymizeCustomer`, opłacone zamówienia zostają do księgowości).
Później: `Workshops`, `Firing`, `Journal`.

## Sesja i cache w plikach

- `SESSION_DRIVER=file` i `CACHE_STORE=file` w `.env` i w `.env.example` — Laravel 13 domyślnie ustawia `database`.
- Pliki leżą w `storage/framework/sessions` i `storage/framework/cache/data`. Tabele `sessions`, `cache`
  i `cache_locks` z domyślnych migracji usuń.
- Nie używaj `Cache::tags()` — magazyn `file` nie obsługuje tagów. `Cache::lock()` działa.
- To rozwiązanie na jeden serwer. Przy drugim serwerze albo load balancerze sesję i cache trzeba przenieść.
- Na serwerze `artisan` uruchamiaj jako użytkownik `forge`, nie root — inaczej pliki sesji i cache
  dostaną złego właściciela i strona zacznie zwracać błędy 500.

## Język kodu

- Cały kod po angielsku: klasy, metody, zmienne, tabele, kolumny, zapisane wartości (kategorie, okazje,
  statusy), klucze ustawień, nazwy tras i widoków, komentarze, testy.
- Po polsku zostaje tylko to, czego nie da się przetłumaczyć bez szkody:
  - adresy URL ze specyfikacji (`/sklep`, `/warsztaty-ceramiczne-krakow`) — to frazy wpisywane w Google;
  - teksty, które czytają klientki i Kasia w panelu (`mellowaura-teksty`);
  - nazwy własne i pojęcia bez odpowiednika: BLIK, Paczkomat, NIP.
- Trasa ma polski adres i angielską nazwę: `Route::get('/sklep', ...)->name('shop.index')`.
- Wartość po angielsku, etykieta po polsku: `crafts` → „Rękodzieło”, `in_progress` → „W realizacji”.
- Polskie nazwy z prototypu i z przykładów w skillach (`doKoszyka`, `zamowienia`, `cena`) tłumacz przy przenoszeniu.

## Dwa języki i dwie waluty

Szczegóły w `Plan wdrozenia - dwujezycznosc i sprzedaz UE.dc.html`. Tu zasady, których nie wolno obejść w kodzie.

- Polski bez prefiksu, angielski pod `/en/`. Trasę piszesz raz, po polsku, w module. Angielski adres dopisujesz
  w `config/localization.php` (`paths.en`) — moduł `Localization` robi z niego bliźniaka `en.<nazwa>` z tym samym
  kontrolerem. Strony spoza tej listy istnieją tylko po polsku.
- `route('shop.index')` na angielskiej stronie sam daje `/en/shop`. Nie pisz `route('en.…')` ani `url('/')` —
  do strony głównej prowadzi `route('home')`.
- Sprawdzając bieżącą stronę, pytaj o obie nazwy: `request()->routeIs($p, Locales::current().'.'.$p)`.
- Strona w sitemap.xml trafia przez `SitemapPages::routes()` albo `SitemapPages::versions()` — wpis dla każdego języka,
  w którym strona istnieje, z tymi samymi odnośnikami co jej `hreflang` (`Locales::versions`). Nie dodawaj `Url::create(route(...))` ręcznie.
- Teksty interfejsu w `lang/pl` i `lang/en` modułu, jako `__('modul::plik.klucz')`. Moduł wczytuje je sam.
- `APP_LOCALES` włącza języki: produkcja `pl`, lokalnie i staging `pl,en`. Testy chodzą z `pl,en`.
  Na start tylko `pl` — angielski czeka na VAT w UE, regulamin EN i wysyłkę do UE (MA-121, MA-122, MA-128,
  MA-131). Ta sama strona na Forge zostaje produkcją, więc przy przełączeniu domeny zmień `APP_LOCALES` na `pl`;
  `php artisan seo:launch-check` sprawdza, że `/en` daje 404 (MA-186).
- Waluta wynika z języka: PL to PLN, EN to EUR. Nie ma osobnego przełącznika waluty i nie ma koszyka
  z mieszanymi walutami.
- Cenę w euro produkt ma na jeden z dwóch sposobów. Domyślnie wpisuje ją Kasia w panelu. Z zaznaczonym
  „Cena w euro z kursu NBP” (`products.euro_from_rate`) liczy ją `Catalog\Actions\ConvertEuroPrices` z ceny w złotych
  po średnim kursie NBP (tabela A, `exchange_rates`), plus narzut z panelu (`euro_markup_percent`, Produkty → „Ceny w euro”,
  decyzja Kasi: 15%), zaokrągloną w górę do końcówki ,90. Kurs pobiera co godzinę
  `catalog:euro-rate`. Przeliczona cena zapisuje się w `prices` jak każda inna — nigdy nie liczymy jej w locie przy wyświetlaniu,
  bo koszyk, zamówienie i Omnibus muszą widzieć tę samą kwotę.
- Cena w złotych zostaje w wariancie (`price_gross`, `compare_at_price`), tak jak polski tekst zostaje w tabeli
  katalogu. Inne waluty mieszkają w `prices` (`product_variant_id`, `currency`, `amount_minor`, `compare_at_minor`).
  Historia w `price_history` ma kolumnę `currency` — Omnibus liczy się per waluta.
- Cenę czytasz przez `$variant->price()` i `compareAtPrice()` — w walucie strony. Kwotę pokazujesz przez
  `Money::format($kwota, $waluta)`; bez waluty to złote. `price_gross` to zawsze złote, nigdy „cena strony”.
- Koszyk liczy w walucie strony. Pozycja bez ceny w tej walucie (`CartLine::pricedIn`) wypada z koszyka na tej
  stronie i wraca na stronie w swojej walucie. Kubek z napisem ma `price_eur` przy rozmiarze w ustawieniach;
  zestawy i pakowanie mają na razie tylko złote.
- Brak tłumaczenia albo brak ceny w EUR ukrywa pozycję na `/en/`. Nigdy nie psuje wersji polskiej
  i nigdy nie podstawia polskiego tekstu pod angielski adres.
- Warsztaty, voucher, wypał, gastronomia, odcisk rośliny, apaszka, dziennik i „Szukam prezentu” nie istnieją
  na `/en/`. Menu budujemy z konfiguracji per język, nie ukrywamy pozycji CSS-em.
- Przełącznik języka na stronie bez odpowiednika prowadzi do najbliższej sensownej strony, nigdy na stronę główną.
- Język podpowiadamy z nagłówka `Accept-Language`, nigdy z adresu IP, i nigdy nie przekierowujemy automatycznie.
- BLIK istnieje tylko w PLN. Lista metod płatności filtruje się walutą koszyka (`PaymentMethod::for`): PLN to BLIK na telefon
  i przelew tradycyjny; w EUR bez operatora nie ma żadnej, więc angielska kasa mówi, że zamówienia w euro ruszą później (MA-124).
- Zamówienie zapisuje `currency` i `locale`. Każdą kwotę zamówienia pokazujesz przez `$order->money($kwota)`,
  nigdy przez gołe `Money::format` — w mailach i w panelu też.
- Mail do klientki idzie w języku zamówienia (`Checkout\Mail\Concerns\InOrderLanguage`): list ma szablon
  na język (`mail/en/…`), wspólne kawałki biorą teksty z `checkout::mail`. Mail do Kasi zawsze po polsku —
  `QueuedMail` ma domyślnie `pl`. Certyfikat renderuje się w języku zamówienia.
- Dostawa w euro to `price_eur` przy metodzie w ustawieniach i angielska nazwa w `checkout::shipping`. Bez jednego
  z nich metody nie ma w angielskiej kasie. Darmowa wysyłka działa tylko w złotych.
- Każde zamówienie zapisuje kraj dostawy i stawkę VAT na pozycji — także wtedy, gdy stawka wynosi zero.
  Bez tego nie da się odtworzyć obrotu WSTO, a próg 10 000 EUR rocznie przekracza się niezauważenie.
  Zapisuje to `Checkout\Actions\PlaceOrder` przez `Checkout\Support\OrderTax`: `orders.delivery_country` (na razie zawsze `PL`,
  kraj w kasie dojdzie z MA-128), `orders.eur_rate` i `eur_rate_on` (kurs NBP z chwili zamówienia), `order_items.vat_rate`
  i `vat_exemption` z ustawień `vat_rate` i `vat_exemption`. Licznik WSTO i kafelek w panelu czekają na MA-121.

## Kategorie (MA-351)

- Drzewo do trzech poziomów: na górze Glina i Szycie, pod nimi półki, pod półkami podpółki (Glina › Biżuteria › Kolczyki).
  Grupa (`ceramics`, `crafts`) i z nią zasada pielęgnacji idzie z góry gałęzi. Vouchery stoją na górze poza drzewem.
- Kasia dodaje, przeciąga, przenosi i usuwa puste półki w panelu (Kategorie). Nowej kategorii głównej z panelu nie ma.
- Adres płaski `/sklep/{slug}`, ustawiany raz przy zakładaniu — zmiana nazwy ani przeniesienie go nie ruszają.
  Stary adres (po MA-351 np. `/sklep/kubki-i-filizanki`) prowadzi 301 przez `category_redirects`.
- Produkt ma jedną kategorię główną (`category_id`: adres, okruszki, feed Google) i „Pokaż też w” (`category_product`).
  Kategoria pokazuje produkty swoje i wszystkich podkategorii, każdy raz.
- Drzewo czytasz przez `Catalog\Support\CategoryTree` (jedno zapytanie), nie przez relacje `parent` w pętli.
- Pusta kategoria nie ma pigułki w sklepie, dostaje `noindex` i nie trafia do sitemap.xml. Wyjątek: „Kubki z własnym napisem”
  z kartą konfiguratora (`Category::PERSONALISED_MUGS`).

## Treści i dane

- Zdjęcia tylko Kasi — żadnych stockowych, także jako zaślepki. Brak zdjęcia to pusty stan, nie cudze zdjęcie.
- Adres pracowni nigdy na stronie ani w danych strukturalnych. Na stronie opis lokalizacji z ustawień
  („okolice Błoń Krakowskich”), dokładny adres tylko w mailu po zapisie na warsztat.
- Każdy fakt i każda liczba — materiał, zmywarka, mikrofalówka, próg darmowej dostawy, e-mail — pochodzi z panelu,
  nie jest wpisana na stałe w kodzie. Puste pole nie wyświetla się na stronie.
- Żadnych wymyślonych opinii ani liczb opinii. Opinie dopiero z wizytówki Google.
- Ceny z prototypu. Prywatnych danych kontaktowych nie wpisujemy do repozytorium — e-mail uzupełnia się w panelu.

## Zasady, których nie łamiemy

- Stan magazynu zdejmuj dopiero po potwierdzeniu płatności (Kasia w panelu albo webhook operatora), w transakcji z `lockForUpdate`.
- Webhook płatności: weryfikuj podpis i loguj każde wywołanie.
- Kwoty jako grosze w liczbach całkowitych albo `decimal(10,2)` — nigdy float.
- Pozycja zamówienia kopiuje cenę, napis i kolor z konfiguratora, a nie tylko klucze obce.
- `custom_text` (napis na kubku): limit długości po stronie serwera i escapowanie przy każdym wyświetleniu.
- Przy cenie przekreślonej pokazuj najniższą cenę z 30 dni przed obniżką, liczoną z `price_history`.
- Staging za hasłem i z `X-Robots-Tag: noindex`. Tytuł do 60 znaków, opis do 155, ucinany na granicy słowa.
  Przejścia między stronami to linki `<a href>`, nie `onClick`.
- Bez `AggregateRating` dla samej MellowAury — Google nie pokazuje gwiazdek za opinie o własnej firmie.

## Kopie zapasowe

- Co noc `backup:run` (spatie/laravel-backup): zrzut bazy i `storage/app/{public,private}` w archiwum z hasłem
  `BACKUP_ARCHIVE_PASSWORD`, na dysk `backups` (S3 eu-central-1, bucket i klucz z `infra/backups`, Terraform).
- W poniedziałek `monitoring:verify-backup` odtwarza najnowszą kopię w osobnej bazie `DB_RESTORE_DATABASE` i sprawdza
  tabele i zdjęcia. Ta baza nigdy nie może być bazą sklepu — komenda usuwa w niej wszystkie tabele.
- Problemy z kopią idą przez `Monitoring\Support\Alerts`, nie przez maile paczki. Wdrożenie i odtwarzanie: `infra/backups/README.md`.

## Praca w kilku sesjach naraz

Kilka sesji Claude pracuje na tym repozytorium równolegle. 25.10 dwie sesje zrobiły to samo zadanie (MA-81, MA-133),
a jedna wypychała na gałąź cudzego PR-a. Zasady, żeby praca się nie dublowała:

- Zadania rozdziela jedna sesja-koordynator (25.10: „Dalej do kodowania”). Nowe sesje do zadań MA zakłada ona
  albo Maciej mówi jej o każdej sesji, którą otworzył sam.
- Przed startem pracy zadanie dostaje w Jirze status „W toku” i komentarz „Robi: sesja <link do sesji>”.
  Zadanie „W toku” z linkiem do innej sesji nie jest zaczynane drugi raz — najpierw pytanie do Macieja.
- Przed zaproponowaniem zadania sprawdź też działające sesje (`list_sessions`, tytuły z numerem MA), nie tylko kod
  na `main` i PR-y.
- Sesja wypycha tylko na swoją gałąź. Cudzego PR-a nie zmienia — opisuje problem w komentarzu do PR-a albo
  mówi koordynatorowi.

## Repozytorium
- GitLab, prywatne: `sambor88-group/mellow-aura`, gałąź `main`, wypychanie przez SSH — szczegóły w „Gałęzie i środowiska”.
  PR z GitHuba to na GitLabie MR (merge request); „PR” w tym pliku znaczy MR. Numery `(#214)` w starych commitach
  prowadzą do PR-ów w dawnym repozytorium `sambor88-glitch/mellow-aura` na GitHubie.
- CI: `.gitlab-ci.yml` (`tests`, `e2e`, `lighthouse` na każdym MR i na `main`, `panel-audit` ręcznie z pipeline'u).
  Limit minut, własny runner i przebieg przenosin: `docs/migracja-gitlab.md`.
- Sesje Claude w chmurze (claude.ai/code) nie wypchną zmian na GitLaba. Praca nad kodem idzie w sesjach na Macu.
- Nigdy nie commituj `uploads/` (surowe zrzuty mogą zawierać dane klientek), `.env` ani kluczy — są w `.gitignore`.
- Projekt w Claude Design czyta z tego repozytorium (`github.md`). Zmianę w `.dc.html` wypchnij, a przed pracą
  w Claude Design pobierz aktualną wersję z repo, żeby się nie rozjechały.

## Jira i czas pracy

- Zadania są w Jirze, projekt MA. Każde nowe zadanie i podzadanie dostaje estymatę (`Original Estimate`)
  od razu przy zakładaniu. Bez estymaty zadanie nie istnieje.
- Każda praca nad zadaniem ma worklog z prawdziwym czasem i datą. Zadanie nie przechodzi na „Gotowe”
  bez worklogu.
- Czas mierzymy od 24.10.2026. Worklogi sprzed tej daty nie są prawdziwym pomiarem — nie licz z nich godzin.
- Raport godzin jest co poniedziałek: zalogowany czas a estymata, zadania bez estymaty, zamknięte bez worklogu.
- Worklogi loguje Claude sam, bez pytania Macieja. Pod koniec pracy w sesji: dla każdego zadania, nad którym
  była praca, osobny worklog. Czas i godzina startu z godzin wiadomości w sesji (`list_events`), nie z szacunku.
  Przerwy dłuższe niż 15 minut bez wiadomości nie wchodzą do czasu. Praca bez zadania w Jirze — najpierw
  zadanie z estymatą, potem worklog.
- Zanim zaproponujesz zadanie MA, sprawdź, czy już nie weszło. Status w Jirze nie wystarcza, bo bywa
  w tyle za kodem. Sprawdź trzy miejsca:
  - gałąź `main`: `git log origin/main --grep MA-<n>` i szukanie po kodzie;
  - otwarte i zmergowane PR z numerem zadania;
  - opis zadania w Jirze, czyli definicję ukończenia.
- Zadanie, którego kod już jest, a w Jirze jest otwarte, porządkujesz zamiast je proponować:
  - całość zrobiona i jest worklog → „Gotowe”;
  - kod jest, a zostały kroki poza kodem → „W toku” i komentarz, co jest, a co zostaje.
- Każdy mail do Kasi z pytaniem albo prośbą (wysłany przez Macieja) dostaje zadanie w Jirze: tytuł `[KASIA] …`,
  etykieta `prosba-do-kasi`, przypisane do Macieja, w opisie data wysłania, adresaci i temat maila, termin (Due date)
  = kiedy przypomnieć, zwykle 3 dni robocze. Odpowiedź Kasi → komentarz i „Gotowe”. Po terminie bez odpowiedzi
  proponujesz Maciejowi przypomnienie. Lista otwartych próśb: JQL `labels = prosba-do-kasi AND statusCategory != Done`.
  Adresy Kasi są w opisach tych zadań w Jirze, nie w repozytorium.

## Komendy

Lokalnie wszystko działa w Dockerze (Laravel Sail), bo PHP na Macu to nie 8.4. Strona: http://localhost:8000,
poczta z aplikacji: http://localhost:8025 (Mailpit).

```bash
# pierwsze uruchomienie: vendor/ instaluje kontener z PHP 8.4
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  -e COMPOSER_HOME=/tmp/composer laravelsail/php84-composer:latest composer install
cp .env.example .env              # potem wartości dla Sail z komentarza na końcu pliku
./vendor/bin/sail up -d           # PHP 8.4, MySQL 8.4 na porcie 3307, Mailpit
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
npm install && npm run dev        # Vite na Macu, nie w kontenerze
./vendor/bin/sail artisan queue:listen  # bez tego maile czekają w kolejce i nie docierają do Mailpit
./vendor/bin/sail test            # testy na bazie `testing` w kontenerze MySQL
./vendor/bin/sail down            # zatrzymanie kontenerów
```

- `compose.yaml` buduje `runtimes/8.4`, tak jak na Forge. Sail przy instalacji wybiera najnowsze PHP — nie zmieniaj na 8.5.
- `npm` uruchamiaj tylko na Macu: `node_modules` z macOS nie działa w kontenerze z Linuksem.
- Composer i Artisan tylko przez `./vendor/bin/sail`, żeby zależności liczyły się dla PHP 8.4.
- Testy potrzebują Vite: działającego `npm run dev` albo zbudowanego `npm run build`. Bez żadnego z nich część testów
  stron pada z `ViteManifestNotFoundException`. CI przed testami robi `npm ci && npm run build`.
- Test zakupu w przeglądarce (MA-198, `tests/e2e`, Playwright): sklep → koszyk → kasa z BLIK → potwierdzenie →
  panel „Opłacone” → „Wysłane” → trzy maile w logu, na 1280 px i jako iPhone 13. Pada przy błędzie JS, `console.error`,
  odpowiedzi 5xx i przewijaniu w bok. W CI to job `e2e` obok `tests`; przy błędzie zrzuty i log są w artefakcie `e2e-results`.
  Lokalnie (na Macu, potrzebuje PHP 8.4 i zbudowanego `npm run build`):
  `npx playwright install chromium`, potem `E2E_ADMIN_PASSWORD=<min. 12 znaków> npx playwright test`.
  `tests/e2e/serve.sh` stawia osobną bazę SQLite w `storage/e2e` i `artisan serve` na porcie 8123 — Twojego `.env`
  i bazy nie rusza, ale czyści `storage/logs/laravel.log`.

## Gałęzie i środowiska

- Jedna gałąź `main`, bez `dev` (decyzja Macieja 26.10). Każda sesja pracuje na swojej gałęzi, a do `main`
  wchodzi przez PR, gdy przejdą testy w CI.
- `main` → jedyna strona na Forge (`mellowaura-dev.on-forge.com`), auto-deploy po każdym pushu, `APP_ENV=staging`,
  `APP_NOINDEX=true`, `APP_LOCALES=pl,en`, dostęp za hasłem. To jeszcze nie produkcja.
- Przy starcie Maciej przenosi tę stronę na `mellow-aura.com` (`APP_ENV=production`, `APP_NOINDEX=false`, `APP_LOCALES=pl`).
  Do startu `mellow-aura.com` przekierowuje do starego sklepu na SumUp. Drugiej strony (stagingu) nie zakładamy
  przed startem — po starcie wracamy do tematu.

## Staging na Forge — stan na 25.10.2026

- Na Forge jest jedna strona: `mellowaura-dev.on-forge.com`. Drugą (`mellow-aura-staging.on-forge.com`) Maciej usunął 25.10.
  Nie zakładaj drugiej strony stagingu.
- Hasło: `Shared\Http\Middleware\ProtectStaging` (MA-168), zmienne `STAGING_USER` (domyślnie `mellowaura`) i `STAGING_PASSWORD`.
  Bez hasła przechodzą tylko `/up` i powiadomienie Przelewy24 `/przelewy24/powiadomienie` (`ProtectStaging::OPEN`).
- Domyślnie kasa przyjmuje BLIK na telefon i przelew, a wpłatę potwierdza się w panelu. Reszta tego punktu dotyczy tylko
  `PRZELEWY24_ENABLED=true`: bez kluczy bramki kasa płaci sama (zamówienie od razu „Zapłacone”, pieniądze nie są pobierane). Z kluczami `PRZELEWY24_*` (sandbox: `PRZELEWY24_SANDBOX=true`) płaci `Payments\Gateways\Przelewy24Gateway`.
  Kody BLIK na próbę (`Checkout\Actions\SimulatePayment`): `000000` — bank odrzuca, `111111` — nikt nie potwierdza
  w aplikacji, więc widać ekran `/zamowienie/blik` z licznikiem 2 minut i polem na nowy kod (MA-101).
  `PRZELEWY24_BLIK_ON_SITE=false` — BLIK na stronie P24 zamiast kodu w kasie, dopóki P24 nie włączy BLIK Level 0.
  `PRZELEWY24_WALLETS=true` — kasa pokazuje Apple Pay i Google Pay; ustaw dopiero, gdy P24 włączy portfele na koncie (MA-98).
- Maile: Postmark (`MAIL_MAILER=postmark`, `POSTMARK_API_KEY`), konto na kasia@mellow-aura.com, serwer „My First Server”.
  `MAIL_REDIRECT_TO=kasia@mellow-aura.com` — każdy mail ze stagingu trafia do Kasi z adresatem w temacie `[do: …]`.
  Konto zatwierdzone 1.11 (MA-28) — maile dochodzą na każdy adres. Plan darmowy: 100 maili miesięcznie, wspólne dla stagingu
  i produkcji, odnowienie 17. dnia miesiąca. Około 5 maili na zamówienie, więc próby na stagingu oszczędnie; przy liczniku
  około 80 (Postmark → Account → Plans) przejść na Basic (15 $ miesięcznie, 10 000 maili) — decyzja Macieja 1.11.
- Worker kolejki: Forge → strona → Processes (`queue:work database`). Deploy wysyła `queue:restart`, ale 25.10 worker
  i tak został na starym wdrożeniu bez tokenu Postmarka (w logu `User is not set`, maile zamówień nie wychodziły).
  Po każdej zmianie w Environment: Deploy, potem **Restart workera w Processes**, potem próbne zamówienie
  i sprawdzenie Postmark → Activity.
- Log aplikacji: Forge → strona → Observe → Logs → Site Log. Wpisy z alertów zaczynają się od `Błąd:` i `Komunikat:`.
- Zakup mierzony z serwera (MA-264, `Checkout\Listeners\SendServerPurchase`): po opłaceniu zamówienia kolejka wysyła `purchase`
  do GA4 przez Measurement Protocol, z numerem zamówienia jako `transaction_id` (ten sam co w przeglądarce, GA4 liczy raz).
  ID pomiaru z panelu, sekret w `GA4_API_SECRET` (GA4 → Administracja → Strumienie danych → Measurement Protocol API secrets).
  Bez sekretu albo bez zgody na statystyki przy zamówieniu nic nie idzie. Poza produkcją zdarzenie ma `debug_mode` (DebugView).
- Mapa paczkomatów w kasie (MA-72): `INPOST_GEOWIDGET_TOKEN` z InPost Managera. Pusty token = samo pole na kod paczkomatu.
- Nadawanie paczek z panelu (MA-132, moduł `Shipping`): `INPOST_SHIPX_TOKEN` i `INPOST_SHIPX_ORGANIZATION_ID`
  z InPost Managera (Moje konto → API), `INPOST_SHIPX_SANDBOX=true` dla konta testowego. Bez nich panel mówi,
  żeby nadać paczkę w InPost Managerze. Paczki Kasia nadaje w paczkomacie z ustawień (`parcel_locker_code`).
  Nie było jeszcze uruchomione na prawdziwym ShipX — konto InPost czeka na MA-27.
- Statusy ShipX (MA-133): `shipping:sync` co 15 minut pyta ShipX o przesyłki w drodze (bez statusu końcowego,
  nie starsze niż 21 dni, zamówienie niezakończone) przez `Shipping\Actions\RefreshShipment`. Mapa statusów
  i polskie nazwy na karcie „InPost”: `Shipping\Support\ShipXStatus`. Paczka nadana lub w drodze → „Wysłane”
  z numerem i mailem do klientki (raz — tylko gdy zamówienie nie ma jeszcze `shipped_at`), `delivered` → „Zakończone”,
  zwrot, odmowa, niedoręczenie, anulowana etykieta → „Problem” z notatką. Zamówienie zmienia się tylko przy nowym
  statusie ShipX i tylko przez `Checkout\Actions\ChangeOrderStatus`; zakończonego nic nie rusza. Brak odpowiedzi
  nic nie zmienia; trzy przebiegi z rzędu bez żadnej odpowiedzi → alert z `Monitoring\Support\Alerts`.
  Bez webhooka ShipX — jego wywołania nie mają podpisu, a odpytywanie wystarcza.
  Wymaga harmonogramu na Forge: serwer → Scheduler, `php artisan schedule:run` co minutę jako `forge`
  (alert „Harmonogram nie działa” mówi, gdy go brakuje). Bez kluczy ShipX komenda nic nie robi.
- Powiadomienia push w aplikacji panelu (MA-345, moduł `Admin`): klucze VAPID w `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`
  i `VAPID_SUBJECT`. Parę robi raz `php artisan admin:vapid-keys` (jako `forge`) i wypisuje ją tylko w terminalu —
  wpisz ją w Forge → Environment, potem Deploy i **restart workera w Processes**. Nowa para wyłącza powiadomienia
  na wszystkich telefonach. Bez kluczy nic nie idzie, a ekran „Powiadomienia” mówi, że czekają na serwer.
  Każde konto włącza je na swoim telefonie (Ustawienia → Powiadomienia); pomoc dostaje tylko zamówienia
  (`PanelAccess`). Moduł wysyła przez `Admin\Support\Push\PanelPush::notify(new PanelNotice(...))` — job z kolejki,
  urządzenie z odpowiedzią 404/410 znika, inne błędy mają dwie powtórki. Treść widać na zablokowanym ekranie,
  więc bez imienia, maila i adresu: numer, kwota, dzień warsztatu, rodzaj pomysłu. Dziś dzwonią: opłacone zamówienie
  (`Checkout`), zapis na warsztat (`Workshops`, zamiast „Nowe zamówienie”) i nowy pomysł (`CustomOrders\Actions\SendBrief`).
  Na iPhonie tylko z panelu dodanego do ekranu początkowego (iOS 16.4+). Worker (`admin::app.worker`) pokazuje
  powiadomienie i otwiera tylko adresy `/panel` — nadal niczego z panelu nie trzyma w pamięci.
- Tokenów, haseł i kluczy nie wklejamy do czatu, Jiry ani repozytorium. Na zrzutach ekranu zamazujemy.
