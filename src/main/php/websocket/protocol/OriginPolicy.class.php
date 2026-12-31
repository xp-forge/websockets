<?php namespace websocket\protocol;

use lang\IllegalArgumentException;

/**
 * Origin policy
 *
 * Browsers send an `Origin` header with every WebSocket handshake, naming the
 * context of the page that initiates the connection. Verifying it protects
 * against cross-site WebSocket hijacking.
 *
 * @see   https://datatracker.ietf.org/doc/html/rfc6455#section-10.2
 * @test  websocket.unittest.OriginPolicyTest
 */
class OriginPolicy {
  private $allows;

  /**
   * Creates a new instance from a verification function
   *
   * @param  function(string, string): bool $allows
   */
  private function __construct($allows) {
    $this->allows= $allows;
  }

  /**
   * Verifies a given origin against the host of the request
   *
   * @param  string $origin
   * @param  string $host
   * @return bool
   */
  public function allows($origin, $host) {
    return ($this->allows)($origin, $host);
  }

  /**
   * Allows all origins
   *
   * @return self
   */
  public static function any() {
    return new self(function($origin, $host) {
      return true;
    });
  }

  /**
   * Only allows origins whose domain matches the host of the request
   *
   * @return self
   */
  public static function sameDomain() {
    return new self(function($origin, $host) {
      $domain= self::domain($origin);
      return '' !== $domain && $domain === self::domain($host);
    });
  }

  /**
   * Only allows origins whose domain is in the list of given domains
   *
   * @param  string[] $domains e.g. `["example.com", "https://app.example.org"]`
   * @return self
   */
  public static function allowing(array $domains) {
    $allowed= [];
    foreach ($domains as $domain) {
      $allowed[]= self::domain($domain);
    }

    return new self(function($origin, $host) use($allowed) {
      return in_array(self::domain($origin), $allowed, true);
    });
  }

  /**
   * Parses a command line specification: `same-domain`, `any` or a
   * comma-separated list of domains, e.g. `example.com,app.example.org`
   *
   * @param  string $spec
   * @return self
   * @throws lang.IllegalArgumentException
   */
  public static function parse($spec) {
    $spec= trim($spec);
    if ('same-domain' === $spec) {
      return self::sameDomain();
    } else if ('any' === $spec) {
      return self::any();
    }

    $domains= [];
    foreach (explode(',', $spec) as $domain) {
      $domain= trim($domain);
      if ('' !== $domain) {
        $domains[]= $domain;
      }
    }
    if (empty($domains)) {
      throw new IllegalArgumentException('Expected "same-domain", "any" or a list of domains, have '.$spec);
    }
    return self::allowing($domains);
  }

  /**
   * Extracts the domain from an origin or host
   *
   * @param  string $value e.g. "https://example.com:8080", "example.com:8080" or "[::1]:8080"
   * @return string
   */
  private static function domain($value) {
    $p= strpos($value, '://');
    $authority= false === $p ? $value : substr($value, $p + 3);
    $authority= substr($authority, 0, strcspn($authority, '/?#'));

    if ('' === $authority) return '';
    if ('[' === $authority[0]) {
      $end= strpos($authority, ']');
      return false === $end ? '' : strtolower(substr($authority, 0, $end + 1));
    }

    $p= strpos($authority, ':');
    return strtolower(false === $p ? $authority : substr($authority, 0, $p));
  }
}
