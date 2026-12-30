# Migracja z GitHuba na GitLaba

Stan na 29.12.2026. Cel: `gitlab.com/sambor88-group/mellow-aura`. Ten dokument to plan — nic z listy „Przełączenie” nie jest jeszcze zrobione.

## Co zastaliśmy

- Konto GitHub jest zablokowane za rozliczenia („account is locked due to a billing issue”). Żaden workflow nie startuje: testy, kopia na GitLaba, przegląd kodu.
- Na GitLabie jest już kopia: `sambor88/mellow-aura` (konto osobiste, publiczna, 160 gałęzi). Zatrzymała się 2.11 i ma o 4 commity mniej na `main`.
  Historia się nie rozjechała, na GitLabie nie ma własnych gałęzi ani MR-ów.
- Otwarte PR-y na GitHubie zmieniają się na bieżąco: 29.12 wieczorem 224, 223, 222, 221, 219. Listę weź w dniu przełączenia.

## Skutki, o których trzeba wiedzieć

| Skutek | Co z tym |
| --- | --- |
| **Sesje Claude w chmurze nie wypchną zmian na GitLaba** ([dokumentacja](https://code.claude.com/docs/en/claude-code-on-the-web#limitations)) | Praca nad kodem w sesjach na Macu. Otwarte sesje w chmurze domknąć przed przełączeniem |
| Darmowy plan ma 400 minut CI miesięcznie na całą grupę, razem z BTF i resztą. Jeden przebieg to około 20 minut, czyli około 20 przebiegów | Własny runner albo dokupienie minut (niżej) |
| Grupa jest prywatna, a kopia publiczna | Projekt w grupie ustawić jako prywatny |
| Projekt w Claude Design czyta z GitHuba (`github.md`) | Po przełączeniu przestanie widzieć nowe zmiany. Do decyzji: GitHub zostaje jako kopia tylko do odczytu albo pliki przenosimy ręcznie |
| Przegląd kodu i `@claude` w komentarzach (dwa workflow) nie mają odpowiednika w tym CI | Wersja dla GitLaba jest w fazie beta i według dokumentacji wymaga klucza API, płatnego osobno. Do osobnej decyzji |

## Minuty CI — warianty

W szczycie (25.10–2.11) było 485 przebiegów `Tests` w 9 dni, w ostatnim miesiącu 9.

| Wariant | Koszt miesięcznie | Uwagi |
| --- | --- | --- |
| Runner na Macu w Dockerze (zalecany na start) | 0 zł | Działa, gdy Mac jest włączony. Progi Lighthouse trzeba sprawdzić na tej maszynie |
| Dokupione minuty | 10 $ za 1000 minut, około 50 przebiegów | Zero obsługi |
| Runner na EC2 `t3.large`, eu-central-1, Terraform | szacunkowo 70–80 $ przy pracy całą dobę, około 25 $ przy wyłączaniu na noc | Sens dopiero, gdy korzysta z niego kilka projektów |
| GitLab Premium | 29 $ za osobę, płatne z góry za rok | 10 000 minut |

Runnera nie stawiamy na serwerze sklepu: testy zabrałyby mu pamięć i procesor.

## Przełączenie

Kolejność ma znaczenie. Kroki 1–7 można cofnąć, bo GitHub zostaje nietknięty.

### 1. Zatrzymanie pracy

Domknij albo wstrzymaj sesje, które pracują nad kodem. Od tej chwili nikt nie wypycha na GitHuba.

### 2. Przeniesienie projektu do grupy

GitLab → `sambor88/mellow-aura` → Settings → General → Visibility: **Private**, potem Advanced → **Transfer project** → `sambor88-group`.
Stary adres przekierowuje na nowy.

### 3. Wyrównanie kodu (na Macu)

Osobny katalog, żeby nie ruszać roboczego:

```bash
git clone --mirror git@github.com:sambor88-glitch/mellow-aura.git ~/mellow-aura-migracja.git
```

```bash
cd ~/mellow-aura-migracja.git && git push -o ci.skip git@gitlab.com:sambor88-group/mellow-aura.git 'refs/heads/*:refs/heads/*' 'refs/tags/*:refs/tags/*'
```

Bez `--force`: gdyby coś się rozjechało, git odmówi, zamiast nadpisać. Odmowa na starej gałęzi roboczej nie przeszkadza, na `main` — zatrzymaj się.
Ten katalog jest też kopią zapasową repozytorium.

### 4. Ustawienia projektu

- Settings → Repository → Protected branches: `main`, push nikt, merge Maintainers, bez force push.
- Settings → Merge requests: „Pipelines must succeed”, metoda squash.
- Runner (jeśli własny): Settings → CI/CD → Runners → New project runner, tag `mellow-aura`, executor Docker.
  Potem zmienna `RUNNER_TAG` = `mellow-aura` w Settings → CI/CD → Variables (bez „Protected”, inaczej MR-y jej nie zobaczą).

Obecne CI nie potrzebuje żadnych sekretów.

### 5. Pierwszy MR: gałąź migracji

Gałąź `claude/loving-ramanujan-nofsym` → `main`. Tu CI rusza pierwszy raz na GitLabie. Nie scalaj, dopóki `tests`, `e2e` i `lighthouse` nie są zielone.

### 6. Forge

1. Forge → Account → Source control → podłącz GitLaba.
2. Strona `mellowaura-dev.on-forge.com` → ustawienia Git → repozytorium `sambor88-group/mellow-aura`, gałąź `main`.
   Dokumentacja Forge nie opisuje zmiany dostawcy na istniejącej stronie. Jeśli panel na to nie pozwala, zatrzymaj się: **nie usuwaj strony**
   (są na niej baza, zdjęcia i `.env`).
3. Zapisz obecny skrypt deploy i porównaj po zmianie. Sprawdź, czy push to deploy jest włączony.
4. Scal MR z kroku 5 i sprawdź, czy deploy ruszył, a strona i panel działają.

### 7. Otwarte PR-y

Gałęzie są już na GitLabie po kroku 3. Załóż MR-y z tym samym tytułem i opisem dla każdego PR-a otwartego w dniu przełączenia.
Każdy musi najpierw wciągnąć `main` z nowym CI. PR 221 i 222 dotyczą tego samego zadania (MA-358) — wybierz jeden.

### 8. Komputer i integracje

```bash
git remote set-url origin git@gitlab.com:sambor88-group/mellow-aura.git
```

- Jira: aplikacja „GitLab for Jira Cloud” dla grupy, żeby zadania MA widziały gałęzie i MR-y.
- `github.md` i Claude Design — według decyzji z tabeli.

### 9. Zamknięcie GitHuba

Po tygodniu bez problemów: GitHub → Settings → **Archive this repository**. Nie usuwać — tam zostaje historia ponad 200 PR-ów.
Do tego czasu nie uruchamiaj na GitHubie workflow „Mirror to GitLab”: wypycha z nadpisaniem i skasowałby nowszą pracę na GitLabie.
Jeśli konto zostanie odblokowane przed archiwizacją, wyłącz go: Actions → Mirror to GitLab → Disable workflow.

## Cofnięcie

Do kroku 9 wystarczy wskazać w Forge z powrotem GitHuba i przywrócić `origin`. Commity zrobione już na GitLabie trzeba wtedy wypchnąć na GitHuba.

## Co sprawdzono

CI uruchomione 29.12 lokalnie w tych samych obrazach Dockera, których użyje GitLab. Na prawdziwym runnerze GitLaba jeszcze nie ruszyło.

| Job | Wynik |
| --- | --- |
| `tests` | 1047 testów, styl kodu i migracje na MySQL 8.4 — przechodzi |
| `e2e` | 38 zaliczonych, 10 pominiętych (celowo, zależnie od ekranu) — przechodzi |
| `lighthouse` | Przechodzi, ale na telefonie na granicy: Performance 89–91 przy progu 90, na 4 rdzeniach. Domyślny runner GitLaba może być wolniejszy, wtedy job będzie czerwony mimo braku zmian w stronie |
| `panel-audit` | Audyt 43 ekranów przechodzi. 5 z 14 scenariuszy wypełniających sklep danymi pada, co ten job z założenia toleruje |

Składnię `.gitlab-ci.yml` potwierdził walidator GitLaba.
