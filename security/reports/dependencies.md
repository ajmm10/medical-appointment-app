# Auditoria de dependencias

Generado: 2026-11-03T10:24:32.8260735-06:00

## Composer

Exit code: 1
Advisories: 51

- critical: 1
- high: 16
- low: 6
- medium: 27
- unknown: 1

| Paquete | Severidad | CVE | Titulo |
| --- | --- | --- | --- |
| laravel/framework | critical | CVE-2026-114509 | Laravel TokenGuard authentication bypass through non-string API credentials |
| guzzlehttp/guzzle | high | CVE-2026-69246 | Guzzle: Noncanonical host can bypass host-based checks |
| laravel/framework | high |  | Laravel Framework: CRLF injection in default email rule  |
| league/commonmark | high |  | league/commonmark:  Denial of service via duplicate footnote definitions |
| league/commonmark | high |  | league/commonmark: Denial of service via colliding heading slugs |
| league/commonmark | high |  | league/commonmark: Denial of service via adjacent inline attribute blocks |
| league/commonmark | high |  | league/commonmark: Denial of service via distinctly-named attributes in the Attributes extension |
| league/commonmark | high |  | league/commonmark: Denial of service in the SmartPunct and Attributes extensions |
| league/commonmark | high |  | league/commonmark: Quadratic-time denial of service in the GitHub Flavored Markdown Table extension block-start scan |
| league/commonmark | high |  | league/commonmark: Denial of service via crafted code fences, reference links, and emphasis delimiters |
| league/commonmark | high |  | league/commonmark XSS: `on*` event-handler filter in `AttributesExtension` bypassed with a U+000C form feed |
| league/commonmark | high | CVE-2026-71488 | league/commonmark: Quadratic-time denial of service when parsing crafted Markdown |
| phpunit/phpunit | high | CVE-2026-24765 | Unsafe Deserialization in PHPT Code Coverage Handling |
| symfony/http-foundation | high | CVE-2026-108082 | CVE-2026-108082: ReDoS in HeaderUtils::split() Reachable Through the Cache-Control Request Header |
| symfony/http-kernel | high | CVE-2026-45075 | CVE-2026-45075: HEAD Request Bypasses methods: ['GET'] Filter in #[IsGranted] / #[IsSignatureValid] / #[IsCsrfTokenValid] |
| symfony/mime | high | CVE-2026-45067 | CVE-2026-45067: Email Header / SMTP Command Injection via CRLF in Symfony\Component\Mime\Address |
| symfony/yaml | high | CVE-2026-109413 | CVE-2026-109413: Unbounded Recursion in the YAML Inline Lexer Lets a Single Document Crash the Process |
| laravel/framework | low | CVE-2026-102279 | Laravel: XSS in Debug Page Information |
| league/flysystem | low | CVE-2026-102601 | Flysystem: WhitespacePathNormalizer's control-character (CorruptedPathDetected) check is bypassed by malformed UTF-8 in the path, affecting every adapter |
| symfony/polyfill-intl-idn | low | CVE-2026-46644 | CVE-2026-46644: symfony/polyfill-intl-idn accepts xn-- labels whose Punycode payload decodes to ASCII-only: insecure equivalence |
| symfony/yaml | low | CVE-2026-45305 | CVE-2026-45305: YAML Parser ReDoS via Catastrophic Backtracking in Parser::cleanup() Regex |
| symfony/yaml | low | CVE-2026-45304 | CVE-2026-45304: YAML Parser Exponential Memory Allocation via Recursive Collection-Alias Expansion ("Billion Laughs") |
| symfony/yaml | low | CVE-2026-45133 | CVE-2026-45133: YAML Parser Stack Exhaustion via Unbounded Recursion in Nested Blocks, Sequences, and Mappings |
| guzzlehttp/guzzle | medium | CVE-2026-67353 | Guzzle: Unbounded response cookies risk denial of service |
| guzzlehttp/guzzle | medium | CVE-2026-67355 | Guzzle: Host-only cookie scope is not preserved |
| guzzlehttp/guzzle | medium | CVE-2026-55767 | Dot-only cookie domains match all hosts |
| guzzlehttp/guzzle | medium | CVE-2026-55568 | Silent HTTPS proxy downgrade to cleartext |
| guzzlehttp/guzzle | medium | CVE-2026-67339 | Guzzle: Proxy-Authorization headers can be sent to origin servers |
| guzzlehttp/guzzle | medium | CVE-2026-59883 | Guzzle: Cookie Disclosure and Injection via IP-Address Domains |
| guzzlehttp/guzzle | medium | CVE-2026-67354 | Guzzle: URI fragments disclosed in redirect Referer headers |
| guzzlehttp/guzzle | medium | CVE-2026-69245 | Guzzle: Noncanonical cookie domain keeps subdomain scope |
| guzzlehttp/psr7 | medium | CVE-2026-59882 | guzzlehttp/psr7: Host Confusion via Weak URI Host Validation |
| guzzlehttp/psr7 | medium | CVE-2026-55766 | CRLF injection in HTTP start-line serialization |
| guzzlehttp/psr7 | medium | CVE-2026-49214 | CRLF injection via URI host component |
| guzzlehttp/psr7 | medium | CVE-2026-48998 | Host confusion via authority reinterpretation |
| laravel/framework | medium |  | Laravel Framework: Temporary Signed URL Path Confusion |
| laravel/framework | medium | CVE-2026-114508 | Laravel relationship inclusion can trigger unauthorized data destruction |
| league/commonmark | medium | CVE-2026-33347 | league/commonmark has an embed extension allowed_domains bypass |
| league/commonmark | medium | CVE-2026-30838 | CommonMark has DisallowedRawHtml extension bypass via whitespace in HTML tag names |
| league/commonmark | medium |  | league/commonmark: DisallowedRawHtml bypassed when a disallowed tag name ends the raw-HTML literal |
| league/commonmark | medium | CVE-2026-71478 | league/commonmark: AttributesExtension href/src unsafe-link filter bypass via embedded control bytes |
| league/commonmark | medium |  | league/commonmark: Denial of service via deeply nested XML output |
| livewire/livewire | medium | CVE-2026-81887 | Livewire DOM-based cross-site scripting during client-side state handling |
| psy/psysh | medium | CVE-2026-25129 | PsySH has Local Privilege Escalation via CWD .psysh.php auto-load |
| symfony/http-foundation | medium | CVE-2026-48736 | CVE-2026-48736: IpUtils::PRIVATE_SUBNETS Omits IPv6 Transition Forms (6to4, NAT64, Teredo, IPv4-compatible): SSRF Bypass in NoPrivateNetworkHttpClient |
| symfony/mailer | medium | CVE-2026-45068 | CVE-2026-45068: Argument Injection in SendmailTransport via Dash-Prefixed Recipient Address |
| symfony/mime | medium | CVE-2026-45070 | CVE-2026-45070: Email Header Injection via Non-Token Characters in Mime Parameter Names |
| symfony/process | medium | CVE-2026-24739 | Symfony's incorrect argument escaping under MSYS2/Git Bash can lead to destructive file operations on Windows |
| symfony/routing | medium | CVE-2026-48784 | CVE-2026-48784: UrlGenerator Dot-Segment Encoding Skips Every Other Chained `../` or `./` → Generated URL Collapses Off-Route Under RFC 3986 Normalization |
| symfony/routing | medium | CVE-2026-45065 | CVE-2026-45065: UrlGenerator Route-Requirement Bypass via Unanchored Regex Alternation → Off-Site //host URL Injection |
| laravel/framework | unknown | CVE-2026-48019 | Laravel CRLF injection in default email rule |

## npm

Exit code: 1
Vulnerabilidades: 19

- critical: 2
- high: 9
- low: 4
- moderate: 4

| Paquete | Severidad | Directa | Fix disponible |
| --- | --- | --- | --- |
| concurrently | critical | True | True |
| shell-quote | critical | False | True |
| axios | high | True | True |
| browserslist | high | False | True |
| form-data | high | False | True |
| nanoid | high | False | True |
| picomatch | high | False | True |
| postcss | high | True | True |
| rollup | high | False | True |
| source-map-js | high | False | True |
| vite | high | True | True |
| @rollup/plugin-node-resolve | low | False | flowbite@2.3.0 |
| deepmerge | low | False | flowbite@2.3.0 |
| flowbite | low | True | flowbite@2.3.0 |
| flowbite-datepicker | low | False | flowbite@2.3.0 |
| @tailwindcss/typography | moderate | True | @tailwindcss/typography@0.5.4 |
| baseline-browser-mapping | moderate | False | True |
| follow-redirects | moderate | False | True |
| postcss-selector-parser | moderate | False | @tailwindcss/typography@0.5.4 |

Nota: npm audit incluye dependencias de desarrollo; no todas llegan al bundle de produccion.

