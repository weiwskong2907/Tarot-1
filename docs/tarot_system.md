# Tarot Card Management System Documentation

## Overview
The Tarot Card Management System is a robust, multilingual (English/Chinese) module designed to manage Tarot card data, readings, and spreads. It utilizes a dual-storage approach with a JSON file as the single source of truth and an SQL database for operational efficiency.

## 1. Data Structure

### 1.1 JSON Source (`data/tarot_cards.json`)
The primary data source is a JSON file containing 78 card definitions.
**Structure:** Array of Objects
**Fields:**
- `id`: Integer (0-77)
- `number`: Integer (Card number, 0 for Fool)
- `name_en`: String (English Name)
- `name_cn`: String (Chinese Name)
- `suit`: String (Major, Wands, Cups, Swords, Pentacles)
- `keywords_en`: String (English Keywords)
- `keywords_cn`: String (Chinese Keywords)
- `meaning_upright_en`: String
- `meaning_upright_cn`: String
- `meaning_reversed_en`: String
- `meaning_reversed_cn`: String
- `description_en`: String
- `description_cn`: String

### 1.2 SQL Schema (`tarot_cards` table)
The database table mirrors the JSON structure for efficient querying.
```sql
CREATE TABLE tarot_cards (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    number INTEGER,
    suit TEXT, 
    name_en TEXT NOT NULL,
    name_cn TEXT,
    meaning_upright_en TEXT,
    meaning_upright_cn TEXT,
    meaning_reversed_en TEXT,
    meaning_reversed_cn TEXT,
    keywords_en TEXT,
    keywords_cn TEXT,
    description_en TEXT,
    description_cn TEXT,
    image_path TEXT
);
```

## 2. Installation & Configuration

### Prerequisites
- PHP 8.0 or higher
- SQLite (default) or MySQL
- PDO Extension

### Setup Steps
1. **Initialize Database:**
   Ensure `config/database.php` is configured.
   
2. **Update Schema:**
   Run the schema update script to create the necessary tables.
   ```bash
   php update_tarot_schema.php
   ```

3. **Seed Data:**
   Populate the database from the JSON source.
   ```bash
   php seed.php
   ```

## 3. API Usage (Internal PHP API)

Access Tarot data using the `Modules\Tarot\TarotService` class.

### Get a Specific Card
```php
$service = new \Modules\Tarot\TarotService();
$card = $service->getCardById(0); // Returns The Fool
```

### Draw a Card
```php
$card = $service->drawCard(); // Returns a random card
```

### Get All Cards
```php
$cards = $service->getAllCards();
```

## 4. Health Checks & Automatic Recovery

The system includes a self-healing mechanism to ensure data integrity.

### Health Check Script
Location: `public/health.php`

**Usage:**
- Browser: `http://your-domain/health.php?key=your_secret_key`
- CLI: `php public/health.php json`

### Integrity Logic
1. **Check:** Verifies that exactly 78 rows exist in the `tarot_cards` table.
2. **Warning:** If the count is not 78, a WARNING is reported.
3. **Auto-Recovery:**
   - The system automatically triggers the `TarotSeeder` in forced mode.
   - It truncates the `tarot_cards` table.
   - It re-reads the `data/tarot_cards.json` file.
   - It re-inserts all 78 cards.
   - It re-verifies the count and reports success or failure.

### Additional Validation
- Verifies multilingual completeness for names, upright/reversed meanings, and descriptions in both English and Chinese.
- Compares DB card numbers with JSON source for consistency.
- Creates a timestamped JSON backup of existing card data before any recovery actions.

## 5. Testing

### Unit Tests
- Location: `tests/unit/test_tarot_service.php`
- Validates spreads retrieval, reading creation, and language-specific outputs.

### Integration Tests
- Location: `tests/integration/test_health.php`
- Executes the health check in JSON mode and asserts system status and Tarot data integrity.

### Run Tests
```bash
php tests/unit/test_tarot_service.php
php tests/integration/test_health.php
```

### Manual Recovery
If auto-recovery fails, you can manually reset the data:
```bash
php seed.php
```
Ensure `data/tarot_cards.json` exists and is valid.
