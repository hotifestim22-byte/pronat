# RealEstate PHP

## Kërkesat
- Laragon/XAMPP
- PHP 8.1+
- MySQL/MariaDB

## Instalimi
1. Vendosni projektin në `C:\laragon\www\pronat`.
2. Kopjoni `.env.example` në `.env` dhe vendosni kredencialet e databazës. Në Laragon, vlerat fillestare zakonisht janë `DB_NAME=projekt2`, `DB_USERNAME=root` dhe fjalëkalim bosh.
3. Për instalim të ri, importoni `schema.sql` në MySQL.
4. Hapeni `http://localhost/pronat/`.

Për përgjigjet me email nga administratori, caktoni `MAIL_FROM` në `.env` me adresën dërguese dhe sigurohuni që hosti të ketë shërbim email të konfiguruar. Për databazat ekzistuese, ekzekutoni një herë `migrations/2026_12_28_contact_message_replies.sql`.

Fotot e pronave ruhen në databazën MySQL që të mos humbin gjatë ridislokimit. Për databazat ekzistuese, ekzekutoni `migrations/2026_12_29_persist_property_images.sql` para ngarkimit të kodit të ri. Fotot e vjetra që janë zhdukur nga serveri duhet të ngarkohen përsëri.

Për ndarjen e pronave me llogari të tjera, ekzekutoni `migrations/2026_12_29_property_shares.sql` në databazat ekzistuese para ngarkimit të kodit. Përdoruesi marrës e gjen pronën te “Të ndara me mua”; WhatsApp dhe Viber shfaqen si ikona për t’u lidhur më vonë.

Llogaria fillestare: `admin@realestate.com` / `password`.

## Testim i shpejtë
- Hyni si admin dhe krijoni agjentë.
- Krijoni kategori dhe prona.
- Administratori menaxhon llogaritë e shitësve dhe mesazhet e kontaktit; çdo shitës/agjent mund të shohë e menaxhojë vetëm pronat dhe kërkesat e veta.
- Provojeni filtrimin në portal.
- Dërgoni kërkesë si vizitor.
- Hyni si agjent dhe kontrolloni vetëm pronat dhe kërkesat e veta.
- Blerësi i kyçur dërgon ofertë për pronë në shitje; shitësi e pranon ose refuzon te “Kërkesat”.
- Blerësi mund të vendosë çmimin e ofertës dhe ta ndryshojë derisa të shqyrtohet.
- Kur shitësi pranon, prona hiqet nga ofertat aktive dhe blerësi sheh “Accepted” te “Ofertat e mia”.
- Paneli i shitësit dhe adminit paraqet shitjet e pranuara për 12 muajt e fundit, si numër dhe vlerë oferte.
- Shitësi vendos lokacionin duke klikuar hartën kur shton ose redakton pronën; prona shfaqet në hartën e portalit dhe faqen e detajeve.
- Vizitorët mund të dërgojnë pyetje përmes faqes “Kontakt”; administratori mund t’u përgjigjet me email te “Mesazhet e kontaktit”.
- Përdoruesit e kyçur mund t’i ruajnë pronat te të preferuarat; blerësit e kyçur mund t’i vlerësojnë me 1–5 yje dhe ta ndryshojnë vlerësimin më vonë.

Pranimi e shënon blerjen si të përfunduar brenda portalit; pagesat online nuk janë pjesë e projektit.

Për databazat ekzistuese, ekzekutoni një herë `migrations/2026_12_23_add_property_favorites_ratings.sql` në databazën e projektit. Instalimet e reja i krijojnë tabelat përmes `schema.sql`.

## Gjuhët
- Ndërfaqja mund të shfaqet në shqip, anglisht, gjermanisht ose italisht nga përzgjedhësi i gjuhës në menynë kryesore.
- Gjuha e zgjedhur ruhet gjatë sesionit. Titujt, përshkrimet dhe përmbajtja tjetër e shkruar nga përdoruesit nuk përkthehen automatikisht.
