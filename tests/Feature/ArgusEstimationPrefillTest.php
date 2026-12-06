<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

/**
 * Guards the Argus → Vente prefill handshake (spec §12).
 *
 * The estimator encrypts a JSON payload with a 15-min TTL and hands it to
 * /vente/formulaire?prefill=<token>. VenteController@form must decode it
 * silently — a bad or expired token should never 500 the form.
 */
class ArgusEstimationPrefillTest extends TestCase
{
    public function test_bad_prefill_token_does_not_500_the_vente_form(): void
    {
        $this->get('/vente/formulaire?prefill=totally-not-a-valid-ciphertext')
             ->assertStatus(200);
    }

    public function test_expired_prefill_token_is_ignored(): void
    {
        $payload = json_encode([
            'brand_id' => 1,
            'model_id' => 1,
            'year'     => 2019,
            'km'       => 85000,
            'city'     => 'Rabat',
            'price'    => 86000,
            'exp'      => time() - 60, // already expired
        ]);
        $token = Crypt::encryptString($payload);

        $this->get('/vente/formulaire?prefill=' . urlencode($token))
             ->assertStatus(200);
    }

    public function test_crypt_roundtrip_preserves_payload_shape(): void
    {
        $payload = [
            'brand_id' => 5,
            'model_id' => 42,
            'year'     => 2020,
            'km'       => 70000,
            'city'     => 'Casablanca',
            'price'    => 120000,
            'exp'      => time() + 900,
        ];
        $token   = Crypt::encryptString(json_encode($payload));
        $decoded = json_decode(Crypt::decryptString($token), true);

        $this->assertSame($payload, $decoded);
    }
}
