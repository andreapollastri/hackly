<?php

namespace App\Enums;

enum ScanTaskType: string
{
    case DnsInfo = 'dns_info';
    case MailSecurity = 'mail_security';
    case TlsCheck = 'tls_check';
    case PortScan = 'port_scan';
    case SubdomainEnum = 'subdomain_enum';
    case OriginExposure = 'origin_exposure';
    case TechFingerprint = 'tech_fingerprint';
    case PathDiscovery = 'path_discovery';
    case NucleiOwasp = 'nuclei_owasp';
    case ZapBaseline = 'zap_baseline';
    case PentestPorts = 'pentest_ports';
    case PentestApi = 'pentest_api';
    case PentestLogin = 'pentest_login';
    case PentestSurface = 'pentest_surface';
    case ZapPentest = 'zap_pentest';
    case NucleiPentest = 'nuclei_pentest';
    case WpScan = 'wpscan';
    case Nikto = 'nikto';

    public function label(): string
    {
        return $this->getLabel();
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::DnsInfo => 'DNS & WHOIS',
            self::MailSecurity => 'Mail security',
            self::TlsCheck => 'TLS certificate',
            self::PortScan => 'Port scan',
            self::SubdomainEnum => 'Subdomain discovery',
            self::OriginExposure => 'Origin exposure',
            self::TechFingerprint => 'Tech fingerprint',
            self::PathDiscovery => 'Path discovery',
            self::NucleiOwasp => 'Nuclei templates',
            self::ZapBaseline => 'OWASP ZAP baseline',
            self::PentestPorts => 'Pentest ports',
            self::PentestApi => 'API specification',
            self::PentestLogin => 'Login surface',
            self::PentestSurface => 'Technology surface',
            self::ZapPentest => 'OWASP ZAP pentest',
            self::NucleiPentest => 'Nuclei pentest',
            self::WpScan => 'WPScan',
            self::Nikto => 'Nikto',
        };
    }

    public function toolName(): string
    {
        return match ($this) {
            self::DnsInfo => 'dig · whois',
            self::MailSecurity => 'SPF · DKIM · DMARC',
            self::TlsCheck => 'openssl',
            self::PortScan => 'nmap',
            self::SubdomainEnum => 'wordlist · CT logs',
            self::OriginExposure => 'host-header probes',
            self::TechFingerprint => 'http',
            self::PathDiscovery => 'soft wordlist',
            self::NucleiOwasp => 'nuclei',
            self::ZapBaseline => 'zap',
            self::PentestPorts => 'nmap',
            self::PentestApi => 'openapi',
            self::PentestLogin => 'http',
            self::PentestSurface => 'http',
            self::ZapPentest => 'zap',
            self::NucleiPentest => 'nuclei',
            self::WpScan => 'wpscan',
            self::Nikto => 'nikto',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::DnsInfo => 'Records, DNSSEC, CAA, zone transfer and wildcard checks.',
            self::MailSecurity => 'SPF, DKIM, DMARC, MTA-STS and TLS-RPT posture.',
            self::TlsCheck => 'Certificate expiry, hostname match and legacy protocols.',
            self::PortScan => 'Top TCP ports with light service detection.',
            self::SubdomainEnum => 'Wordlist + Certificate Transparency, with takeover fingerprints.',
            self::OriginExposure => 'Checks whether the origin answers directly, bypassing the edge.',
            self::TechFingerprint => 'Headers, cookies, CORS and Laravel debug exposure.',
            self::PathDiscovery => 'Sensitive paths such as .env, Telescope and Horizon.',
            self::NucleiOwasp => 'OWASP, PHP, Laravel and dotenv vulnerability templates.',
            self::ZapBaseline => 'Passive DAST baseline with calibrated severities.',
            self::PentestPorts => 'Service detection on the ports you declared, plus a fixed professional set.',
            self::PentestApi => 'Reviews the declared OpenAPI or Swagger document for missing authentication.',
            self::PentestLogin => 'Reviews declared login URLs and, once, the session cookie of a test account you supplied.',
            self::PentestSurface => 'Checks declared URLs and technology endpoints for exposure. Stays on the authorized host.',
            self::ZapPentest => 'Longer OWASP ZAP run against the authorized origin.',
            self::NucleiPentest => 'Template checks for Laravel, PHP, frontends, Apache and Nginx across the authorized host.',
            self::WpScan => 'WordPress version, plugins, themes and known vulnerabilities. No password guessing.',
            self::Nikto => 'Web server checks for Apache, Nginx and other stacks on the authorized host.',
        };
    }

    /**
     * Lucide icon name, used by the web interface.
     */
    public function icon(): string
    {
        return match ($this) {
            self::DnsInfo => 'server',
            self::MailSecurity => 'mail',
            self::TlsCheck => 'lock',
            self::PortScan => 'radar',
            self::SubdomainEnum => 'globe',
            self::OriginExposure => 'server-cog',
            self::TechFingerprint => 'fingerprint',
            self::PathDiscovery => 'folder-open',
            self::NucleiOwasp => 'bug',
            self::ZapBaseline => 'zap',
            self::PentestPorts => 'radar',
            self::PentestApi => 'code',
            self::PentestLogin => 'key-round',
            self::PentestSurface => 'globe',
            self::ZapPentest => 'zap',
            self::NucleiPentest => 'bug',
            self::WpScan => 'globe',
            self::Nikto => 'server-cog',
        };
    }
}
