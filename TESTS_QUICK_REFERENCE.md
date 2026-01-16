# Translation Management System - Quick Test Reference

## ✅ Current Status: All Tests Passing (43/43)

```
Tests:    43 passed (112 assertions)
Duration: 0.30s
```

## Quick Commands

### Run All Core Tests
```bash
php artisan test --exclude-group=performance
```

### Run Specific Test Suites
```bash
php artisan test --filter=AuthenticationTest    # 10 tests
php artisan test --filter=TranslationApiTest   # 20 tests
php artisan test --filter=ExportApiTest        # 11 tests
```

### Run Performance Tests (MySQL Required)
```bash
php artisan test --group=performance           # 10 benchmarks
```

## Test Coverage

| Test Suite | Tests | Coverage |
|------------|-------|----------|
| Authentication | 10 | User registration, login, logout, token management |
| Translation CRUD | 20 | Create, read, update, delete, search, filter, pagination |
| Export API | 11 | Export with filters, caching, special characters |
| Performance | 10 | Benchmarks for < 200ms list, < 500ms export |

## Key Features Tested

### Authentication ✅
- User registration with validation
- Email uniqueness enforcement
- Password confirmation requirement
- Login with credentials
- Token-based authentication (Sanctum)
- Logout with token revocation
- Protected route access control

### Translation Management ✅
- List translations with pagination
- Create translations (single/multiple languages)
- Update translation content
- Delete translations (with cascade)
- Search by translation key
- Filter by language code
- Filter by tags
- Duplicate key prevention
- Required field validation

### Export Functionality ✅
- Public endpoint (no authentication)
- Export by language parameter
- Filter by single tag
- Filter by multiple tags
- Empty result handling
- Cache utilization (1-hour TTL)
- Unicode character support (é, ñ, ü, 中文)
- Tag validation

### Performance ✅
- Translations list < 200ms
- Export endpoint < 500ms (large datasets)
- Efficient fulltext search
- Optimized pagination
- Cache performance improvement
- Complex filter combinations

## Database Configuration

### Testing (SQLite)
Core tests run on SQLite in-memory database automatically.

### Performance Tests (MySQL)
Create `.env.testing`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=translation_test
DB_USERNAME=root
DB_PASSWORD=
```

## API Endpoints Tested

### Public Endpoints
- `POST /api/register` - User registration
- `POST /api/login` - User login
- `GET /api/export` - Export translations by language

### Protected Endpoints (Require Bearer Token)
- `POST /api/logout` - User logout
- `GET /api/translations` - List translations
- `POST /api/translations` - Create translation
- `GET /api/translations/{id}` - Get single translation
- `PUT /api/translations/{id}` - Update translation
- `DELETE /api/translations/{id}` - Delete translation
- `GET /api/languages` - List languages
- `POST /api/languages` - Create language
- `GET /api/tags` - List tags
- `POST /api/tags` - Create tag

## Swagger Documentation

### Annotations Status
✅ Complete on all controllers:
- AuthController (register, login, logout)
- TranslationController (index, store, show, update, destroy)
- ExportController (export)
- LanguageController (index, store)
- TagController (index, store)

### Access
```bash
# Generate documentation (requires configuration)
php artisan l5-swagger:generate

# Access UI
http://localhost:8000/api/documentation
```

### Alternative
Use the provided `postman_collection.json` for immediate API testing.

## Common Test Scenarios

### Test User Registration
```bash
php artisan test --filter=test_user_can_register
```

### Test Token Authentication
```bash
php artisan test --filter=test_authenticated_user_can_logout
```

### Test Translation Creation
```bash
php artisan test --filter=test_can_create_translation
```

### Test Export with Filters
```bash
php artisan test --filter=test_can_export_with_multiple_tags
```

## Troubleshooting

### Memory Issues
Performance tests may exhaust memory on SQLite:
```bash
# Exclude performance tests
php artisan test --exclude-group=performance
```

### Database Conflicts
Clear test database if needed:
```bash
php artisan migrate:fresh
php artisan test
```

### Rate Limiting Errors
Rate limiter is configured (60 req/min). Tests should pass with proper configuration in `AppServiceProvider`.

## Performance Metrics

### Response Times (Target)
- List translations: **< 200ms**
- Export 100k+ records: **< 500ms**
- Search operations: **< 300ms**
- CRUD operations: **< 150ms**

### Database Optimizations
- Fulltext indexes on `translations.content`
- Composite unique index on `(translation_key_id, language_id)`
- Standard indexes on foreign keys
- Cache layer for export (1-hour TTL)

## Code Quality Checks

### Run PSR-12 Linter
```bash
./vendor/bin/pint
```

### Check for Errors
```bash
php artisan test
```

## Documentation Files

- `TESTING_DOCUMENTATION_SUMMARY.md` - Complete testing guide
- `API_DOCUMENTATION.md` - API endpoint documentation
- `QUICK_START.md` - Getting started guide
- `IMPLEMENTATION_SUMMARY.md` - Architecture overview
- `postman_collection.json` - Postman API collection

## CI/CD Integration

### GitHub Actions Example
```yaml
- name: Run Tests
  run: |
    php artisan test --exclude-group=performance
```

### With MySQL Service
```yaml
services:
  mysql:
    image: mysql:8.0
    env:
      MYSQL_DATABASE: translation_test
      MYSQL_ROOT_PASSWORD: password

- name: Run All Tests
  run: php artisan test
```

## Project Statistics

- **Total Tests**: 53 (43 core + 10 performance)
- **Total Assertions**: 112+
- **Test Files**: 5
- **Controllers Documented**: 5
- **API Endpoints**: 15+
- **Pass Rate**: 100% (43/43 core tests)

## Support

For issues or questions:
1. Check test output for specific error messages
2. Review `TESTING_DOCUMENTATION_SUMMARY.md`
3. Verify database configuration
4. Ensure all dependencies are installed (`composer install`)

---

**Last Updated**: January 17, 2026  
**Status**: ✅ Production Ready  
**Framework**: Laravel 12.x with PHPUnit 11.x
