# RealEstate PHP

## Kërkesat
- Laragon/XAMPP
- PHP 8.1+
- MySQL/MariaDB

## Instalimi
1. Vendosni projektin në `C:\laragon\www\projekti2`.
2. Importoni `schema.sql` përmes phpMyAdmin ose MySQL CLI.
3. Hapeni `http://localhost/projekti2/`.

`config/database.php` përdor `localhost`, bazën `projekt2`, përdoruesin `root` dhe pa fjalëkalim. Ndryshoni vlerat sipas instalimit tuaj.

Llogaria fillestare: `admin@realestate.com` / `password`.

## Testim i shpejtë
- Hyni si admin dhe krijoni agjentë.
- Krijoni kategori dhe prona.
- Provojeni filtrimin në portal.
- Dërgoni kërkesë si vizitor.
- Hyni si agjent dhe kontrolloni vetëm pronat dhe kërkesat e veta.
- Blerësi i kyçur dërgon ofertë për pronë në shitje; shitësi e pranon ose refuzon te “Kërkesat”.
- Blerësi mund të vendosë çmimin e ofertës dhe ta ndryshojë derisa të shqyrtohet.
- Kur shitësi pranon, prona hiqet nga ofertat aktive dhe blerësi sheh “Accepted” te “Ofertat e mia”.
- Paneli i shitësit dhe adminit paraqet shitjet e pranuara për 12 muajt e fundit, si numër dhe vlerë oferte.
- Shitësi vendos lokacionin duke klikuar hartën kur shton ose redakton pronën; prona shfaqet në hartën e portalit dhe faqen e detajeve.
- Vizitorët mund të dërgojnë pyetje përmes faqes “Kontakt”; administratori i lexon dhe i menaxhon mesazhet te “Mesazhet e kontaktit”.
- Përdoruesit e kyçur mund t’i ruajnë pronat te të preferuarat; blerësit e kyçur mund t’i vlerësojnë me 1–5 yje dhe ta ndryshojnë vlerësimin më vonë.

Pranimi e shënon blerjen si të përfunduar brenda portalit; pagesat online nuk janë pjesë e projektit.

Për databazat ekzistuese, ekzekutoni një herë `migrations/2026_12_23_favorites_ratings.sql` në databazën e projektit. Instalimet e reja i krijojnë tabelat përmes `schema.sql`.

## Gjuhët
- Ndërfaqja mund të shfaqet në shqip, anglisht, gjermanisht ose italisht nga përzgjedhësi i gjuhës në menynë kryesore.
- Gjuha e zgjedhur ruhet gjatë sesionit. Titujt, përshkrimet dhe përmbajtja tjetër e shkruar nga përdoruesit nuk përkthehen automatikisht.
