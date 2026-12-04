<?php

namespace App\Services;

use App\Models\Client;

class ClientPhotoUrl
{
    public function __construct(private SupabasePrivateStorage $storage) {}

    public function forClient(Client $client): ?string
    {
        if ($client->foto_path !== null) {
            return $this->storage->temporaryUrl($client->foto_path);
        }

        $legacyUrl = $client->foto_url;
        $scheme = is_string($legacyUrl) ? parse_url($legacyUrl, PHP_URL_SCHEME) : null;

        if (in_array($scheme, ['http', 'https'], true)) {
            return $legacyUrl;
        }

        if (
            is_string($legacyUrl)
            && strlen($legacyUrl) <= 100_000
            && preg_match('/\Adata:image\/(?:jpeg|png|webp);base64,[A-Za-z0-9+\/]+={0,2}\z/i', $legacyUrl) === 1
        ) {
            return $legacyUrl;
        }

        return null;
    }
}
