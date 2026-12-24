# VWO Feature Management and Experimentation SDK for PHP

[![Latest Stable Version](https://img.shields.io/packagist/v/vwo/vwo-fme-php-sdk.svg?style=for-the-badge)](https://packagist.org/packages/vwo/vwo-fme-php-sdk)
[![License](https://img.shields.io/github/license/wingify/vwo-fme-node-sdk?style=for-the-badge&color=blue)](http://www.apache.org/licenses/LICENSE-2.0)

[![CI](https://img.shields.io/github/actions/workflow/status/wingify/vwo-fme-php-sdk/main.yml?style=for-the-badge&logo=github)](https://github.com/wingify/vwo-fme-php-sdk/actions?query=workflow%3ACI)
[![codecov](https://img.shields.io/codecov/c/github/wingify/vwo-fme-php-sdk?token=813UYYMWGM&style=for-the-badge&logo=codecov)](https://codecov.io/gh/wingify/vwo-fme-php-sdk)

## Overview

The **VWO Feature Management and Experimentation SDK** (VWO FME Php SDK) enables php developers to integrate feature flagging and experimentation into their applications. This SDK provides full control over feature rollout, A/B testing, and event tracking, allowing teams to manage features dynamically and gain insights into user behavior.

## Requirements

- **PHP 7.0 and onwards**

## Installation

Install the latest version with

```bash
composer require vwo/vwo-fme-php-sdk
```

## Basic Usage Example

The following example demonstrates initializing the SDK with a VWO account ID and SDK key, setting a user context, checking if a feature flag is enabled, and tracking a custom event.

```php
$vwoClient = VWO::init([
  'sdkKey' => 'vwo_sdk_key',
  'accountId' => 'vwo_account_id',
]);

// set user context
$userContext = [ 'id' => 'unique_user_id'];

// returns a flag object
$getFlag = $vwoClient->getFlag('feature_key', $userContext);

// check if flag is enabled
$isFlagEnabled = $getFlag['isEnabled'];

// get variable
$variableValue = $getFlag->getVariable('variable_key', 'default-value');

// track event
$trackRes = $vwoClient->trackEvent('event_name', $userContext);

// set Attribute
$attributes = [
  'attribute_key' => 'attribute_value'
];
$setAttribute = $vwoClient->setAttribute($attributes, $userContext);
```

## Advanced Configuration Options

To customize the SDK further, additional parameters can be passed to the `init()` API. Here's a table describing each option:

| **Parameter**                | **Description**                                                                                                                                             | **Required** | **Type**  | **Example**                     |
| ---------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------ | --------- | ------------------------------- |
| `sdkKey`                     | SDK key corresponding to the specific environment to initialize the VWO SDK Client. You can get this key from VWO Application.                              | Yes          | string    | `'32-alpha-numeric-sdk-key'`    |
| `accountId`                  | VWO Account ID for authentication.                                                                                                                          | Yes          | string    | `'123456'`                      |                       |
| `gatewayService`             | An object representing configuration for integrating VWO Gateway Service.                                                                                   | No           | array     | see [Gateway](#gateway) section |
| `proxy`                    | An object representing configuration for routing all SDK network requests through a custom proxy server.                                                                                   | No           | array     | See [Proxy](#proxy) section |
| `storage`                    | Custom storage connector for persisting user decisions and campaign data.                                                                                   | No           | array     | See [Storage](#storage) section |
| `logger`                     | Toggle log levels for more insights or for debugging purposes. You can also customize your own transport in order to have better control over log messages. | No           | array     | See [Logger](#logger) section   |
| `integrations`         | Callback function for integrating with third-party analytics services.                                              | No           | object      | See [Integrations](#integrations) section |
| `onStatus`                   | Callback for SDK start updates. Each update is a status name such as `SDK_INITIALIZED`. See [SDK Status](#sdk-status).                                                       | No           | callable  | `function ($status) { ... }`    |

Refer to the [official VWO documentation](https://developers.vwo.com/v2/docs/fme-php-install) for additional parameter details.

### SDK Status

Pass `onStatus` to `VWO::init()` to hear when the SDK starts. You get `SDK_INITIALIZING`, then `SDK_INITIALIZED` if ready, or `SDK_INIT_FAILED` if start failed. If start failed because settings could not be fetched or failed schema validation, `init()` still returns the client. Missing `sdkKey` / `accountId` still returns `null`, and `onStatus` still receives `SDK_INIT_FAILED`. If `onStatus` throws, init still continues.

Call `$client->getStatus()` any time to read the current status. After a good start it stays `SDK_INITIALIZED`. Each `init()` creates an independent client with its own status.

```php
use vwo\VWO;
use vwo\Enums\SdkStatusCodeEnum;

$vwoClient = VWO::init([
  'sdkKey' => 'vwo_sdk_key',
  'accountId' => 'vwo_account_id',
  'onStatus' => function ($status) {
    echo $status . PHP_EOL;
    // SDK_INITIALIZING, SDK_INITIALIZED, SDK_INIT_FAILED
  },
]);

if ($vwoClient) {
  $status = $vwoClient->getStatus();
  if ($status === SdkStatusCodeEnum::SDK_INITIALIZED) {
    // client is ready
  }
}
```

### User Context

The `context` array uniquely identifies users and is crucial for consistent feature rollouts. A typical `context` includes an `id` for identifying the user. It can also include other attributes that can be used for targeting and segmentation, such as `customVariables`, `customAttributes`, `userAgent` and `ipAddress`.

`customAttributes` are matched by the `custom_attribute` operator in campaign, feature, and holdout segments, with the same operators as custom variables. When campaign pre-segmentation passes, the campaign has no segment, or the user is forced to a variation, every pair is included on the variation-shown event so VWO reports can be segmented on those values. Holdout impressions include every custom attribute for both in holdout and not in holdout, because both counts appear in reports. Impact analysis impressions include every custom attribute for both Flag On and Flag Off, because both groups are counted. If the same key is also in `customVariables`, the custom variable value is sent.

#### Parameters Table

The following table explains all the parameters in the `context` array:

| **Parameter**      | **Description**                                                            | **Required** | **Type** | **Example**                       |
| ------------------ | -------------------------------------------------------------------------- | ------------ | -------- | --------------------------------- |
| `id`               | Unique identifier for the user.                                            | Yes          | string   | `'unique_user_id'`                |
| `customVariables`  | Custom variables for targeting.                                            | No           | array    | `['age' => 25, 'location' => 'US']` |
| `customAttributes` | Custom attributes for targeting. See [User Context](#user-context).        | No           | array    | `['plan' => 'gold']`              |
| `userAgent`        | User agent string for identifying the user's browser and operating system. | No           | string   | `'Mozilla/5.0 ... Safari/537.36'` |
| `ipAddress`        | IP address of the user.                                                    | No           | string   | `'1.1.1.1'`                       |
| `bucketingSeed`    | Custom seed for bucketing logic instead of user ID.                        | No           | string   | `'custom_seed_value'`             |

#### Example

```php
$userContext = [
  'id' => 'unique_user_id',
  'customVariables' => ['age' => 25, 'location' => 'US'],
  'customAttributes' => ['plan' => 'gold'],
  'userAgent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
  'ipAddress' => '1.1.1.1',
  'bucketingSeed' => 'custom_seed_value', // Optional: overrides userId for bucketing
];
```

### Basic Feature Flagging

Feature Flags serve as the foundation for all testing, personalization, and rollout rules within FME.
To implement a feature flag, first use the `getFlag` API to retrieve the flag configuration.
The `getFlag` API provides a simple way to check if a feature is enabled for a specific user and access its variables. It returns a feature flag object that contains methods for checking the feature's status and retrieving any associated variables.

| Parameter    | Description                                                      | Required | Type   | Example                     |
| ------------ | ---------------------------------------------------------------- | -------- | ------ | --------------------------- |
| `featureKey` | Unique identifier of the feature flag                            | Yes      | string | `'new_checkout'`            |
| `context`    | Array containing user identification and contextual information  | Yes      | array  | `['id' => 'user_123']`      |

Example usage:

```php
$featureFlag = $vwoClient->getFlag('feature_key', $userContext);
$isEnabled = $featureFlag->isEnabled();

if ($isEnabled) {
  echo 'Feature is enabled!';

  // Get and use feature variable with type safety
  $variableValue = $featureFlag->getVariable('feature_variable', 'default_value');
  echo 'Variable value:', $variableValue;
} else {
  echo 'Feature is not enabled!';
}
```

### Custom Event Tracking

Feature flags can be enhanced with connected metrics to track key performance indicators (KPIs) for your features. These metrics help measure the effectiveness of your testing rules by comparing control versus variation performance, and evaluate the impact of personalization and rollout campaigns. Use the `trackEvent` API to track custom events like conversions, user interactions, and other important metrics:

| Parameter         | Description                                                            | Required | Type   | Example                     |
| ----------------- | ---------------------------------------------------------------------- | -------- | ------ | --------------------------- |
| `eventName`       | Name of the event you want to track                                    | Yes      | string | `'purchase_completed'`      |
| `context`         | Array containing user identification and contextual information        | Yes      | array  | `['id' => 'user_123']`      |
| `eventProperties` | Additional properties/metadata associated with the event               | No       | array  | `['amount' => 49.99]`       |

Example usage:

```php
$vwoClient->trackEvent('event_name', $userContext, $eventProperties);
```

See [Tracking Conversions](https://developers.vwo.com/v2/docs/fme-php-metrics#usage) documentation for more information.

### Pushing Attributes

User attributes provide rich contextual information about users, enabling powerful personalization. The `setAttribute` method provides a simple way to associate these attributes with users in VWO for advanced segmentation. Here's what you need to know about the method parameters:

| Parameter        | Description                                                            | Required | Type                | Example                     |
| ---------------- | ---------------------------------------------------------------------- | -------- | ------------------- | --------------------------- |
| `attributeKey`   | The unique identifier/name of the attribute you want to set            | Yes      | string             | `'plan_type'`               |
| `attributeValue` | The value to be assigned to the attribute                              | Yes      | string/int/boolean | `'premium'`, `25`, `true`   |
| `context`        | Array containing user identification and contextual information        | Yes      | array              | `['id' => 'user_123']`      |

Example usage:

```php
$vwoClient->setAttribute('attribute_name', 'attribute_value', $userContext);
```

Or

```php
$attributes = [
  'attribute_name' => 'attribute_value'
];
$vwoClient->setAttribute($attributes, $userContext);
```

See [Pushing Attributes](https://developers.vwo.com/v2/docs/fme-php-attributes#usage) documentation for additional information.

### Generating UUID

The `getUUID` method allows you to generate a UUID that gets stored on VWO by providing a `userId` and `accountId`. This UUID is generated using a deterministic algorithm based on the user and account identifiers, ensuring consistent UUID generation for the same user-account combination.

| **Parameter** | **Description**                    | **Required** | **Type** | **Example**  |
| ------------- | ---------------------------------- | ------------ | -------- | ------------ |
| `userId`      | The unique identifier for the user | Yes          | String   | `'user-123'` |
| `accountId`   | The account ID                     | Yes          | String   | `'123456'`   |

#### Return Value

Returns a UUID string formatted without dashes and in uppercase (e.g., `'CC25A368ADA0542699EAD62489811105'`).

#### Example Usage

```php
use vwo\VWO;

// Generate UUID for a user
$userId = 'user-123';
$accountId = '123456';
$uuid = VWO::getUUID($userId, $accountId);

echo 'Generated UUID:', $uuid;
// Output: Generated UUID: CC25A368ADA0542699EAD62489811105
```

### Custom Bucketing Seed

By default, the SDK uses the user's `id` to determine which variation or feature a user is bucketed into. The `bucketingSeed` parameter lets you override this behavior by providing a custom string for bucketing calculations.

This is useful when you want to:

- Ensure consistent bucketing across different user identifiers or SDKs
- Group different users into the same bucket by using a shared seed

```php
// Two different users bucketed the same way using a shared seed
$context1 = ['id' => 'user_1', 'bucketingSeed' => 'shared_seed'];
$context2 = ['id' => 'user_2', 'bucketingSeed' => 'shared_seed'];

// Both will receive the same variation
$flag1 = $vwoClient->getFlag('feature_key', $context1);
$flag2 = $vwoClient->getFlag('feature_key', $context2);
```

### Polling Interval Adjustment

The `pollInterval` is an optional parameter that allows the SDK to automatically fetch and update settings from the VWO server at specified intervals. Setting this parameter ensures your application always uses the latest configuration.

```php
$vwoClient = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'accountId' => '123456',
  'pollInterval' => 60000,
]);
```

### Gateway

The VWO FME Gateway Service is an optional but powerful component that enhances VWO's Feature Management and Experimentation (FME) SDKs. It acts as a critical intermediary for pre-segmentation capabilities based on user location and user agent (UA). By deploying this service within your infrastructure, you benefit from minimal latency and strengthened security for all FME operations.

#### Why Use a Gateway?

The Gateway Service is required in the following scenarios:

- When using pre-segmentation features based on user location or user agent.
- For applications requiring advanced targeting capabilities.
- It's mandatory when using any thin-client SDK (e.g., Go).

#### How to Use the Gateway

The gateway can be customized by passing the `gatewayService` parameter in the `init` configuration.

```php
$vwoClient = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'accountId' => '123456',
  'gatewayService' => [
    'url' => 'https://custom.gateway.com',
  ],
]);
```

Refer to the [Gateway Documentation](https://developers.vwo.com/v2/docs/gateway-service) for further details.

### Proxy

The `proxy` parameter allows you to redirect all SDK network calls through a custom proxy URL. This feature enables you to route all SDK network requests (settings, tracking, etc.) through your own proxy server, providing better control over network traffic and security.

```php
$vwoClient = VWO::init([
    'sdkKey' => '32-alpha-numeric-sdk-key',
    'accountId' => 123456,
    'proxy' => [
        'url' => 'http://custom.proxy.com',
        'isUrlNotSecure' => false // by default, it should be false
    ],
]);
```

The `proxy` object accepts the following parameters:

| **Parameter**         | **Description**                                                                 | **Required** | **Type** | **Example**                     |
| --------------------- | ------------------------------------------------------------------------------- | ------------ | -------- | ------------------------------- |
| `url`                 | The proxy server URL to route all SDK network requests through                 | Yes          | string   | `'http://localhost:8000'`      |
| `isUrlNotSecure` | Set to `true` if the proxy URL uses HTTP (not HTTPS). Defaults to `false` (HTTPS) | No           | boolean  | `true`                          |

### Synchronous network calls

Synchronous network calls differ from the default (asynchronous or fire-and-forget) tracking behavior by waiting for the tracking request to return a response from the VWO server before proceeding with the rest of your application code. By default, the SDK sends tracking network calls in a way that does not block your application, providing maximum throughput and lowest latency for user actions.

**Why is it so?**
- The default asynchronous approach ensures minimal impact on user experience or application response times. Tracking calls are dispatched without waiting for a server response.
- With synchronous calls enabled (`shouldWaitForTrackingCalls => true`), your code will block and wait for the network call to complete, allowing you to detect network errors, retry, and ensure delivery before execution continues.

**When should you use synchronous calls?**
- Use synchronous tracking when tracking data integrity or acknowledgment is critical before user flow continues (e.g., checkout flows, conversion confirmations, or compliance events).
- It is recommended when you need to guarantee that server-side events are delivered, and are willing to trade a slight increase in user-facing latency for this assurance.



You can opt-in to perform network calls synchronously by passing an init parameter.

```php
$vwoClient = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'accountId' => '123456',
  'shouldWaitForTrackingCalls' => true,
]);
```

Notes:
- In PHP, the default transport for tracking is a non-blocking socket-based call (fire-and-forget).
- When you enable `shouldWaitForTrackingCalls`, the SDK switches to a blocking cURL-based call so your code waits for the response.
- For synchronous (cURL) calls, retry is enabled by default. You can override via `retryConfig` in init:

```php
$vwoClient = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'accountId' => '123456',
  'shouldWaitForTrackingCalls' => true,
  'retryConfig' => [
    'shouldRetry' => true,        // default: true
    'maxRetries' => 3,            // default: 3
    'initialDelay' => 2,          // seconds; default: 2
    'backoffMultiplier' => 2,     // delays: 2s, 4s, 8s; default: 2
  ],
]);
```

If you want synchronous calls but without retries, set `shouldRetry` to `false`:

```php
$vwoClient = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'accountId' => '123456',
  'shouldWaitForTrackingCalls' => true,
  'retryConfig' => [
    'shouldRetry' => false,
  ],
]);
```

### Storage

The SDK operates in a stateless mode by default, meaning each `getFlag` call triggers a fresh evaluation of the flag against the current user context.

To optimize performance and maintain consistency, you can implement a custom storage mechanism by passing a `storage` parameter during initialization. This allows you to persist feature flag decisions in your preferred database system (like Redis, MongoDB, or any other data store).

Key benefits of implementing storage:

- Improved performance by caching decisions
- Consistent user experience across sessions
- Reduced load on your application

The storage mechanism ensures that once a decision is made for a user, it remains consistent even if campaign settings are modified in the VWO Application. This is particularly useful for maintaining a stable user experience during A/B tests and feature rollouts.

```php
class StorageConnector {
   private $map = [];


   public function get($featureKey, $userId) {
    $key = $featureKey . '_' . $userId;
    return isset($this->map[$key]) ? $this->map[$key] : null;
   }


   public function set($data) {
    $key = $data['featureKey'] . '_' . $data['user'];
    // Implement your storage logic here to store the data in your preferred database system using $key
   }
}

// Initialize the StorageConnector
$storageConnector = new StorageConnector();

$vwoClient = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'accountId' => '123456',
  'storage' => $storageConnector,
]);
```

### Logger

VWO by default logs all `ERROR` level messages to your server console.
To gain more control over VWO's logging behaviour, you can use the `logger` parameter in the `init` configuration.

| **Parameter** | **Description**                        | **Required** | **Type** | **Example**           |
| ------------- | -------------------------------------- | ------------ | -------- | --------------------- |
| `level`       | Log level to control verbosity of logs | Yes          | string   | `'DEBUG'`             |
| `prefix`      | Custom prefix for log messages         | No           | string   | `'CUSTOM LOG PREFIX'` |
| `isAnsiColorEnabled` | Enable ANSI color codes for log levels in terminal output | No | boolean | `true` |
| `transport`   | Custom logger implementation           | No           | array    | See example below     |

#### Example 1: Set log level to control verbosity of logs

```php
$vwoClient1 = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'accountId' => '123456',
  'logger' => [
    'level' => 'DEBUG',
  ],
]);
```

#### Example 2: Add custom prefix to log messages for easier identification

```php
$vwoClient2 = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'accountId' => '123456',
  'logger' => [
    'level' => 'DEBUG',
    'prefix' => 'CUSTOM LOG PREFIX',
  ],
]);
```

#### Example 3: Enable ANSI color codes for colored log levels in terminal

```php
$vwoClient3 = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'accountId' => '123456',
  'logger' => [
    'level' => 'DEBUG',
    'isAnsiColorEnabled' => true, // Enable colored log levels (TRACE, DEBUG, INFO, WARN, ERROR)
  ],
]);
```

Note: ANSI color codes are only applied when `isAnsiColorEnabled` is explicitly set to `true`. This prevents unwanted color codes in log files or non-terminal outputs. When disabled or not set, log levels are displayed as plain text.

#### Example 4: Implement custom transport to handle logs your way

The `transport` parameter allows you to implement custom logging behavior by providing your own logging functions. You can define handlers for different log levels (`debug`, `info`, `warn`, `error`, `trace`) to process log messages according to your needs.

For example, you could:

- Send logs to a third-party logging service
- Write logs to a file
- Format log messages differently
- Filter or transform log messages
- Route different log levels to different destinations

The transport object should implement handlers for the log levels you want to customize. Each handler receives the log message as a parameter.

For single transport you can use the `transport` parameter. For example:
```php
$vwoClient4 = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'logger' => [
    'transport' => [
        'level' => 'DEBUG',
        'logHandler' => function($msg, $level){
          echo "$msg $level";
        }
    ],
  ]
]);
```

For multiple transports you can use the `transports` parameter. For example:
```php
$vwoClient5 = VWO::init([
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'logger' => [
    'transports' => [
        [
            'level' => 'DEBUG',
            'logHandler' => function($msg, $level){
              echo "$msg $level";
            }
        ],
        [
            'level' => 'INFO',
            'logHandler' => function($msg, $level){
              echo "$msg $level";
            }
        ]
    ]
  ]
]);
```

### Integrations
VWO FME SDKs provide seamless integration with third-party tools like analytics platforms, monitoring services, customer data platforms (CDPs), and messaging systems. This is achieved through a simple yet powerful callback mechanism that receives VWO-specific properties and can forward them to any third-party tool of your choice.

```php
function callback($properties) {
    // properties will contain all the required VWO specific information
    echo json_encode($properties);
}

$options = [
    'sdkKey' => '32-alpha-numeric-sdk-key', // SDK Key
    'accountId' => '12345', // VWO Account ID
    'integrations' => [
        'callback' => 'callback'
    ]
];

$vwoClient = VWO::init($options);
```

### User Aliasing

User aliasing lets you associate an existing user ID with an alternate ID (alias) so future evaluations and tracking use a unified identity across systems.

Requirements:

- Gateway must be configured
- Aliasing must be enabled during initialization: `isAliasingEnabled: true`

Initialization example:

```php
$vwoClient = VWO::init([
  'accountId' => '123456',
  'sdkKey' => '32-alpha-numeric-sdk-key',
  'isAliasingEnabled' => true,
  'gatewayService' => [ 'url' => 'https://custom.gateway.com' ],
]);
```

Usage examples:

```php
// Using context array
$success1 = $vwoClient->setAlias(['id' => 'user-123'], 'alias-abc');

// Using direct userId
$success2 = $vwoClient->setAlias('user-123', 'alias-abc');
```

Behavior and validations:

- Returns `true` on success, `false` otherwise
- Requires aliasing to be enabled and gateway configured
- `aliasId` must be a non-empty string (not an array); it is trimmed before use
- When passing context, `context['id']` must be a non-empty string (not an array); it is trimmed before use
- `userId` and `aliasId` cannot be the same

### Version History

The version history tracks changes, improvements, and bug fixes in each version. For a full history, see the [CHANGELOG.md](https://github.com/wingify/vwo-fme-php-sdk/blob/master/CHANGELOG.md).

## Development and Testing

1. Set development environment

```bash
composer run-script start
```

2. Run test cases

```bash
composer run-script test
```

### Contributing

Please go through our [contributing guidelines](https://github.com/wingify/vwo-fme-php-sdk/blob/master/CONTRIBUTING.md)

### Code of Conduct

[Code of Conduct](https://github.com/wingify/vwo-fme-php-sdk/blob/master/CODE_OF_CONDUCT.md)

### License

[Apache License, Version 2.0](https://github.com/wingify/vwo-fme-php-sdk/blob/master/LICENSE)

Copyright 2024-2026 Wingify Software Pvt. Ltd.