# Instagram sadaļa

Publisko sadaļu veido Semigallia tēma. Ierakstus piegādā bezmaksas spraudnis **Smash Balloon Social Photo Feed** (`instagram-feed`). Tā pirmkods netiek labots un netiek glabāts Git repozitorijā. Konta piekļuves dati paliek WordPress datubāzē.

## Lokālā uzstādīšana

Spraudnis jau ir uzstādīts un aktivizēts lokālajā Docker sējumā `wordpress_data`. Pēc `docker compose down` un atkārtotas palaišanas tas paliek, jo sējums netiek dzēsts. `docker compose down -v` sējumu izdzēš, un spraudni vajag uzstādīt no jauna.

WordPress attēlā nav WP-CLI. Atkārtotai uzstādīšanai:

1. Atveriet `http://localhost:8080/wp-admin/plugin-install.php`.
2. Meklējiet **Smash Balloon Social Photo Feed**.
3. Uzstādiet un aktivizējiet spraudni no WordPress.org. Identifikators ir `instagram-feed`.
4. Pārbaudiet, ka WordPress ir vismaz 6.7 un PHP vismaz 8.3. Lokālais attēls ir `wordpress:7.1.5-php8.3-apache`. Pārbaudītā spraudņa versija ir 6.17.2.

## Konta pieslēgšana

Šo dara Instagram konta administrators. Semigallia lapa kontu nepieslēdz un piekļuves datus neprasa.

1. WordPress administrācijā atveriet **Instagram Feed**.
2. Pieslēdziet kontu `rk_semigallia` ar Smash Balloon vedni. Autorizācija notiek Instagram lapā.
3. Izveidojiet plūsmu. Ierakstu skaitu iestatiet uz **6**. Galveni, Follow un Load More pogas var izslēgt arī spraudnī; Semigallia stili tās sadaļas iekšienē paslēpj arī tad, ja tās paliek ieslēgtas.
4. Pierakstiet plūsmas numuru no shortcode, piemēram, `[instagram-feed feed="1"]`.
5. Atveriet **Semigallia → Instagram** un ierakstiet šo numuru laukā **Plūsmas identifikators**.

Bez maksas versijas jaunā plūsma nelasa vecos shortcode parametrus `num`, `cols`, `showheader` un `showbutton`. Tāpēc skaits tiek iestatīts Smash Balloon plūsmā, nevis otrreiz Semigallia lapā. Semigallia izkārtojums ir 3 kolonnas datorā un planšetē un 2 kolonnas telefonā, un rāda ne vairāk kā sešus ierakstus.

Kamēr konts nav pieslēgts, lokālajā vidē (`WP_ENVIRONMENT_TYPE=local`) redzami seši pagaidu attēli no multivides bibliotēkas. Citās vidēs pagaidu attēli netiek rādīti. Paliek virsraksts, apakšvirsraksts un poga uz profilu. Tehniski kļūdu paziņojumi publiskajā lapā netiek rādīti.

## Pārcelšana uz hostingu

1. Pārnesiet WordPress failus, augšupielādes un datubāzi. Spraudnis ir `wp-content/plugins/instagram-feed`, un tā kešatmiņa ir datubāzes tabulās ar prefiksu `sbi_`.
2. Aktivizējiet spraudni, ja pēc importa tas ir izslēgts.
3. Pieslēdziet Instagram kontu no jauna. Piekļuves atslēga ir saistīta ar iepriekšējo vietnes adresi un pēc pārcelšanas var būt nederīga.
4. Pārbaudiet **Semigallia → Instagram** plūsmas numuru.
5. Nelieciet piekļuves atslēgas, paroles vai datubāzes kopijas Git repozitorijā.

## GDPR

- Publiskā galerija rāda Instagram ierakstu attēlus. Spraudnis tos var kešot vietnes augšupielāžu mapē vai ielādēt no Instagram adreses. Tas ir pieprasījums uz ārēju pakalpojumu.
- Apmeklētāja pārlūks atver `instagram.com` tikai tad, kad viņš izvēlas ierakstu vai pogu. Saite atveras jaunā cilnē.
- Spraudnim ir savs lietojuma statistikas iestatījums. Pirms publiskas palaišanas administrators to pārskata Smash Balloon iestatījumos un, ja statistika nav vajadzīga, to izslēdz.
- Konta autorizācija glabā piekļuves datus datubāzē. Tie nav Semigallia pirmkodā.
- Semigallia sadaļa pati nenolasa Instagram API un nelieto scrape.
