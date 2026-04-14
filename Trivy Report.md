# Trivy Vulnerability Report Summary

**Image:** hub.neyduetewa.gov.bt/dims/dims:12 (Debian 13.4)
**Scan Date:** 2026-04-08

---

## High Severity Vulnerabilities

| Package         | Vulnerability ID     | Installed Version     | Fixed Version | References |
|-----------------|---------------------|----------------------|--------------|------------|
| libexpat1       | CVE-2026-25210      | 2.7.1-2              | -            | [RedHat](https://access.redhat.com/security/cve/CVE-2026-25210), [GitHub PR](https://github.com/libexpat/libexpat/pull/1075) |
| libncursesw6    | CVE-2025-69720      | 6.5+20250216-2       | -            | [RedHat](https://access.redhat.com/security/cve/CVE-2025-69720), [Bugzilla](https://bugzilla.redhat.com/2449037) |
| libnghttp2-14   | CVE-2026-27135      | 1.64.0-1.1           | -            | [RedHat](https://access.redhat.com/security/cve/CVE-2026-27135), [Commit](https://github.com/nghttp2/nghttp2/commit/5c7df8fa815ac1004d9ecb9d1f7595c4d37f46e1) |
| libsystemd0     | CVE-2026-29111      | 257.9-1~deb13u1      | -            | [RedHat](https://access.redhat.com/security/cve/CVE-2026-29111), [Commit](https://github.com/systemd/systemd/commit/1d22f706bd04f45f8422e17fbde3f56ece17758a) |
| libtinfo6       | CVE-2025-69720      | 6.5+20250216-2       | -            | [RedHat](https://access.redhat.com/security/cve/CVE-2025-69720), [Bugzilla](https://bugzilla.redhat.com/2449037) |
| libudev1        | CVE-2026-29111      | 257.9-1~deb13u1      | -            | [RedHat](https://access.redhat.com/security/cve/CVE-2026-29111), [Commit](https://github.com/systemd/systemd/commit/1d22f706bd04f45f8422e17fbde3f56ece17758a) |
| linux-libc-dev  | Multiple (see below)| 6.12.74-2            | -            | See below  |
| ncurses-base    | CVE-2025-69720      | 6.5+20250216-2       | -            | [RedHat](https://access.redhat.com/security/cve/CVE-2025-69720), [Bugzilla](https://bugzilla.redhat.com/2449037) |
| ncurses-bin     | CVE-2025-69720      | 6.5+20250216-2       | -            | [RedHat](https://access.redhat.com/security/cve/CVE-2025-69720), [Bugzilla](https://bugzilla.redhat.com/2449037) |

### linux-libc-dev Vulnerabilities
- CVE-2013-7445, CVE-2019-19449, CVE-2019-19814, CVE-2021-3847, CVE-2021-3864, CVE-2024-21803, CVE-2024-58015, CVE-2024-58093, CVE-2025-22104, CVE-2025-38137, CVE-2025-38187, CVE-2025-38204, CVE-2025-38206, CVE-2025-38421, CVE-2025-38584, CVE-2025-38627, CVE-2025-38636, CVE-2025-39859, CVE-2025-39862, CVE-2025-39958, CVE-2025-40064, CVE-2025-40135, CVE-2025-40158, CVE-2025-40168, CVE-2025-71152, CVE-2025-71221, CVE-2026-23102, CVE-2026-23171, CVE-2026-23208, CVE-2026-23226, CVE-2026-23227, CVE-2026-23231, CVE-2026-23243, CVE-2026-23270, CVE-2026-23375, CVE-2026-23392, CVE-2026-23401, CVE-2026-23450, CVE-2026-23455, CVE-2026-31402, CVE-2026-31408   
---

## Impact
- These vulnerabilities are in core system libraries and may allow privilege escalation, denial of service, or other security risks.
- Most are not yet fixed in the current Debian 13.4 repositories as of the scan date.

## Remediation & Mitigation
- **Check for Updates:** Regularly update the base image and all packages. Run `apt-get update && apt-get upgrade` in your Dockerfile to get the latest patches.
- **Monitor Upstream:** Track Debian security advisories for updates to these packages.
- **Minimize Attack Surface:** Remove unnecessary packages and use minimal base images where possible.
- **Isolate Services:** Use container isolation and least privilege principles to reduce risk.
- **Document Risk:** If no fix is available, document the risk and monitor for updates.

## References
- [Debian Security Tracker](https://security-tracker.debian.org/tracker/)
- [Red Hat CVE Database](https://access.redhat.com/security/security-updates/#/cve)
- [NVD](https://nvd.nist.gov/)

## Status
- **As of 2026-04-08, no fixed versions are available for these vulnerabilities in Debian 13.4.**
- Continue to monitor for updates and apply patches as soon as they are released.

---

*This document was generated based on the Trivy scan report and current public information. Review and update as new information becomes available.*
