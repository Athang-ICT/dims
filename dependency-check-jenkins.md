Dependency-Check in Jenkins for this repository

Why findings stay the same
- This repository does not contain a Jenkinsfile, so Dependency-Check options are controlled in Jenkins job configuration.
- If the suppression file is not passed in Jenkins arguments, report output will continue showing Suppressed: 0.
- Scanning the full workspace can include nested composer.lock files under public/census-api/final_DCRC_API, which may add unrelated findings.

Use this suppression file
- File path in repo: dependency-check-suppressions.xml

Recommended Jenkins CLI command
- dependency-check.sh --project "dims" --format "HTML" --format "JSON" --out "dependency-check-report" --scan "composer.lock" --suppression "dependency-check-suppressions.xml" --enableRetired

If your Jenkins job scans the whole workspace, add excludes
- --exclude "**/public/census-api/**"
- --exclude "**/vendor/**"

If you use Jenkins OWASP Dependency-Check plugin
- Additional Arguments:
  --scan composer.lock --suppression dependency-check-suppressions.xml --exclude **/public/census-api/** --exclude **/vendor/**

Verification checklist
- Run a new build and open the Dependency-Check report.
- Confirm Suppressed is greater than 0.
- Confirm the false positives for these packages are gone:
  - pkg:composer/laminas/laminas-file
  - pkg:composer/sebastian/code-unit-reverse-lookup
  - pkg:composer/phpunit/php-file-iterator
  - pkg:composer/phpunit/php-code-coverage
  - pkg:composer/phpunit/php-timer

Request message to send Jenkins team
Subject: Update OWASP Dependency-Check job for DIMS false-positive suppression

Hi Team,

Please update the Jenkins OWASP Dependency-Check configuration for the DIMS project to use our suppression file and limit scan scope.

Repository files:
- dependency-check-suppressions.xml
- composer.lock

Please set the Dependency-Check arguments to:
--scan composer.lock --suppression dependency-check-suppressions.xml --exclude **/public/census-api/** --exclude **/vendor/**

If CLI mode is used, command should be:
dependency-check.sh --project "dims" --format "HTML" --format "JSON" --out "dependency-check-report" --scan "composer.lock" --suppression "dependency-check-suppressions.xml" --exclude "**/public/census-api/**" --exclude "**/vendor/**" --enableRetired

Expected result after rerun:
- Report shows Suppressed > 0
- False positives are removed for:
  - pkg:composer/laminas/laminas-file
  - pkg:composer/sebastian/code-unit-reverse-lookup
  - pkg:composer/phpunit/php-file-iterator
  - pkg:composer/phpunit/php-code-coverage
  - pkg:composer/phpunit/php-timer

Thanks.
