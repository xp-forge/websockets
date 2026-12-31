<?php namespace websocket\unittest;

use lang\IllegalArgumentException;
use test\{Assert, Expect, Test, Values};
use websocket\protocol\OriginPolicy;

class OriginPolicyTest {

  #[Test]
  public function can_create() {
    OriginPolicy::sameDomain();
  }

  #[Test, Values([
    ['http://example.com', 'example.com'],
    ['https://example.com', 'example.com:8081'],
    ['http://example.com:8080', 'example.com:8080'],
    ['example.com', 'example.com'],
    ['HTTP://EXAMPLE.COM', 'example.com'],
    ['http://[::1]:8080', '[::1]:8081'],
  ])]
  public function same_domain_allows($origin, $host) {
    Assert::true(OriginPolicy::sameDomain()->allows($origin, $host));
  }

  #[Test, Values([
    ['http://evil.example', 'example.com'],
    ['http://sub.example.com', 'example.com'],
    ['http://example.com.evil.example', 'example.com'],
    ['null', 'example.com'],
    ['', 'example.com'],
  ])]
  public function same_domain_denies($origin, $host) {
    Assert::false(OriginPolicy::sameDomain()->allows($origin, $host));
  }

  #[Test, Values(['http://example.com', 'https://evil.example:8443', 'null', ''])]
  public function any_allows($origin) {
    Assert::true(OriginPolicy::any()->allows($origin, 'example.com'));
  }

  #[Test, Values(['http://app.example.com', 'https://app.example.com:8443', 'app.example.com'])]
  public function allowing_domains($origin) {
    $policy= OriginPolicy::allowing(['example.com', 'https://app.example.com']);
    Assert::true($policy->allows($origin, 'localhost'));
  }

  #[Test]
  public function allowing_denies_other_domains() {
    Assert::false(OriginPolicy::allowing(['example.com'])->allows('http://evil.example', 'localhost'));
  }

  #[Test, Values([
    ['same-domain', 'http://example.com', 'example.com', true],
    ['same-domain', 'http://evil.example', 'example.com', false],
    ['any', 'http://evil.example', 'example.com', true],
    ['example.com,app.example.org', 'http://app.example.org', 'localhost', true],
    ['example.com, app.example.org', 'http://evil.example', 'localhost', false],
  ])]
  public function parse($spec, $origin, $host, $expected) {
    Assert::equals($expected, OriginPolicy::parse($spec)->allows($origin, $host));
  }

  #[Test, Expect(IllegalArgumentException::class)]
  public function parse_empty() {
    OriginPolicy::parse('');
  }

  #[Test, Expect(IllegalArgumentException::class)]
  public function parse_only_commas() {
    OriginPolicy::parse(' , ');
  }
}
