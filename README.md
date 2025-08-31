# Link Shortener For Laravel

A Laravel package for creating and managing short links with advanced features like expiration dates, click limits, and custom metadata.

## Features

- 🔗 Generate short links with customizable tokens
- ⏰ Set expiration dates for links
- 📊 Track click counts and set maximum click limits
- 🏷️ Attach custom metadata to links
- 🔄 Fluent API for easy link creation
- 🔍 Automatic filtering of expired and over-limit links
- 🎯 Route model binding support
- 📈 Click registration and tracking
- ⚡ Optimized database queries with global scopes

## Requirements
- PHP 8.1 or higher
- Laravel 10.0 or higher

## Installation

You can install the package via Composer:

```bash
composer require rse-sa/link-shortener
```

Publish and run the migrations:

```bash
php artisan vendor:publish --tag="link-shortener-migrations"
php artisan migrate
```

Optionally, you can publish the config file:

```bash
php artisan vendor:publish --tag="link-shortener-config"
```

## Configuration

The package comes with sensible defaults, but you can customize the configuration by publishing the config file:

```php
// config/link-shortener.php
return [
    'table'          => 'short_links',
    'token_length'   => 8,
    'token_sequence' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789',
];
```

## Usage

### Basic Usage

```php
use RSE\LinkShortener\LinkShortener;

// Create a simple short link
$shortener = new LinkShortener('https://laravel.com');
$shortLink = $shortener->save();

echo $shortLink->token; // e.g., "aBc123De"
echo $shortLink->url;   // "https://laravel.com"
echo route('shortlink', [$shortLink]); // https://www.example.com/aBc123De
```

### Advanced Usage with Fluent API

```php
use RSE\LinkShortener\LinkShortener;
use Carbon\Carbon;

$shortLink = (new LinkShortener())
    ->setUrl('https://laravel.com/docs')
    ->setMaxClicks(100)
    ->setExpiresAt(Carbon::now()->addWeek())
    ->setCustomProperty('campaign', 'summer_sale')
    ->setCustomProperty('user_id', 123)
    ->save();
```

### Using Static Method

```php
use RSE\LinkShortener\Models\ShortLink;
use Carbon\Carbon;

$shortLink = ShortLink::generateLink(
    url: 'https://example.com',
    expiresAt: Carbon::now()->addMonth(),
    maximumClicks: 50,
    metadata: ['source' => 'email', 'campaign_id' => 456]
);
```

### Locating Links

```php
use RSE\LinkShortener\LinkShortener;

$shortener = new LinkShortener();
$shortLink = $shortener->locate('aBc123De');

if ($shortLink) {
    // Redirect to the original URL
    return redirect($shortLink->url);
}
```

### Service Container Usage

The package registers a singleton in Laravel's service container:

```php
$shortLink = app('link-shortener')
    ->setUrl('https://example.com')
    ->setMaxClicks(10)
    ->save();
```

### Working with Metadata

```php
// Set individual properties
$shortener = new LinkShortener('https://example.com');
$shortener->setCustomProperty('user_id', 123);
$shortener->setCustomProperty('source', 'api');

// Set multiple properties at once
$shortener->setCustomProperties([
    'user_id'    => 123,
    'campaign'   => 'black_friday',
    'utm_source' => 'newsletter'
]);

$shortLink = $shortener->save();

// Retrieve metadata
echo $shortLink->getCustomProperty('user_id'); // 123
echo $shortLink->getCustomProperty('nested.key'); // Supports dot notation
```

### Click Tracking

```php
// Register a click
$shortLink->registerClick();

// Check click count
echo $shortLink->clicks; // Number of clicks

// Check if over limit
if ($shortLink->isOverMaximumClicks()) {
    // Handle over limit case
}
```

### Checking Link Status

```php
// Check if link is accessible (not expired and not over click limit)
if ($shortLink->isAccessible()) {
    return redirect($shortLink->url);
}

// Check specific conditions
if ($shortLink->isExpired()) {
    return response('Link has expired', 410);
}

if ($shortLink->isOverMaximumClicks()) {
    return response('Link has reached maximum clicks', 410);
}
```

## Model Relationships

The `ShortLink` model includes a polymorphic relationship for tracking the creator:

```php
use App\Models\User;
use RSE\LinkShortener\Models\ShortLink;

// In your User model
class User extends Authenticatable
{
    public function shortLinks()
    {
        return $this->morphMany(ShortLink::class, 'creator');
    }
}

// Creating a link with creator
$user = auth()->user();
$shortLink = new ShortLink([
    'url' => 'https://example.com',
]);
$shortLink->creator()->associate($user);
$shortLink->save();


// Accessing the creator
echo $shortLink->creator->name;
```

## Route Model Binding

The package supports Laravel's route model binding using the token:

```php
// In your routes file
Route::get('/{link}', function (ShortLink $link) {
    $link->registerClick();
    
    return redirect($link->url);
});

// Or Use The Provided Controller Route
Route::get('/{link}', \RSE\LinkShortener\Controllers\LinkShortenerController::class)
    ->middleware(['throttle:60,5']);
```

## Global Scopes

The package automatically applies a global scope that filters out:
- Expired links (where `expires_at` is in the past)
- Links that have reached their maximum click limit

To bypass this scope when needed:

```php
// Get all links including expired/over-limit ones
$allLinks = ShortLink::withoutGlobalScopes()->get();

// Get only expired links
$expiredLinks = ShortLink::withoutGlobalScopes()
    ->where('expires_at', '<', now())
    ->get();
```

## Testing

Run the package tests:

```bash
composer test
```

The package includes comprehensive tests covering:
- Model functionality and relationships
- Service class methods
- Global scopes behavior
- Integration workflows
- Edge cases and error conditions

## Security Considerations

- **Token Uniqueness**: The package ensures all generated tokens are unique
- **Input Validation**: Always validate URLs and metadata in your application
- **Rate Limiting**: Consider implementing rate limiting for link creation
- **Access Control**: The package doesn't include authentication - implement this in your application

## Performance Tips

- **Database Indexing**: The migration includes necessary indexes for optimal performance
- **Cleanup**: Regularly clean up expired links to maintain performance
- **Caching**: Consider caching frequently accessed short links

## Contributing

Contributions are welcome!

## Security Vulnerabilities

If you discover a security vulnerability, please send an e-mail to [security@rse.com](mailto:security@rse.com). All security vulnerabilities will be promptly addressed.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

## Support

If you find this package useful, please consider starring it on GitHub!
