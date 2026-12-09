# Semigallia satura pārvaldība

Šī pamācība ir paredzēta kluba biedram, kurš atjauno mājaslapas tekstus un titulbildi. Izskatu, krāsas un izkārtojumu mainīt nav nepieciešams un šajās lapās tas nav iespējams.

## Kā pieteikties

1. Atveriet vietnes administrācijas adresi. Lokālajā datorā tā ir `http://localhost:8080/wp-admin/`.
2. Ievadiet savu lietotājvārdu un paroli.
3. Kreisajā izvēlnē atveriet **Semigallia**.

Redzēsiet divas lapas:

- **Hero sadaļa** — lielais sākuma attēls ar virsrakstu un divām pogām.
- **Par Semigallia** — teksts zem sākuma attēla.

## Hero sadaļa

Atveriet **Semigallia → Hero sadaļa**.

Kreisajā kolonnā ir latviešu teksts, labajā — angļu teksts. Varat mainīt:

- virsrakstu,
- aprakstu,
- attēla aprakstu cilvēkiem, kuri attēlu neredz,
- pirmās pogas nosaukumu,
- otrās pogas nosaukumu.

Pogu saites paliek nemainīgas: pirmā poga ved uz sadaļu Par Semigallia, otrā — uz kontaktu sadaļu.

Aprakstā jauna rinda sāk jaunu rindu. Tukša rinda sāk jaunu rindkopu.

Kad teksts ir gatavs, nospiediet **Saglabāt hero sadaļu**. Zaļš paziņojums apstiprina, ka izmaiņas ir saglabātas.

### Titulbildes nomaiņa

1. Nospiediet **Izvēlēties attēlu**.
2. Augšupielādējiet jaunu fotogrāfiju vai izvēlieties jau esošu no bibliotēkas.
3. Nospiediet **Izmantot šo attēlu**. Priekšskatījums parādās uzreiz, bet lapa vēl nav publicēta.
4. Ja vajag, pabīdiet fokusa slīdņus. Horizontālais slīdnis izvēlas kreiso vai labo pusi, vertikālais — augšu vai apakšu. Vērtība 50 ir centrs.
5. Nospiediet **Saglabāt hero sadaļu**.

Lai atgrieztu vienkrāsaino vietturu, nospiediet **Noņemt attēlu** un saglabājiet lapu. Fotogrāfija paliek bibliotēkā, bet vairs netiek rādīta sākumā.

Ieteicamais attēls ir **3600 × 2400** pikseļi. Der arī **3840 × 2160**. Mazāku par **3000 × 2000** nevajadzētu lietot. Vienas fotogrāfijas fails var būt līdz **32 MB**. Datorā sadaļa ir aptuveni trīs reizes platāka nekā augsta. Telefona kadrā tas pats attēls ir augstāks, tāpēc malas var tikt apgrieztas. Svarīgajiem cilvēkiem un priekšmetiem jābūt tuvāk centram.

## Par Semigallia

Atveriet **Semigallia → Par Semigallia**.

Varat mainīt virsrakstu un aprakstu latviešu un angļu valodā. Sakta, koka ornaments, fons un burtu izskats paliek tādi, kādi tie ir apstiprināti.

Aprakstā tukša rinda sāk jaunu rindkopu. Garāks teksts sadalās vairākās rindās un sadaļa kļūst augstāka. Teksts netiek apgriezts.

Nospiediet **Saglabāt sadaļu Par Semigallia**.

## Latviešu un angļu valoda

Katrai valodai ir savs lauks. Latviešu teksta saglabāšana nepārraksta angļu tekstu.

Lapas apmeklētājs redz latviešu valodu. Angļu valoda atveras ar valodas slēdzi **EN**. Ja angļu lauks ir tukšs, apmeklētājs redz latviešu tekstu.

Latviešu burti ar mīkstinājuma un garumzīmēm jāsaglabā tā, kā tie ir uzrakstīti. Nekopējiet tekstu no vietas, kas šos burtus pazaudē.

## Ko šis lietotājs nevar mainīt

Satura pārvaldnieks nevar:

- uzstādīt vai noņemt spraudņus un tēmas,
- labot lapas kodu,
- mainīt citu lietotāju tiesības,
- mainīt WordPress sistēmas iestatījumus,
- mainīt krāsas, burtus vai sadaļu izkārtojumu.

## Jaunas satura pārvaldnieka konta izveide

Šo dara vietnes administrators, nevis satura pārvaldnieks.

1. Atveriet **Lietotāji → Pievienot jaunu**.
2. Ievadiet e-pastu, vārdu un paroli.
3. Lomā izvēlieties **Semigallia satura pārvaldnieks**.
4. Nospiediet **Pievienot jaunu lietotāju**.

Paroli nododiet biedram drošā veidā. Paroli neierakstiet projekta failos un neievietojiet to Git repozitorijā.

## Izstrādātājiem

Satura pārvaldība ir spraudnī `semigallia-core`. Tēma tikai nolasa saglabātās vērtības un tās attēlo.

Visi saglabātie dati ir vienā WordPress opcijā `semigallia_content`:

- `hero.title.lv`, `hero.title.en`
- `hero.text.lv`, `hero.text.en`
- `hero.alt.lv`, `hero.alt.en`
- `hero.primary_label.lv`, `hero.primary_label.en`
- `hero.secondary_label.lv`, `hero.secondary_label.en`
- `hero.image_id` — multivides bibliotēkas pielikuma ID, nevis tieša saite
- `hero.focal_x`, `hero.focal_y` — skaitļi no 0 līdz 100, noklusējums 50 un 50
- `about.title.lv`, `about.title.en`
- `about.text.lv`, `about.text.en`

Opcija tiek izveidota pirmajā saglabāšanas reizē. Kamēr tās nav, tēma rāda apstiprinātos noklusējuma tekstus vai agrāk Customizer saglabātās vērtības. Atkārtota tēmas ielāde šo opciju nepārraksta. Docker konteinera restartēšana datus saglabā, jo datubāze ir atsevišķā sējumā.

Loma `semigallia_content_manager` saņem `read`, `upload_files` un trīs Semigallia spējas:

- `semigallia_manage_content`
- `semigallia_edit_hero`
- `semigallia_edit_about`

Administratoram šīs trīs spējas tiek pievienotas, ja to vēl nav. Citas lomas netiek mainītas. `manage_options` satura pārvaldniekam netiek piešķirts.

Saglabāšana notiek ar `admin-post.php`, nonce un spējas pārbaudi serverī. Teksts tiek sanitizēts. Attēla ID tiek pieņemts tikai tad, ja pielikums ir attēls.

Nākamās sadaļas — Kluba biedri, Pasākumi, Instagram un Kontakti — šajā posmā nav pievienotas izvēlnei. Tās var pievienot kā jaunas apakšlapas ar savām spējām, neliekot tukšas izvēlnes.

### Pārbaude

Lokālajā vietnē `http://localhost:8080/` salīdziniet sākumlapu pirms un pēc izmaiņām ar tiem pašiem loga platumiem: 1920, 1440, 1366, 1024, 768, 576, 430, 390, 375 un 320 pikseļi, gan latviešu, gan angļu valodā.

Pārbaudiet arī administratora un satura pārvaldnieka piekļuvi abām lapām, abas valodas atsevišķi, titulbildes izvēli un noņemšanu, fokusa punktu, garāku tekstu un dzēstu attēla pielikumu. Pagaidu kontus pēc pārbaudes izdzēsiet un atjaunojiet apstiprināto tekstu.
