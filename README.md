# Gifty PHP SDK
[![Latest Stable Version](https://poser.pugx.org/gifty/gifty-php/v)](https://packagist.org/packages/gifty/gifty-php)
[![CI](https://github.com/giftyhq/gifty-php/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/giftyhq/gifty-php/actions/workflows/ci.yml)
[![License](https://poser.pugx.org/gifty/gifty-php/license)](https://packagist.org/packages/gifty/gifty-php)

PHP library for interacting with the Gifty API. This SDK is using the public [Gifty API](https://docs.gifty.nl/api) and enables you to:
- Accept gift cards in your webshop
- Redeem and issue gift cards in your POS-system
- Retrieve gift card packages
- Retrieve store locations

## Requirements
- PHP 8.1 and later
- The `curl` and `json` PHP extensions
- A valid API key, which can be [generated](https://dashboard.gifty.nl/settings/company/developers) in your Gifty dashboard

## Installation
The SDK is published on Packagist and can be installed using Composer.

```bash
composer require gifty/gifty-php
```

## Getting Started
Before starting, it is recommended to read the documentation of the underlying [Gifty API](https://docs.gifty.nl/api) where all possible options to include are described.

Initializing the client and performing an API call is done as follows.

```php
$gifty = new \Gifty\Client\GiftyClient('eyJ0eXAi....');
$giftCard = $gifty->giftCards->get('ABCDABCDABCDABCD');
```

You can also pass additional headers to the client.

```php
$gifty = new \Gifty\Client\GiftyClient('eyJ0eXAi....', ['api_headers' => [
  'Accept-Language' => 'en',
  'X-Gifty-Location' => 'lc_123456789'
]]);
$giftCard = $gifty->giftCards->get('ABCDABCDABCDABCD');
```

Use `validateApiKey()` to check the API key, for example when setting up an integration. It also returns `false` if the API can't be reached.

```php
$isValid = $gifty->validateApiKey();
```

### Retrieve Locations

```php
$locations = $gifty->locations->all();
```

### Retrieve Packages

```php
$packages = $gifty->packages->all();
```

### Retrieve a Package

```php
$package = $gifty->packages->get('gp_ABCDABCD');
```

### Retrieve a Gift Card

```php
$giftCard = $gifty->giftCards->get('ABCDABCDABCDABCD');
```

### Issue a Gift Card
All amounts are integers in cents.

```php
$transaction = $gifty->giftCards->issue(
  'ABCDABCDABCDABCD',
  [
    'amount' => 1250, // €12.50 in cents
    'currency' => 'EUR',
    'promotional' => false
  ]
);
```

### Redeem a Gift Card

```php
$transaction = $gifty->giftCards->redeem(
  'ABCDABCDABCDABCD',
  [
    'amount' => 1250,
    'currency' => 'EUR',
    'capture' => false
  ]
);
```

### Extend a Gift Card

```php
$transaction = $gifty->giftCards->extend(
  'ABCDABCDABCDABCD',
  [
    'expires_at' => '2027-09-15T12:42:42+00:00'
  ]
);
```

### Retrieve all Transactions

```php
$transactions = $gifty->transactions->all(['limit' => 5]);
```

### Retrieve all Transactions filtered by gift card ID

```php
$transactions = $gifty->transactions->all(['giftcard' => 'gc_123456789']);
```

### Retrieve a Transaction

```php
$transaction = $gifty->transactions->get('tr_BV94pGgqRvgobxvrLX28jEl0');
```

### Capture a Transaction

```php
$transaction = $gifty->transactions->capture('tr_BV94pGgqRvgobxvrLX28jEl0');
```

### Release a Transaction

```php
$transaction = $gifty->transactions->release('tr_BV94pGgqRvgobxvrLX28jEl0');
```

### Refund a Transaction

```php
$transaction = $gifty->transactions->refund(
  'tr_BV94pGgqRvgobxvrLX28jEl0',
  [
    'amount' => 1250, // €12.50 in cents
    'currency' => 'EUR',
    'reason' => 'CUSTOMER_REQUEST',
    'reason_description' => 'Customer returned one item from the order'
  ]
);
```

- `amount` is required for a partial refund. If omitted, the full remaining amount is refunded.
- `currency` is required when `amount` is provided.
- `reason` is required and must be `CUSTOMER_REQUEST`, `OPERATOR_ERROR`, `BOOKING_CANCELLED`, `SYSTEM_ERROR` or `OTHER`.

See the [API documentation](https://docs.gifty.nl/en/api#post-refund-transaction) for all details.

`$transaction->isRefundable()` is only an initial check, for example to decide whether to show a refund button. The API can still reject the refund, so always handle the `ApiException`.

## Error Handling
All errors related to an API request extend `ApiException`, in the `Gifty\Client\Exceptions` namespace.

| Exception | Thrown when |
| --- | --- |
| `ApiException` | The API returned an error or an unexpected response. `getCode()` contains the HTTP status code. |
| `ConnectionException` | No complete response was received, for example after a timeout. `getCode()` contains the cURL error number. |
| `InvalidIdentifierException` | An identifier is empty or invalid. The request was not sent. |
| `MissingParameterException` | The API response doesn't contain a required identifier. |

Catch the `ConnectionException` first, because it is an `ApiException` as well.

```php
use Gifty\Client\Exceptions\ApiException;
use Gifty\Client\Exceptions\ConnectionException;

try {
  $giftCard = $gifty->giftCards->get('ABCDABCDABCDABCD');
} catch (ConnectionException $e) {
  // The API couldn't be reached or didn't respond in time.
} catch (ApiException $e) {
  // The API returned an error, for example 404 if the gift card doesn't exist.
}
```

### Retrying
Requests that retrieve data can always be retried. Only retry other requests with the same [idempotency key](#idempotency), within 24 hours:

- After a `ConnectionException`, as it is unknown whether the request was processed.
- After an `ApiException` with code `408`, `429` or `5xx`. Wait before retrying, especially after a `429`.

Don't retry other errors without resolving the cause first.

## Request Options
Every API method accepts an optional `RequestOptions` object as its last argument. It only applies to that single request, so there is no need to create a new client.

### Idempotency
Pass an idempotency key to safely retry a request. If a request with the same key was already processed in the past 24 hours, the API returns the original response without performing the operation again.

Use a unique key per operation, such as a UUID v4, and store it *before* performing the request. The SDK does not generate keys or retry requests for you.

```php
use Gifty\Client\Exceptions\ConnectionException;
use Gifty\Client\RequestOptions;

$requestOptions = new RequestOptions(idempotencyKey: $storedKey);

try {
  $transaction = $gifty->giftCards->redeem(
    'ABCDABCDABCDABCD',
    [
      'amount' => 1250,
      'currency' => 'EUR'
    ],
    $requestOptions
  );
} catch (ConnectionException $e) {
  // No complete response was received, so it is unknown whether the gift card was redeemed.
  // Retry later using the same idempotency key and the same parameters.
}
```

- A key must be between 1 and 128 characters and can only contain letters, digits, hyphens and underscores.
- Never reuse a key for another operation or with other parameters. You could receive the original response, while the new operation is not performed.
- The API ignores the key when releasing a transaction. If a release succeeded but its response was lost, retrying results in an `ApiException`. Retrieve the transaction to check its status.

### Headers
Headers passed to a request take precedence over the `api_headers` of the client. They can be used with or without an idempotency key.

```php
use Gifty\Client\RequestOptions;

$giftCard = $gifty->giftCards->get(
  'ABCDABCDABCDABCD',
  new RequestOptions(headers: ['Accept-Language' => 'nl'])
);

$transaction = $gifty->giftCards->issue(
  'ABCDABCDABCDABCD',
  [
    'amount' => 1250,
    'currency' => 'EUR'
  ],
  new RequestOptions(
    idempotencyKey: $storedKey,
    headers: ['X-Gifty-Location' => 'lc_123456789']
  )
);
```

### Custom HTTP clients
A custom HTTP client implements `Gifty\Client\HttpClient\GiftyHttpClientInterface`. To use request options, it must also implement `Gifty\Client\HttpClient\SupportsRequestHeaders`. Otherwise a `LogicException` is thrown when a request has an idempotency key or headers.

## Development
Clone the Git repository, so you have a local working copy.

```bash
git clone https://github.com/giftyhq/gifty-php
```

Install required development dependencies using Composer.

```bash
composer install
```

Run and create PHPUnit tests for your modifications.

```bash
composer test
```

Make sure you follow the PSR-12 coding standards.

```bash
composer phpstan
```

```bash
composer phpcs
```
