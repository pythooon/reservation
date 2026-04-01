## Uruchomienie (Docker)

```bash
cp .env.example .env
docker compose run --rm backend php artisan key:generate
docker compose up --build
```

## API (krótko)

| Metoda | Ścieżka | Co robi |
|--------|---------|---------|
| GET | `/api/resources` | Lista apartamentów, po nazwie |
| GET | `/api/bookings` | Lista rezerwacji z nazwą zasobu, najnowsze `start_at` pierwsze |
| POST | `/api/bookings` | Body JSON: `resource_id`, `start_at`, `end_at`, `customer_name` (ISO 8601 na daty) |

Walidacja pól (np. brak pola, zły format UUID, koniec przed początkiem) → **422**. Nieznany `resource_id` → **404**. Nakładanie się na istniejącą rezerwację tego samego apartamentu → **409** z `message` w JSON (to nie jest „błąd formularza”, tylko konflikt stanu).

## Testy i statyczna analiza

W kontenerze backendu można odpalić phpcs. phpstan i phpunit.