/*
 * Loaded with `node --require` in front of the Playground CLI: servers that would listen on every
 * network interface (the CLI has no host option) listen on 127.0.0.1 only. The local WordPress has
 * a known admin password and the theme and plugin folders mounted writable, so nobody else on the
 * network (e.g. a café Wi-Fi) may reach it.
 */
'use strict';
const net = require('node:net');
// The CLI talks to its own servers via "localhost": make that 127.0.0.1, not ::1 (where nothing listens now).
require('node:dns').setDefaultResultOrder('ipv4first');

const LOCAL = '127.0.0.1';
const listen = net.Server.prototype.listen;

net.Server.prototype.listen = function (...args) {
  const first = args[0];
  if (args.length === 0 || typeof first === 'function') {
    args.unshift({ port: 0, host: LOCAL });
  } else if (typeof first === 'number' || (typeof first === 'string' && /^\d+$/.test(first))) {
    if (typeof args[1] !== 'string') args.splice(1, 0, LOCAL); // listen(port[, backlog][, cb]) → listen(port, host, …)
  } else if (first && typeof first === 'object' && !(first instanceof net.Server) && first.path === undefined && first.fd === undefined && !first.host) {
    args[0] = { ...first, host: LOCAL };
  }
  return listen.apply(this, args);
};

/*
 * A web page open in this computer's browser could still reach it by pointing its own domain at
 * 127.0.0.1 (DNS rebinding). Such requests carry that domain as Host: answer only to local names.
 */
const http = require('node:http');
const emit = http.Server.prototype.emit;
const LOCAL_HOSTS = new Set(['127.0.0.1', 'localhost', '[::1]']);

http.Server.prototype.emit = function (event, req, res) {
  if (event === 'request' && req && req.headers && res) {
    const host = String(req.headers.host || '').toLowerCase().replace(/:\d+$/, '');
    if (!LOCAL_HOSTS.has(host)) {
      res.writeHead(421, { 'content-type': 'text/plain; charset=utf-8' });
      res.end('Only for this computer: open http://127.0.0.1:<port>/ instead.\n');
      return true;
    }
  }
  return emit.apply(this, arguments);
};
