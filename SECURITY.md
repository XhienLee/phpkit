# Security

## Reporting a problem
Please report a vulnerability privately, not in a public issue. Use GitHub's "Report a vulnerability" button on this repository's Security tab, or email the address on the maintainer's GitHub profile. Include what you did and what you saw. You will get an answer within a few days.

## What this code does and does not do
- It decides which visitor address to believe. A wrong setting can let someone fake their address and dodge rate limits, so `KIT_TRUSTED_PROXY` must list only proxies you control or use.
- It decides whether an address is public (used to stop the apps from being pointed at internal networks).
- It does no encryption and stores nothing.

## Honest limits
This is a small hobby project. It has had no third-party security audit.
