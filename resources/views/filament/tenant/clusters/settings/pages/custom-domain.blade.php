<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-lg bg-warning-50 dark:bg-warning-900/20 border border-warning-200 dark:border-warning-800 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <x-filament::icon
                        icon="heroicon-o-information-circle"
                        class="h-5 w-5 text-warning-600 dark:text-warning-400"
                    />
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-warning-800 dark:text-warning-200">
                        Domain Verification Instructions
                    </h3>
                    <div class="mt-2 text-sm text-warning-700 dark:text-warning-300">
                        <p class="mb-2">
                            To verify domain ownership, add a TXT record to your DNS settings:
                        </p>
                        <ol class="list-decimal list-inside space-y-1">
                            <li>Copy the TXT record value shown in the table below</li>
                            <li>Add a TXT record in your DNS provider with:
                                <ul class="list-disc list-inside ml-4 mt-1 space-y-1">
                                    <li>Name: <code class="px-1 py-0.5 bg-warning-100 dark:bg-warning-900/40 rounded">{{ domain_verification_txt_prefix() }}</code></li>
                                    <li>Value: Paste the copied value</li>
                                </ul>
                            </li>
                            <li>Wait a few minutes for DNS propagation</li>
                            <li>Click the "Verify" button to check verification status</li>
                        </ol>
                        <p class="mt-2">
                            After verification, configure your domain's CNAME or A record to point to: <code class="px-1 py-0.5 bg-warning-100 dark:bg-warning-900/40 rounded">{{ domain() }}</code>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
