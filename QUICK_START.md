# Quick Start Guide - Translation Management System

## Prerequisites
- PHP 8.2 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Composer

## Step-by-Step Setup

### 1. Database Setup

Create a MySQL database:
```sql
CREATE DATABASE transaltions_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Environment Configuration

Your `.env` file is already configured with:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=transaltions_system
DB_USERNAME=root
DB_PASSWORD=
```

Update the credentials if needed.

### 3. Run Migrations

```bash
php artisan migrate
```

Expected output:
```
✓ 2026_01_16_214749_create_personal_access_tokens_table
✓ 2026_01_16_214821_create_languages_table
✓ 2026_01_16_214827_create_tags_table
✓ 2026_01_16_214827_create_translation_keys_table
✓ 2026_01_16_214827_create_translations_table
✓ 2026_01_16_214827_create_translation_tag_table
```

### 4. Populate Test Data

For testing with 10,000 keys (100,000 translations):
```bash
php artisan translations:populate 10000
```

For full performance testing with 100,000 keys (1,000,000 translations):
```bash
php artisan translations:populate 100000
```

This will take 5-15 minutes depending on your system.

### 5. Start the Development Server

```bash
php artisan serve
```

The API will be available at: `http://localhost:8000/api`

## Testing the API

### Step 1: Register a User

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

Save the `access_token` from the response.

### Step 2: Test Protected Endpoint

```bash
curl -X GET http://localhost:8000/api/translations \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Step 3: Test Public Export Endpoint

```bash
curl -X GET "http://localhost:8000/api/export?language=en"
```

This should return all English translations in JSON format.

## API Endpoints Overview

### Public Endpoints (No Authentication)
- `POST /api/register` - Register new user
- `POST /api/login` - Login user
- `GET /api/export` - Export translations (optimized, cached)

### Protected Endpoints (Require Token)
- `POST /api/logout` - Logout user
- `GET /api/translations` - List all translations (paginated)
- `POST /api/translations` - Create translation
- `GET /api/translations/{id}` - Get single translation
- `PUT /api/translations/{id}` - Update translation
- `DELETE /api/translations/{id}` - Delete translation
- `GET /api/languages` - List all languages
- `POST /api/languages` - Create language
- `GET /api/tags` - List all tags
- `POST /api/tags` - Create tag

## Example: Creating a Translation

```bash
curl -X POST http://localhost:8000/api/translations \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "key": "app.welcome.message",
    "description": "Welcome message on homepage",
    "tags": [1, 2],
    "translations": [
      {
        "language_id": 1,
        "content": "Welcome to our application!"
      },
      {
        "language_id": 2,
        "content": "Bienvenue dans notre application!"
      }
    ]
  }'
```

## Example: Searching Translations

By key:
```bash
curl -X GET "http://localhost:8000/api/translations?search_key=auth" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

By content (fulltext):
```bash
curl -X GET "http://localhost:8000/api/translations?search_content=welcome" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

By tags:
```bash
curl -X GET "http://localhost:8000/api/translations?tags[]=1&tags[]=2" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Example: Export for Frontend

Get all English translations:
```bash
curl -X GET "http://localhost:8000/api/export?language=en"
```

Get translations filtered by tags:
```bash
curl -X GET "http://localhost:8000/api/export?language=en&tags[]=mobile&tags[]=web"
```

## Postman Collection

Import the `postman_collection.json` file into Postman for easy testing:

1. Open Postman
2. Click Import
3. Select `postman_collection.json`
4. Update the `{{token}}` variable with your access token

## Performance Testing

After populating 100k records, test the export endpoint performance:

```bash
time curl -X GET "http://localhost:8000/api/export?language=en"
```

Expected response time: < 500ms (first request), < 100ms (cached)

## Common Issues

### Issue: Migration fails with "Access denied"
**Solution**: Check your MySQL credentials in `.env`

### Issue: "Base table or view not found"
**Solution**: Run `php artisan migrate`

### Issue: Export endpoint returns empty
**Solution**: Populate data with `php artisan translations:populate 10000`

### Issue: 401 Unauthorized
**Solution**: Make sure you're sending the Bearer token in the Authorization header

## Next Steps

1. ✅ Setup complete? Read the full `API_DOCUMENTATION.md`
2. ✅ Import `postman_collection.json` for testing
3. ✅ Review code structure in `app/` directory
4. ✅ Check performance optimizations in `app/Repositories/TranslationRepository.php`

## Project Structure

```
app/
├── Console/Commands/PopulateTranslations.php  # Data seeder
├── Http/Controllers/Api/                      # API controllers
├── Models/                                     # Eloquent models
├── Repositories/                               # Data access layer
├── Services/                                   # Business logic
└── Http/Requests/                              # Validation classes

database/
├── migrations/                                 # Database schema
└── factories/                                  # Test data factories

routes/
└── api.php                                     # API routes

config/
├── database.php                                # DB configuration
└── sanctum.php                                 # Auth configuration
```

## Support

For detailed API documentation, see `API_DOCUMENTATION.md`

For code examples and architecture details, review the inline documentation in the source files.
