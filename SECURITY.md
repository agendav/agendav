# Security Policy

AgenDAV is maintained by volunteers in their spare time. Well-researched
reports are very welcome, everything else may be closed without a reply.

## Supported versions

Only the [latest release](https://github.com/agendav/agendav/releases/latest)
gets security fixes. Verify your finding against it before you report.

## Report a vulnerability

Use the private form:
**[Report a vulnerability](https://github.com/agendav/agendav/security/advisories/new)**

Do not open public issues, pull requests or discussions for vulnerabilities.
The form is a GitHub feature (private vulnerability reporting) and needs a
GitHub account. Only the maintainers and you can see the report. Please use it
as the security channel, as this is the most effective way to handle the issue
afterwards.

A report needs all of this:

- The affected version
- The affected code (file and function, don't let reviewers guess what's wrong)
- Steps or a script to reproduce it on a default installation,
  or the settings that are required
- The attacker's starting point: anonymous or logged-in
- The actual impact: what does the attacker gain that they did not have before?

One vulnerability per report. A suggestion for a solution is a big plus.

You may use AI tools or scanners, but you must have reproduced the finding
yourself and be able to answer questions about it.

## Out of scope

- Scanner output or AI-generated reports without a working reproduction
- Missing headers, cookie flags, version disclosure or TLS settings
  without a working attack
- Outdated dependencies without a way to exploit them in AgenDAV
- Denial of service by sending many requests, missing rate limits
- Self-XSS, social engineering, physical access
- Attacks that require admin access to the server or its configuration
- Risks described in the documentation of a setting, for example requests to
  internal hosts if `calendar.subscriptions` is enabled
- Vulnerabilities in the CalDAV server, please report them to its project
- Findings on websites of others that run AgenDAV - test the AgenDAV core only

## What to expect

- There is no guaranteed response time. Valid reports are handled as time
  permits, critical ones first. Please do not ask for updates every few days.
- Confirmed vulnerabilities get a fix, a GitHub security advisory and a CVE
  if applicable. You are credited as finder if you like.
- Please keep the finding private until a fix is released. If you plan to
  publish on a fixed date, name it in the report.
- There is no bug bounty and no payment.
