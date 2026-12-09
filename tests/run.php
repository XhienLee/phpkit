<?php
// Run with: php tests/run.php
declare(strict_types=1);
require __DIR__ . '/../kit.php';
$p = $f = 0;
function check(string $n, bool $ok): void { global $p, $f; $ok ? $p++ : $f++; echo ($ok ? 'PASS ' : 'FAIL ') . $n . "\n"; }
function env(array $e): void { foreach (['KIT_TRUSTED_PROXY', 'KIT_FORWARDED_HEADER'] as $k) putenv($k); foreach ($e as $k => $v) putenv("$k=$v"); }
function req(array $s): void { foreach (['REMOTE_ADDR', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED_PROTO', 'HTTPS', 'HTTP_CF_CONNECTING_IP'] as $k) unset($_SERVER[$k]); $_SERVER = array_merge($_SERVER, $s); }

check('cidr: v4 inside and outside', kit_in_cidr('10.1.2.3', '10.0.0.0/8') && !kit_in_cidr('11.0.0.1', '10.0.0.0/8') && kit_in_cidr('1.2.3.4', '1.2.3.4'));
check('cidr: odd prefix lengths', kit_in_cidr('192.168.1.129', '192.168.1.128/25') && !kit_in_cidr('192.168.1.127', '192.168.1.128/25'));
check('cidr: v6 and no mixing of families', kit_in_cidr('2001:db8::5', '2001:db8::/32') && !kit_in_cidr('2001:db9::5', '2001:db8::/32') && !kit_in_cidr('10.0.0.1', '::/0') && !kit_in_cidr('nope', '10.0.0.0/8'));

env([]); req(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_FOR' => '8.8.8.8']);
check('ip: with no trusted proxy a forwarding header is ignored (cannot be faked)', kit_client_ip() === '203.0.113.9');
env(['KIT_TRUSTED_PROXY' => '10.0.0.0/8']); req(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_FOR' => '8.8.8.8']);
check('ip: a header from an untrusted sender is ignored', kit_client_ip() === '203.0.113.9');
req(['REMOTE_ADDR' => '10.0.0.2', 'HTTP_X_FORWARDED_FOR' => '8.8.8.8']);
check('ip: a trusted proxy passes the visitor through', kit_client_ip() === '8.8.8.8');
req(['REMOTE_ADDR' => '10.0.0.2', 'HTTP_X_FORWARDED_FOR' => '6.6.6.6, 8.8.8.8, 10.0.0.9']);
check('ip: the visitor is the nearest address that is not a proxy (spoofed left side ignored)', kit_client_ip() === '8.8.8.8');
req(['REMOTE_ADDR' => '10.0.0.2', 'HTTP_X_FORWARDED_FOR' => 'garbage']);
check('ip: a malformed header falls back to the proxy address', kit_client_ip() === '10.0.0.2');
req(['REMOTE_ADDR' => '10.0.0.2']);
check('ip: no header falls back to the proxy address', kit_client_ip() === '10.0.0.2');
env(['KIT_TRUSTED_PROXY' => '10.0.0.0/8', 'KIT_FORWARDED_HEADER' => 'CF-Connecting-IP']); req(['REMOTE_ADDR' => '10.0.0.2', 'HTTP_CF_CONNECTING_IP' => '9.9.9.9']);
check('ip: the header name can be changed', kit_client_ip() === '9.9.9.9');
req(['REMOTE_ADDR' => 'not an ip']);
check('ip: a broken address never crashes', kit_client_ip() === '0.0.0.0');

env([]); req(['REMOTE_ADDR' => '1.2.3.4', 'HTTP_X_FORWARDED_PROTO' => 'https']);
check('https: a forwarded proto is ignored without a trusted proxy', !kit_is_https());
env(['KIT_TRUSTED_PROXY' => '1.2.3.4']);
check('https: believed from a trusted proxy', kit_is_https());
env([]); req(['REMOTE_ADDR' => '1.2.3.4', 'HTTPS' => 'on']);
check('https: direct https works, "off" does not', kit_is_https() && (($_SERVER['HTTPS'] = 'off') && !kit_is_https()));

check('net: ipv4 is the address, ipv6 is the /64 however it is written', kit_net('1.2.3.4') === '1.2.3.4' && kit_net('2001:db8::5') === kit_net('2001:db8::6') && kit_net('2001:db8:0:0:1::5') === kit_net('2001:db8::7') && kit_net('2001:db8:0:1::5') !== kit_net('2001:db8::5'));

foreach (['8.8.8.8', '1.1.1.1', '2606:4700:4700::1111', '100.63.255.255', '100.128.0.1'] as $ip) check("public: $ip is public", kit_public_ip($ip));
foreach (['10.1.1.1', '127.0.0.1', '169.254.169.254', '172.16.0.1', '192.168.0.1', '100.64.0.1', '100.127.255.255', '198.18.0.1', '198.19.1.1', '192.0.0.8', '224.0.0.1', '0.0.0.0', '::1', 'fe80::1', 'fd00::1', '::ffff:127.0.0.1', '::ffff:10.0.0.1', '::ffff:100.64.0.1', '64:ff9b::1', '2002::1', '2001:db8::1', 'junk'] as $ip) check("non-public: $ip is refused", !kit_public_ip($ip));
check('public: an IPv4 hidden in IPv6 follows the IPv4 rule', kit_public_ip('::ffff:8.8.8.8'));
echo "$p passed, $f failed\n";
exit($f ? 1 : 0);
