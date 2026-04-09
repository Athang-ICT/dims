Trivy findings in Jenkins for DIMS container image

Why these findings appear
- This report is from OS package scanning of the container base image (Debian), not Composer dependencies.
- Many entries have no Fixed Version in the report. Those remain until Debian publishes patched packages.
- linux-libc-dev findings are often from build-time toolchain packages that should not remain in runtime images.

What was changed in the repository
- Dockerfile.production now:
  - runs apt-get upgrade during image build
  - removes build-time dependencies after PHP extension compilation
  - removes PHPIZE/build headers and cleanup packages from runtime image

Jenkins Trivy command recommendation
- trivy image --scanners vuln --severity HIGH,CRITICAL --ignore-unfixed --format table hub.neyduetewa.gov.bt/dims/dims:8

Optional stricter gate command
- trivy image --scanners vuln --severity CRITICAL --ignore-unfixed --exit-code 1 hub.neyduetewa.gov.bt/dims/dims:8

Request message to send Jenkins team
Subject: Update Trivy policy and rebuild DIMS image to reduce OS-package findings

Hi Team,

Please rerun the DIMS image build from latest Dockerfile.production and update Trivy scan settings.

Use Trivy with:
- --scanners vuln
- --severity HIGH,CRITICAL
- --ignore-unfixed

Command example:
trivy image --scanners vuln --severity HIGH,CRITICAL --ignore-unfixed --format table hub.neyduetewa.gov.bt/dims/dims:8

Notes:
- Current report is OS-level (Debian packages), not Composer library vulnerabilities.
- Many CVEs in the report have no fixed version yet; those should be filtered with --ignore-unfixed.
- Runtime image was updated to remove build-only dependencies, which should reduce linux-libc-dev related noise.

Expected result after rebuild and rerun:
- Lower total HIGH findings
- Reduced or removed linux-libc-dev findings in runtime image
- Remaining findings should mostly be fix-available OS packages

Thanks.
