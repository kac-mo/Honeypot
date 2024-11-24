# Honeypot + Dashboard

## Opis projektu
Esencją niniejszego projektu jest honeypot symulujący podatne środowisko, zaprojektowane w celu przyciągnięcia potencjalnych atakujących. System ten gromadzi logi o próbach ataku, a także umożliwia przeprowadzenie analizę i wizualizuje dane za pomocą dedykowanego pulpitu (dashboarda).

---

## Funkcjonalności
- **Strona logowania**:
  - Obsługa prób logowania i rejestrowanie szczegółowych informacji w bazie danych.
  - Analiza podejrzanych działań na podstawie m. in.:
    - Zbyt wielu prób logowania w krótkim czasie.
    - Szybkiego wypełnienia formularza.
    - Adresu IP z nietypowej lokalizacji.
  - Przekierowanie użytkowników do odpowiedniego pulpitu:
    - **Real Dashboard** – dla prawidłowych danych logowania.
    - **Fake Dashboard** – dla podejrzanych użytkowników.

- **Fałszywe punkty końcowe**:
  - `admin_config.php` – Symulacja konfiguracji administratora z możliwością eksploracji ustawień.
  - `backup.php` – Fałszywe kopie zapasowe z interaktywnym paskiem postępu i symulacją błędów.
  - `shell.php` – Interaktywny fałszywy terminal, pozwalający na eksplorację fałszywego systemu plików i symulację odpowiedzi.
  - `error_simulation.php` – Symulacja błędów serwera, takich jak 500 (Internal Server Error) czy 503 (Service Unavailable).

- **Analiza ataków**:
  - Gromadzenie szczegółowych danych o próbach logowania, takich jak:
    - Adres IP.
    - Agent użytkownika.
    - Dane geolokalizacyjne.
    - Parametry żądania (nagłówki, dane POST).
  - Identyfikacja podejrzanych działań na podstawie reguł w pliku konfiguracyjnym.
  - Rejestrowanie działań użytkownika na fałszywych punktach końcowych.

- **Pulpit analityczny**:
  - Wizualizacja danych o próbach logowania i aktywności w czasie rzeczywistym.
  - Historia prób ataków i działania na poszczególnych punktach końcowych.
  - Wykresy i statystyki dotyczące liczby prób, lokalizacji, częstości działań itp.

---

## Wymagania
- System operacyjny: Linux (np. Ubuntu, Debian).
- Zainstalowane pakiety:
  - `apache2`
  - `php`
  - `mariadb-server`
  - `python3-venv`
  - `hydra`
- Python 3.x wraz z modułami wymienionymi w pliku `requirements.txt`.

---

## Instalacja

### 1. Klonowanie repozytorium
Skopiuj repozytorium do swojego systemu:
```bash
git clone https://github.com/MichalMarkowskii/Honeypot.git
cd honeypot
```

### 2. Uruchomienie skryptu instalacyjnego
Uruchom główny skrypt `setup.sh`, który automatycznie zainstaluje wymagane zależności, skonfiguruje bazę danych oraz uruchomi potrzebne usługi:
```bash
bash scripts/setup.sh
```

### 3. Konfiguracja bazy danych
Skrypt `setup.sh` automatycznie uruchamia `init_honeypot_db.sh`, który konfiguruje bazę danych i tworzy niezbędne tabele. Jeśli jednak chcesz uruchomić konfigurację bazy danych oddzielnie, wykonaj:
```bash
bash scripts/init_honeypot_db.sh
```

---

## Symulacja ataków
Projekt dodatkowo zawiera dedykowany skrypt do symulacji ataków brute-force z użyciem narzędzia Hydra:
```bash
bash scripts/hydra_attack.sh
```
---

## Fałszywe endpointy
W katalogu `fake_endpoints` znajdują się pliki symulujące rzeczywiste punkty końcowe:
- `config.php` – Pozoruje ekran ustawień administratora.
- `backup.php` – Symuluje tworzenie kopii zapasowych.
- `shell.php` – Interaktywny terminal.
- `error_simulation.php` – Wymusza błędy typu HTTP 500 i 503.

---

## Pulpit analityczny (dashboard)
Po uruchomieniu projektu odwiedź `http://localhost/dashboard.php`, aby zobaczyć pulpit analityczny. Dashboard oferuje:
- Podgląd prób logowania i podejrzanych działań.
- Wizualizacje danych o atakach.
- Szczegóły aktywności na fałszywych punktach końcowych.

---

## Zarządzanie sesjami
Skrypt `session_cleanup.php` jest automatycznie uruchamiany przez cron i odpowiada za zamykanie nieaktywnych sesji w bazie danych.

---

## Uruchamianie ręczne
### 1. Uruchamianie Apache
```bash
sudo systemctl restart apache2
```

### 2. Aktywacja wirtualnego środowiska i uruchomienie Flask
```bash
source venv/bin/activate
flask run --host=0.0.0.0 --port=5002
```

---

## Autorzy
Ten projekt został opracowany w celach edukacyjnych i badawczych. Prosimy o nieużywanie go do działań niezgodnych z prawem.