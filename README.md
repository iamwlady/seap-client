# seap-client

Conexiunea la SEAP (e-licitatie.ro) folosită în licitatii.lvw.ro, scoasă într-o bibliotecă PHP separată, fără bază de date și fără dependențe.

Folosește API-ul public al SEAP (`/api-pub/`), același pe care îl apelează site-ul lor. Nu trebuie cont, token sau certificat.

## Ce poate face

| Metodă | Endpoint SEAP | Ce întoarce |
|---|---|---|
| `searchCpv('software')` | `GET ComboPub/searchCpvs` | coduri CPV după cod sau text |
| `notices('2026-12-01', '2026-12-03')` | `POST NoticeCommon/GetCNoticeListFiltered/` | licitații (CN) și proceduri simplificate (SCN) |
| `recentNotices(3)` | idem | licitațiile din ultimele N zile |
| `advNotices('2026-12-02')` | `POST AdvNoticeCommon/GetAdvNoticeList/` | anunțuri publicitare (achiziții directe, Anexa 2) dintr-o zi |
| `recentAdvNotices(10)` | idem, câte o zi pe rând | anunțurile publicitare din ultimele N zile |

Pe lângă client mai sunt:

- `Cpv::prefix()` și `Cpv::matches()`: un cod general prinde și subcodurile (72000000 → toate 72xxxxxx);
- `Normalizer`: transformă răspunsul SEAP în câmpuri simple (`id`, `title`, `authority`, `cpv`, `value_ron`, `deadline`, `published_at`, `state`, `url` etc.);
- `Urls`: linkul public al anunțului în SEAP (CN și SCN au rute diferite, cele vechi sunt pe v1).

## Instalare

Cu Composer (din repo-ul de GitHub):

```json
"repositories": [{ "type": "vcs", "url": "https://github.com/iamwlady/seap-client" }],
"require": { "lvw/seap-client": "dev-main" }
```

Fără Composer (de exemplu pe hosting):

```php
require 'seap-client/autoload.php';
```

Cerințe: PHP 8.1+, cu `curl`, `json` și `mbstring`.

## Exemplu

```php
use Lvw\Seap\{SeapClient, Cpv, Normalizer};

$seap = new SeapClient('Mozilla/5.0 (licitatii.lvw.ro)');

foreach ($seap->recentNotices(3) as $n) {
    if (Cpv::matches($n['cpv'], ['72000000']) && !Normalizer::isExpired($n)) {
        echo $n['notice_no'], ' ', $n['title'], ' ', $n['url'], PHP_EOL;
    }
}
```

Exemple care se rulează direct:

```bash
php examples/search_cpv.php software
php examples/notices.php 3 72000000 48000000     # licitații active din ultimele 3 zile pe coduri
php examples/adv.php 2026-12-02 45000000         # anunțuri publicitare dintr-o zi
php tests/run.php                                # teste fără internet
```

## De știut

- **Headere obligatorii.** Fără `Referer` și `Origin` de pe e-licitatie.ro, SEAP răspunde 403 („Referrer cannot be null”). Clientul le trimite automat.
- **Limitare pe IP.** SEAP blochează adresele care fac multe cereri automate (pagina „Acces restricționat” sau 403). Clientul face pauză 0,7 s între pagini și reîncearcă de 3 ori, după 3, 8 și 15 secunde. Nu sincroniza mai des de o dată pe oră.
- **Plafon de rezultate.** O căutare întoarce cel mult ~2000 de rezultate. De aceea anunțurile publicitare se iau câte o zi pe rând (o zi are 100–200).
- **Starea procedurii.** `state_id` și `state` vin din SEAP. În licitatii.lvw.ro, 2 și 4 sunt tratate ca „în curs de atribuire”, iar 3 și 5 ca închise (atribuită sau anulată). Starea se schimbă în timp, așa că platforma reîmprospătează zilnic ultimele 60 de zile.
- **Date brute.** Orice metodă de listare primește `$raw = true` dacă vrei răspunsul original al SEAP, cu toate câmpurile.
- **API neoficial.** E API-ul public al site-ului, nu unul documentat. SEAP îl poate schimba fără anunț.
