# SkyTrack Shop – spletna trgovina (PHP + MySQL)

Spletna trgovina z opremo za letalske navdušence, ki dopolnjuje aplikacijo SkyTrack. Izdelana s HTML, CSS, JavaScriptom in PHP, podatki so v podatkovni bazi MySQL (MariaDB) v okolju XAMPP.

Vaja: *Spletna trgovina s PHP in MySQL*. Angular čelni del SkyTrack je v korenu repozitorija; trgovina je samostojna aplikacija v tej mapi (`trgovina/`) in z Angularjem nima skupne kode, prevzame pa njen videz.

## Hiter začetek (XAMPP)

1. **Zaženi XAMPP Control Panel** in klikni *Start* pri **Apache** in **MySQL**.
2. **Uvozi bazo:** odpri <http://localhost/phpmyadmin> → zavihek *Uvozi* (Import) → izberi datoteko [`database/skytrack_shop.sql`](database/skytrack_shop.sql) → *Izvedi*. Skripta sama ustvari bazo `skytrack_shop` s tabelami in začetnimi podatki.
3. **Poveži mapo z Apachejem.** Apache streže datoteke iz `C:\xampp\htdocs`. Trgovina je dosegljiva prek povezave (junction) `C:\xampp\htdocs\skytrack` → ta mapa. Če povezave še ni, jo ustvari v PowerShellu:

   ```powershell
   New-Item -ItemType Junction -Path "C:\xampp\htdocs\skytrack" -Target "$HOME\Documents\skytrack\trgovina"
   ```

   Namesto povezave lahko mapo `trgovina` tudi prekopiraš v `htdocs` in jo preimenuješ v `skytrack`.
4. Odpri <http://localhost/skytrack/>.
5. **Fotografije letal.** Ob prvem obisku trgovine z internetno povezavo se fotografije pravih letal prenesejo same: `assets/js/main.js` v ozadju kliče `api/slike.php`, ki za vsak model poišče glavno prosto fotografijo članka na angleški Wikipediji (stolpec `wiki_title`), jo shrani v `uploads/wiki_<id>.jpg` in avtorja ter licenco (CC BY, CC BY-SA ali javna last) v `uploads/wiki_<id>.json`. Avtor se izpiše pod fotografijo na strani izdelka. Ročno: gumb *Prenesi fotografije* v *Administracija → Izdelki* ali `C:\xampp\php\php.exe tools\prenesi-slike.php`.

   **Za zagovor brez interneta:** ko so slike prenesene, datoteke `uploads/wiki_*` dodaj v Git (`git add trgovina/uploads && git commit`). Trgovina jih najde po ID-ju izdelka tudi po ponovnem uvozu baze, zato potem internet ni več potreben.

