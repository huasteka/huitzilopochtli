<?php

class AuthenticationTest extends TestCase
{

    public function testShouldAcceptATokenSignedWithTheSharedSecret()
    {
        $this->json('GET', '/api/clients')->seeStatusCode(200);
    }

    public function testShouldRejectMissingAndInvalidTokens()
    {
        $this->authenticated = false;

        $invalid = [
            null,
            'garbage',
            $this->token([], str_repeat('x', 64)),
            $this->token(['exp' => time() - 60]),
            $this->token(['exp' => null]),
            $this->token([], null, 'HS512'),
        ];
        foreach ($invalid as $token) {
            $headers = $token === null ? [] : ['Authorization' => "Bearer {$token}"];
            $this->json('GET', '/api/clients', [], $headers)->seeStatusCode(401);
        }
        $this->json('DELETE', '/api/clients/1')->seeStatusCode(401);
    }

}
