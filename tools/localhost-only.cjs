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
