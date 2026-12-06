<!-- @format -->

# Security policy

This policy covers flekskit (Laravel application, modules and packages), published by Perspikapps as part of the Deskale platform. It is our coordinated vulnerability disclosure (CVD) policy and our single point of contact for vulnerability reports, as required by the EU Cyber Resilience Act (Regulation (EU) 2024/2847, Annex I Part II and Annex II).

## Reporting a vulnerability

Email **security@perspikapps.eu**. Do not open a public issue, pull request or discussion for a suspected vulnerability.

Please include:

- the affected component and version (tag, commit or image digest);
- a description of the issue and its impact;
- steps or a proof of concept to reproduce it;
- whether you know of active exploitation;
- how you want to be credited, or that you prefer to stay anonymous.

## What happens next

| Step | Our target |
| --- | --- |
| Acknowledge your report | 3 business days |
| Triage and first assessment (severity, affected versions) | 10 business days |
| Status updates while we work on a fix | at least every 14 days |
| Fix or mitigation for critical and high severity issues | 30 days, when feasible |
| Public advisory | when a fix is available, coordinated with you |

These are targets, not guarantees: Perspikapps is a small team. If we need longer, we tell you why.

If a vulnerability is actively exploited, we also notify the CSIRT designated as coordinator (CERT-FR) and ENISA through the ENISA Single Reporting Platform within the legal deadlines of Article 14 of the Cyber Resilience Act. That notification does not depend on your agreement and does not make your report public.

## Disclosure

- We ask you to keep the issue confidential until a fix is published, or for 90 days after your report, whichever comes first. We can agree a different date with you.
- Once a fix is available we publish a security advisory describing the vulnerability, affected and fixed versions, severity, and remediation, and we credit you unless you ask us not to.
- Security updates are provided free of charge and announced in the release notes.

## Good-faith research

We will not pursue or support legal action against you for research that:

- stays within systems and data you own or are authorised to test;
- does not access, change or keep other people's data beyond what is needed to show the issue;
- does not degrade service for others (no denial of service, spam or social engineering);
- is reported to us promptly and kept confidential as described above.

## Supported versions

Security fixes are made on the latest release line. Older releases receive fixes only when stated in the release notes. The support period for each product is published with its documentation.

## Vulnerabilities in third-party components

If the issue is in an upstream dependency, please also report it to its maintainer. When we find one ourselves, we report it upstream as Article 13(6) of the Cyber Resilience Act requires.

Last reviewed: 2026-12-06