**Radar** (`letala.php`) prikazuje letala v okolici iz javnih virov ADS-B [adsb.lol](https://adsb.lol) in [airplanes.live](https://airplanes.live) prek posrednika `api/letala.php`, na satelitskih posnetkih Esri. Brskalnik vpraša za lokacijo; če je ne dovoliš, se prikaže okolica Ljubljane.

**Domača stran** riše 3D lovca s knjižnico [Three.js](https://threejs.org) in zgodbo ob drsenju z [GSAP ScrollTrigger](https://gsap.com). Obe knjižnici in [Leaflet](https://leafletjs.com) sta v `assets/vendor/`, zato za delovanje ni potreben noben CDN ali `npm install`.

**Testna računa** (gesli sta v bazi samo kot zgoščeni vrednosti):

| Vloga | E-pošta | Uporabniško ime | Geslo |
|---|---|---|---|
| administrator | `admin@skytrack.si` | `admin` | `Admin123!` |
| uporabnik | `uporabnik@skytrack.si` | `uporabnik` | `Uporabnik123!` |

Nastavitve povezave z bazo so v [`config.php`](config.php) (privzeto: `root` brez gesla, kot v novem XAMPP).

---

## Naloga 1: Načrt trgovine

| | |
|---|---|
| **Ime** | SkyTrack Shop |
| **Tematika** | Kovinski modeli letal za zbiratelje (dopolnitev aplikacije SkyTrack za sledenje letalom) |
| **Izdelki** | Airbus A320neo, A350, A380, Boeing 737 MAX, 747-8, 787-9, F-16, F-35, F-22, Super Hornet, Typhoon, Gripen, Gulfstream G650, Falcon 8X, Pilatus PC-24 |
| **Kategorije** | Potniška letala, Vojaška letala, Poslovna letala |

### Struktura strani in navigacija

| Stran | Datoteka | Kdo |
|---|---|---|
| Domov (iskalnik, kategorije, novi izdelki) | `index.php` | vsi |
| Izdelki (iskanje, filtri, razvrščanje) | `izdelki.php` | vsi |
| Radar: letala v bližini nad satelitsko sliko | `letala.php` (podatki: `api/letala.php`) | vsi |
| Podrobnosti izdelka | `izdelek.php?id=…` | vsi |
| Košarica | `kosarica.php` | vsi |
| O trgovini | `o-nas.php` | vsi |
| Registracija, prijava | `registracija.php`, `prijava.php` | gost |
| Blagajna (oddaja naročila) | `blagajna.php` | prijavljen |
| Moja naročila | `narocila.php` | prijavljen |
| Odjava | `odjava.php` (samo POST) | prijavljen |
| Administracija: pregled | `admin/index.php` | administrator |
| Administracija: izdelki (CRUD) | `admin/izdelki.php`, `admin/izdelek.php` | administrator |
| Administracija: naročila | `admin/narocila.php` | administrator |
| Administracija: uporabniki | `admin/uporabniki.php` | administrator |

Navigacija se spreminja glede na prijavo:

- **gost:** Domov · Izdelki · O trgovini · Košarica · *Prijava* · *Registracija*
- **uporabnik:** + Moja naročila · ime uporabnika · *Odjava*
- **administrator:** + Administracija

### Uporabniški vmesnik

Enak slog kot Angular aplikacija SkyTrack: temna nadzorna plošča, oglje-sive kartice z velikim polmerom in tanko obrobo, en limetin poudarek (`#d4f36a`) za glavna dejanja, pisava Inter, gumbi v obliki tabletke. Barve so na enem mestu (spremenljivke CSS na vrhu [`assets/css/style.css`](assets/css/style.css)). Barvne oznake stanja: zelena (na zalogi, poslano), oranžna (malo zaloge, v obdelavi), rdeča (ni na zalogi, preklicano), modra (novo).

Odzivnost:

- do 640 px: en stolpec, tabele se prikažejo kot kartice (vsaka vrstica z oznakami);
- do 900 px: filtri in povzetek košarice nad vsebino namesto ob strani;
- do 1080 px: navigacija v meniju (gumb s tremi črtami).

### ER-model

```mermaid
erDiagram
    USERS ||--o{ ORDERS : "odda"
    ORDERS ||--|{ ORDER_ITEMS : "vsebuje"
    PRODUCTS |o--o{ ORDER_ITEMS : "je v"
    CATEGORIES |o--o{ PRODUCTS : "razvršča"

    USERS {
        int id PK
        varchar username UK
        varchar email UK
        varchar password_hash
        enum role "user | admin"
        datetime created_at
    }
    CATEGORIES {
        int id PK
        varchar name UK
    }
    PRODUCTS {
        int id PK
        int category_id FK
        varchar name
        varchar brand
        text description
        decimal price
        int stock
        varchar image
        datetime created_at
        datetime updated_at
    }
    ORDERS {
        int id PK
        int user_id FK
        varchar full_name
        varchar address
        decimal total
        enum status "novo | v obdelavi | poslano | preklicano"
        datetime created_at
    }
    ORDER_ITEMS {
        int id PK
        int order_id FK
        int product_id FK
        varchar product_name
        decimal unit_price
        int quantity
    }
```

(GitHub diagram izriše samodejno. Drugje ga lahko prilepiš v <https://mermaid.live>.)

| Povezava | Vrsta | Ob brisanju |
|---|---|---|
| `users` → `orders` | 1 : N | izbris uporabnika izbriše njegova naročila (`CASCADE`) |
| `orders` → `order_items` | 1 : N | izbris naročila izbriše postavke (`CASCADE`) |
| `products` → `order_items` | 1 : N | izbris izdelka postavki pusti, `product_id` postane `NULL` (`SET NULL`) |
| `categories` → `products` | 1 : N | izbris kategorije pusti izdelke brez kategorije (`SET NULL`) |

Postavka naročila hrani kopijo imena in cene izdelka, zato staro naročilo ostane pravilno, tudi če administrator izdelek pozneje podraži ali izbriše.

---

## Kako so izpolnjene zahteve

| Naloga | Kje v kodi | Kako |
|---|---|---|
| **2 – XAMPP in baza** | `database/skytrack_shop.sql`, `includes/db.php`, `config.php` | 5 tabel (`users`, `products`, `categories`, `orders`, `order_items`) s primarnimi in tujimi ključi. PHP se poveže prek **PDO**; vse poizvedbe s spremenljivimi podatki so **pripravljeni stavki**. |
| **3 – Registracija** | `registracija.php` | Strežniška validacija (ime 3–30 znakov, veljavna e-pošta, geslo ≥ 8 znakov s črko in številko, ujemanje gesel, pogoji). Preverjanje obstoječega imena/e-pošte s poizvedbo + `UNIQUE` ključa v bazi kot zadnja varovalka. Geslo zgoščeno s `password_hash()` (bcrypt). Nov uporabnik ima vedno vlogo `user`. |
| **4 – Prijava in odjava** | `prijava.php`, `odjava.php`, `includes/auth.php` | `password_verify()`; ob prijavi `session_regenerate_id()` in v sejo `$_SESSION['user']` (id, ime, e-pošta, vloga). Odjava: izprazni `$_SESSION`, izbriše piškotek, `session_destroy()`. Navigacija v `includes/header.php` se spreminja glede na `current_user()` in `is_admin()`. |
| **5 – Avtentikacija in avtorizacija** | `includes/auth.php` | Vlogi `user` in `admin`. `require_login()` na blagajni in naročilih (gosta preusmeri na prijavo in ga po prijavi vrne nazaj). `require_admin()` na vrhu **vsake** datoteke v `admin/`: navaden uporabnik dobi **403**, tudi če URL vpiše ročno. Vloga se ob vsaki zahtevi osveži iz baze, zato odvzem pravic velja takoj. |
| **6 – CRUD izdelkov** | `admin/izdelki.php` (Read, Delete), `admin/izdelek.php` (Create, Update) | Izdelek: ime, znamka, opis, cena, zaloga, kategorija, slika. Nalaganje slike: vrsta preverjena po vsebini (`finfo`, `getimagesize`), največ 2 MB, naključno ime datoteke. Brisanje z obrazcem POST in potrditvijo v JavaScriptu. |
| **7 – Funkcionalnosti trgovine** | `izdelki.php`, `izdelek.php`, `kosarica.php`, `blagajna.php`, `narocila.php` | Pregled, podrobnosti, **iskanje** (ime, znamka, opis), **filtri** (kategorija, cenovni razpon, samo na zalogi), **razvrščanje**. Košarica v seji: dodajanje, sprememba količine, odstranitev, praznjenje, **skupna cena** iz baze. Dodatno: oddaja naročila v **transakciji** (zmanjša zalogo, `SELECT … FOR UPDATE`), pregled naročil, administrator spreminja stanje naročila in vloge uporabnikov. |
| **8 – JavaScript in validacija** | `assets/js/main.js` | Validacija obrazcev med tipkanjem in ob oddaji, merilnik moči gesla, prikaz gesla, potrditev brisanja (`confirm`), samodejna oddaja filtrov in količin, gumba + in −, predogled slike pred nalaganjem, števec znakov, mobilni meni. **Vsa** pravila so ponovljena v PHP. |

### Varnost (dobro je znati pojasniti na zagovoru)

| Napad | Zaščita | Kje |
|---|---|---|
| SQL injection | pripravljeni stavki PDO, `ORDER BY` samo z bele liste | povsod, `izdelki.php` |
| XSS | ves izpis skozi `e()` = `htmlspecialchars()` | `includes/helpers.php` |
| CSRF (ponarejena zahteva) | skrit žeton v vsakem obrazcu POST, preverjen z `hash_equals()` | `csrf_field()`, `verify_csrf()` |
| Kraja / prevzem seje | `session_regenerate_id()` ob prijavi, piškotek `HttpOnly` in `SameSite=Lax` | `includes/auth.php`, `includes/bootstrap.php` |
| Ugibanje računov | enako sporočilo za napačno ime in napačno geslo | `prijava.php` |
| Nalaganje skripte namesto slike | preverjanje vsebine, naključno ime, v `uploads/` se PHP ne izvaja | `admin/izdelek.php`, `uploads/.htaccess` |
| Neposreden dostop do notranjih datotek | `.htaccess` zavrne `config.php`, `includes/`, `database/` | `.htaccess` |
| Ponarejena cena v košarici | v seji je samo ID in količina, cena se vedno prebere iz baze | `includes/cart.php` |

---

## Struktura map

```
trgovina/
├─ index.php, izdelki.php, izdelek.php     javne strani trgovine
├─ kosarica.php, blagajna.php, narocila.php košarica, naročanje
├─ registracija.php, prijava.php, odjava.php
├─ o-nas.php
├─ config.php                              nastavitve baze
├─ admin/                                  administracija (samo vloga admin)
│   ├─ index.php        pregled (statistika, nizka zaloga, zadnja naročila)
│   ├─ izdelki.php      seznam izdelkov + brisanje
│   ├─ izdelek.php      dodajanje in urejanje izdelka
│   ├─ narocila.php     vsa naročila, sprememba stanja
│   └─ uporabniki.php   uporabniki, sprememba vloge
├─ includes/
│   ├─ bootstrap.php    začetek vsake strani (seja, baza, funkcije)
│   ├─ db.php           povezava PDO
│   ├─ auth.php         prijava, odjava, require_login, require_admin
│   ├─ cart.php         košarica v seji
│   ├─ helpers.php      e(), url(), flash, CSRF, price(), ikone
│   ├─ header.php, footer.php, admin-nav.php
│   └─ product-card.php kartica izdelka (ponovno uporabljena)
├─ assets/css/style.css, assets/js/main.js, assets/img/
├─ uploads/            slike izdelkov
└─ database/skytrack_shop.sql
```

## Potek ene zahteve (za zagovor)

Primer: uporabnik klikne *V košarico*.

1. Brskalnik pošlje obrazec POST na `kosarica.php` z `product_id`, `quantity` in žetonom `csrf`.
2. `includes/bootstrap.php` zažene sejo, poveže bazo in osveži prijavljenega uporabnika.
3. `verify_csrf()` preveri žeton. Brez njega se izvajanje ustavi (napaka 400).
4. Izdelek se prebere iz baze s pripravljenim stavkom; preveri se zaloga.
5. `cart_set()` zapiše količino v `$_SESSION['cart']`, `flash()` pripravi sporočilo.
6. Preusmeritev nazaj (vzorec *Post/Redirect/Get*: osvežitev strani ne doda izdelka še enkrat).
7. Glava na naslednji strani pokaže sporočilo in novo število v znački košarice.

## Pogoste težave

| Težava | Rešitev |
|---|---|
| *Povezava s podatkovno bazo ni uspela* | V XAMPP zaženi MySQL in uvozi `database/skytrack_shop.sql`. Če ima `root` geslo, ga vpiši v `config.php`. |
| MySQL se ne zažene (vrata 3306 zasedena) | Zapri drug MySQL strežnik ali v XAMPP spremeni vrata in jih vpiši v `config.php` (`DB_PORT`). |
| 404 na `localhost/skytrack` | Povezava (junction) v `htdocs` manjka; glej korak 3 zgoraj. |
| Nalaganje slike ne uspe | Preveri, da ima Apache pravico pisanja v `uploads/` in da slika ni večja od 2 MB. |
| Ponastavitev podatkov | Ponovno uvozi `database/skytrack_shop.sql` (bazo izbriše in ustvari znova). |
