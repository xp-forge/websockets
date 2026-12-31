WebSockets for the XP Framework
========================================================================

[![Build status on GitHub](https://github.com/xp-forge/websockets/workflows/Tests/badge.svg)](https://github.com/xp-forge/websockets/actions)
[![XP Framework Module](https://raw.githubusercontent.com/xp-framework/web/master/static/xp-framework-badge.png)](https://github.com/xp-framework/core)
[![BSD Licence](https://raw.githubusercontent.com/xp-framework/web/master/static/licence-bsd.png)](https://github.com/xp-framework/core/blob/master/LICENCE.md)
[![Requires PHP 7.4+](https://raw.githubusercontent.com/xp-framework/web/master/static/php-7_4plus.svg)](http://php.net/)
[![Supports PHP 8.0+](https://raw.githubusercontent.com/xp-framework/web/master/static/php-8_0plus.svg)](http://php.net/)
[![Latest Stable Version](https://poser.pugx.org/xp-forge/websockets/version.svg)](https://packagist.org/packages/xp-forge/websockets)

Example
-------

```php
use websocket\Listeners;

class Imitator extends Listeners {

  public function serve($events) {
    return [
      '/echo' => function($conn, $payload) {
        $conn->send('You said: '.$payload);
      }
    ];
  }
}
```

Run it using:

```bash
$ xp -supervise ws Imitator
@peer.ServerSocket(Resource id #138 -> tcp://0.0.0.0:8081))
Serving Imitator(dev)[] > websocket.logging.ToConsole
# ...
```

To connect to this server, use the following:

```php
use util\cmd\Console;
use websocket\WebSocket;

$s= new WebSocket('ws://localhost:8081/echo');
$s->connect();

$s->send('Hello');
Console::writeLine('<<< ', $s->receive());
```

On the JavaScript side, open the connection as follows:

```javascript
var ws = new WebSocket('ws://localhost:8081/echo');
ws.onmessage = (event) => console.log(event.data);

ws.send('Hello');  // Will log "You said: Hello" to the console
```

Origin verification
-------------------

Browsers send an `Origin` header with every WebSocket handshake. During the
handshake, this header is verified: By default, only origins from the same
domain as the host of the request are allowed, all others are rejected with
`403 Forbidden`. Requests without an `Origin` header, as sent by non-browser
clients, are allowed.

The policy can be changed via `-o`:

* `-o same-domain` — only allow origins from the same domain (default)
* `-o any` — allow any origin
* `-o example.com,app.example.org` — only allow the given domains

See also
--------

* [WebSocket chat based on Redis queues](https://gist.github.com/thekid/7f11a62e0a57d18588694f058ebcc38a)
* [OpenAI Realtime API](https://platform.openai.com/docs/guides/realtime)