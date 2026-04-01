<?php

class PaymentChannel
{
    private Settings $settings;

    public function __construct(Settings $settings)
    {
        $this->settings = $settings;
    }

    public function all(): array
    {
        $raw = $this->settings->get('payment_channels_json', '');
        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded) || !$decoded) {
            return $this->getDefaultChannels();
        }

        $channels = $this->sanitizeChannels($decoded);
        return $channels ?: $this->getDefaultChannels();
    }

    public function getEnabled(): array
    {
        return array_values(array_filter($this->all(), static fn(array $channel): bool => !empty($channel['enabled'])));
    }

    public function getCashChannels(): array
    {
        return array_values(array_filter($this->getEnabled(), static fn(array $channel): bool => $channel['type'] === 'cash'));
    }

    public function getNonCashChannels(): array
    {
        return array_values(array_filter($this->getEnabled(), static fn(array $channel): bool => $channel['type'] === 'non_cash'));
    }

    public function getByCode(string $code): ?array
    {
        $code = $this->sanitizeCode($code);
        foreach ($this->all() as $channel) {
            if ($channel['code'] === $code) {
                return $channel;
            }
        }
        return null;
    }

    public function getLabel(string $code): string
    {
        $channel = $this->getByCode($code);
        if ($channel) {
            return $channel['label'];
        }

        return match ($code) {
            'cash' => 'Tunai',
            'qris' => 'QRIS',
            'card_transfer' => 'Kartu/Transfer',
            default => ucwords(str_replace('_', ' ', $code)),
        };
    }

    public function setChannels(array $channels): void
    {
        $this->settings->set('payment_channels_json', json_encode(
            $this->sanitizeChannels($channels),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ));
    }

    public function sanitizeChannelsFromPost(array $codes, array $labels, array $types, array $enabledFlags): array
    {
        $channels = [];
        foreach ($codes as $idx => $code) {
            $label = trim((string)($labels[$idx] ?? ''));
            $type = (string)($types[$idx] ?? 'non_cash');
            $enabled = array_key_exists((string)$idx, $enabledFlags) || array_key_exists($idx, $enabledFlags);

            if ($label === '') {
                continue;
            }

            $channels[] = [
                'code' => $this->sanitizeCode((string)$code ?: $label),
                'label' => $label,
                'type' => $type === 'cash' ? 'cash' : 'non_cash',
                'enabled' => $enabled,
            ];
        }

        return $this->sanitizeChannels($channels);
    }

    private function sanitizeChannels(array $channels): array
    {
        $out = [];
        $seen = [];

        foreach ($channels as $channel) {
            if (!is_array($channel)) {
                continue;
            }

            $code = $this->sanitizeCode((string)($channel['code'] ?? $channel['label'] ?? ''));
            $label = trim((string)($channel['label'] ?? ''));
            $type = (($channel['type'] ?? 'non_cash') === 'cash') ? 'cash' : 'non_cash';
            $enabled = !empty($channel['enabled']);

            if ($code === '' || $label === '' || isset($seen[$code])) {
                continue;
            }

            $seen[$code] = true;
            $out[] = [
                'code' => $code,
                'label' => $label,
                'type' => $type,
                'enabled' => $enabled,
            ];
        }

        return $out;
    }

    private function sanitizeCode(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';
        return trim($value, '_');
    }

    private function getDefaultChannels(): array
    {
        return [
            ['code' => 'cash', 'label' => 'Tunai', 'type' => 'cash', 'enabled' => true],
            ['code' => 'qris', 'label' => 'QRIS', 'type' => 'non_cash', 'enabled' => true],
            ['code' => 'transfer_bca', 'label' => 'Transfer BCA', 'type' => 'non_cash', 'enabled' => true],
            ['code' => 'gojek', 'label' => 'Gojek', 'type' => 'non_cash', 'enabled' => false],
        ];
    }
}
