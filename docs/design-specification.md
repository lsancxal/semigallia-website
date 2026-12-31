# Semigallia krāsu palete

Šī ir oficiālā mājaslapas krāsu palete. Visas krāsas ir definētas kā CSS mainīgie `:root` blokā failā `wp-content/themes/semigallia/assets/css/base.css`. Jaunas nokrāsas nepievieno, izņemot `--color-olive` biedru amatu nosaukumiem, `--color-olive-section` Instagram sadaļas fonam un `--color-bronze-accessible` interaktīvajiem elementiem, kuriem WCAG AA prasa tumšāku bronzu. Tās pašas vērtības lieto datorā, planšetē un telefonā.

Gaišajiem foniem paliek smalkā lina tekstūra `assets/images/linen-grain.png`. Publiskā lapa lieto mazāko `linen-grain.webp` kopiju, ja tā ir pieejama, un PNG paliek avots un rezerve. Tā sedzas virsū fona krāsai un to būtiski nemaina. Instagram sadaļa lieto atsevišķu tumšo lina tekstūru `assets/images/linen-texture-dark.webp`.

## Krāsas

| Loma | Mainīgais | HEX |
| --- | --- | --- |
| Galvenes fons | `--color-header-bg` | `#F6EADC` |
| Galvenais fons | `--color-bg` | `#F7EDE1` |
| Citas sadaļas fons | `--color-bg-alt` | `#F4E6D6` |
| Galvenais bronzas akcents | `--color-bronze` | `#CA7826` |
| Gaišāks bronzas akcents | `--color-bronze-bright` | `#CF771D` |
| Bronzas hover | `--color-bronze-hover` | `#AA601D` |
| Pieejamā bronza interaktīviem elementiem | `--color-bronze-accessible` | `#99601F` |
| Teksts uz pieejamās bronzas | `--color-on-bronze` | `#FFFFFF` |
| Kājenes fons | `--color-footer-bg` | `#442E1D` |
| Pamatteksts | `--color-text` | `#2D2113` |
| Virsraksti | `--color-heading` | `#3B2618` |
| Gaišais teksts | `--color-text-light` | `#FFF8EE` |
| Ornamenti | `--color-ornament` | `#C5A88B` |
| Līnijas | `--color-border` | `#D8C4AB` |
| Melns | `--color-black` | `#101010` |
| Amatu nosaukumi | `--color-olive` | `#514A1F` |
| Instagram sadaļas fons | `--color-olive-section` | `#373A22` |

## Kur tās ir tagad

- Galvene lieto `--color-header-bg`. Lapas un Par Semigallia fons ir `--color-bg`. Mobilās izvēlnes panelis lieto `--color-bg-alt`.
- Virsraksti lieto `--color-heading`. Pamatteksts, izvēlne un ievads lieto `--color-text`.
- Aktīvās izvēlnes svītra, virsrakstu svītras, ornamenti un citi dekoratīvie akcenti lieto `--color-bronze`. Fokusa kontūra lieto `--color-bronze-hover`.
- Primārās pogas un izvēlētā valoda lieto `--color-bronze-accessible` ar tekstu `--color-on-bronze`. Tas pats fons paliek hover, fokusa un aktīvajā stāvoklī.
- Ornaments ir `--color-ornament`.
- Biedru amatu nosaukumi lieto `--color-olive`. Tonis ir paņemts no biedru maketa, jo agrākajā paletē olīvzaļās krāsas nebija un bronzu šiem nosaukumiem lietot nedrīkst. Kontrasts uz `--color-bg` ir 7.7:1.
- Instagram sadaļa lieto `--color-olive-section` un tumšo lina tekstūru `linen-texture-dark.webp`. Tā ir maketa `instagram-responsive.webp` tumšā olīvzaļā fona krāsa. Virsraksts un apakšvirsraksts uz tās ir `--color-text-light`.
- `--color-bronze-bright` un `--color-footer-bg` ir paletē, bet pašreizējās sadaļās vēl nav uzkrāsotas. Kājene lieto `--color-olive-section` un tumšo lina tekstūru `linen-texture-dark.webp`.

## Kontrasts (WCAG AA)

Parastam tekstam vajag vismaz 4.5:1. Lielam tekstam (vismaz 24px, vai treknam vismaz 19px) vajag 3:1. Vadīklas malai, ja tā ir vienīgā pazīme, vajag 3:1.

Šīs kombinācijas paleti iztur:

- Pamatteksts un virsraksti uz visiem gaišajiem foniem: 11.6:1 līdz 13.6:1.
- Gaišais teksts uz kājenes fona: 12.0:1. Uz melnā: 18.0:1.
- Gaišais teksts uz bronzas hover `#AA601D`: 4.53:1.

Šīs kombinācijas neiztur AA, un paletes HEX vērtības tāpēc netika mainītas:

1. Baltais teksts `#FFFFFF` uz `#99601F` ir 5.19:1. Primārās pogas un izvēlētā valoda lieto šo pāri. Dekoratīvā bronza `#CA7826` paliek; gaišais teksts `#FFF8EE` uz tās ir 3.20:1 un parastam tekstam nepietiek.
2. Bronza `#CA7826` uz galvenes `#F6EADC` ir 2.85:1, uz lapas fona 2.92:1. Gaišākā bronza ir vēl vājāka, 2.72:1 līdz 2.88:1. Tās nedrīkst būt vienīgā teksta vai vienīgā aktīvā stāvokļa krāsa. Pašreiz aktīvās izvēlnes svītra ir `#CA7826`. Ieteikums: šai svītrai lietot `#AA601D`, kam uz galvenes ir 4.03:1.
3. Līniju krāsa `#D8C4AB` uz gaišajiem foniem ir aptuveni 1.4:1. Tā neder pogas malai, ja mala ir vienīgā pogas robeža. Sekundārās pogas mala tāpēc ir pamatteksts uz gaiša fona un gaišais teksts uz tumšā hero. Dekoratīvai atdalīšanai `#D8C4AB` paliek.
4. Ornaments `#C5A88B` uz gaišā fona ir aptuveni 1.9:1. Tas ir dekoratīvs, tāpēc WCAG 1.4.11 to neprasa labot. Ja ornaments kļūtu par nozīmes zīmi, tas būtu jātumšina ar jau esošu tumšāku paletes krāsu.
