<?php

class PermissionTest extends TestCase
{

    public function testShouldReadTheSessionOfTheUserInTheToken()
    {
        $this->json('GET', '/api/clients')->seeStatusCode(200);

        $this->assertSame(['auth::1'], $this->readKeys);
    }

    public function testShouldRejectAUserWithoutASession()
    {
        $this->permissions = null;

        $this->json('GET', '/api/clients')->seeStatusCode(401);
    }

    public function testShouldForbidWhatTheRoleDoesNotAllow()
    {
        $this->permissions = ['sales.client.read', 'procurement.supplier.create'];

        $this->json('GET', '/api/clients')->seeStatusCode(200);
        $this->json('POST', '/api/clients', [])->seeStatusCode(403);
        $this->json('GET', '/api/suppliers')->seeStatusCode(403);
        $this->json('GET', '/api/purchases')->seeStatusCode(403);
        $this->json('DELETE', '/api/clients/1/contacts/1')->seeStatusCode(403);
    }

}
