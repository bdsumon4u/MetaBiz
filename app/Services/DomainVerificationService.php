<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DomainStatus;
use App\Models\TenantDomain;
use Exception;

final readonly class DomainVerificationService
{
    /**
     * Verify domain ownership by checking TXT record
     */
    public function verifyDomain(TenantDomain $tenantDomain): bool
    {
        // In local environment, auto-verify .test domains
        if (app()->environment('local') && str($tenantDomain->domain)->endsWith('.test')) {
            // Check if another tenant has already verified this domain
            $existingVerified = TenantDomain::query()
                ->where('domain', $tenantDomain->domain)
                ->where('status', DomainStatus::VERIFIED)
                ->where('id', '!=', $tenantDomain->id)
                ->exists();

            if ($existingVerified) {
                $tenantDomain->markAsFailed();

                return false;
            }

            $tenantDomain->markAsVerified();

            return true;
        }

        try {
            $domain = $tenantDomain->domain;
            $expectedTxtRecord = $tenantDomain->getVerificationTxtRecord();

            // Get all TXT records for the domain
            $txtRecords = dns_get_record($domain, DNS_TXT);

            if ($txtRecords === [] || $txtRecords === false) {
                $tenantDomain->markAsFailed();

                return false;
            }

            // Check if any TXT record matches our verification token
            // Some DNS providers store just the token, others store the full prefix=<token> string
            $tokenOnly = $tenantDomain->token;
            $fullRecord = $expectedTxtRecord;

            foreach ($txtRecords as $record) {
                if (isset($record['txt'])) {
                    $txtValue = $record['txt'];
                    // Check for full string (prefix=<token>) or just the token
                    if ($txtValue === $fullRecord || $txtValue === $tokenOnly) {
                        // Check if another tenant has already verified this domain before marking as verified
                        $existingVerified = TenantDomain::query()
                            ->where('domain', $tenantDomain->domain)
                            ->where('status', DomainStatus::VERIFIED)
                            ->where('id', '!=', $tenantDomain->id)
                            ->exists();

                        if ($existingVerified) {
                            $tenantDomain->markAsFailed();

                            return false;
                        }

                        $tenantDomain->markAsVerified();

                        return true;
                    }
                }
            }

            $tenantDomain->markAsFailed();

            return false;
        } catch (Exception) {
            $tenantDomain->markAsFailed();

            return false;
        }
    }

    /**
     * Verify domain DNS configuration (CNAME/A records pointing to our server)
     */
    public function verifyDnsConfiguration(string $domain): bool
    {
        try {
            $serverIP = gethostbyname(domain());
            $records = dns_get_record($domain, DNS_A + DNS_CNAME);

            foreach ($records as $record) {
                if (isset($record['target'])) {
                    // CNAME record - check if it points to our domain
                    $targetIP = gethostbyname($record['target']);
                    if ($targetIP === $serverIP) {
                        return true;
                    }
                } elseif (isset($record['ip'])) {
                    // A record - check if it points to our server IP
                    if ($record['ip'] === $serverIP) {
                        return true;
                    }
                }
            }

            return false;
        } catch (Exception) {
            return false;
        }
    }

    /**
     * Check if domain is ready to be used (verified and DNS configured)
     */
    public function isDomainReady(TenantDomain $tenantDomain): bool
    {
        if (! $tenantDomain->isVerified()) {
            return false;
        }

        return $this->verifyDnsConfiguration($tenantDomain->domain);
    }
}
