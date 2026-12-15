<?php

class ClientTest extends TestCase
{

    // the UI walks through the pages until one comes back short
    public function testShouldFindClientsPageByPage()
    {
        App\Client::factory()->count(3)->create();

        foreach ([1 => 2, 2 => 1, 3 => 0] as $page => $expected) {
            $this->json('GET', "/api/clients?page={$page}&page_size=2");
            $this->assertCount($expected, $this->response->json('data'));
        }
    }

    public function testShouldFindAllClientsRequest()
    {
        $clientQuantity = 10;
        $clientList = App\Client::factory()->count($clientQuantity)->create();
        $clientList = $this->convertObjectToArray($clientList);
        $this->assertThat(count($clientList), $this->equalTo($clientQuantity));
        foreach ($clientList as $clientInDatabase) {
            $this->seeInDatabase('clients', $clientInDatabase);
        }
        $this->json('GET', '/api/clients')
            ->seeStatusCode(Illuminate\Http\Response::HTTP_OK)
            ->seeJsonStructure([
                'data' => [
                    '*' => [
                        'attributes' => [
                            App\Client::NAME,
                            App\Client::LEGAL_DOCUMENT_CODE,
                        ]
                    ]
                ]
            ]);
    }

    public function testShouldFindOneClientRequest()
    {
        $client = App\Client::factory()->create();
        $this->json('GET', "/api/clients/{$client->getKey()}")
            ->seeStatusCode(Illuminate\Http\Response::HTTP_OK)
            ->seeJson([App\Client::NAME => $client->getAttribute(App\Client::NAME)])
            ->seeJson([App\Client::LEGAL_DOCUMENT_CODE => $client->getAttribute(App\Client::LEGAL_DOCUMENT_CODE)]);
    }

    public function testShouldCreateClientRequest()
    {
        $client = App\Client::factory()->make();
        $clientArray = $this->convertObjectToArray($client);
        $this->json('POST', '/api/clients', $clientArray)
            ->seeStatusCode(Illuminate\Http\Response::HTTP_CREATED)
            ->seeJson([App\Client::NAME => $client->getAttribute(App\Client::NAME)])
            ->seeJson([App\Client::LEGAL_DOCUMENT_CODE => $client->getAttribute(App\Client::LEGAL_DOCUMENT_CODE)]);
    }

    public function testShouldCreateClientWithContactRequest()
    {
        $contactQuantity = 3;
        $contacts = App\Contact::factory()->count($contactQuantity)->make();
        $client = App\Client::factory()->make();
        $client->setAttribute(App\Contactable::RELATIONSHIP_CONTACTS, $contacts);
        $clientArray = $this->convertObjectToArray($client);
        $httpRequest = $this->json('POST', '/api/clients', $clientArray)
            ->seeStatusCode(Illuminate\Http\Response::HTTP_CREATED)
            ->seeJson([App\Client::NAME => $client->getAttribute(App\Client::NAME)])
            ->seeJson([App\Client::LEGAL_DOCUMENT_CODE => $client->getAttribute(App\Client::LEGAL_DOCUMENT_CODE)]);
        foreach ($client->getAttribute(App\Contactable::RELATIONSHIP_CONTACTS) as $contact) {
            $httpRequest->seeJson([App\Contact::PHONE => $contact->phone]);
            $httpRequest->seeJson([App\Contact::ADDRESS => $contact->address]);
            $httpRequest->seeJson([App\Contact::ADDRESS_COMPLEMENT => $contact->address_complement]);
            $httpRequest->seeJson([App\Contact::POSTAL_CODE => $contact->postal_code]);
            $httpRequest->seeJson([App\Contact::CITY => $contact->city]);
            $httpRequest->seeJson([App\Contact::REGION => $contact->region]);
            $httpRequest->seeJson([App\Contact::COUNTRY => $contact->country]);
        }
    }

    public function testShouldUpdateClientRequest()
    {
        $client = App\Client::factory()->create();
        $client->setAttribute(App\Client::NAME, 'This is an updated field');
        $clientArray = $this->convertObjectToArray($client);
        $this->json('PUT', "/api/clients/{$client->getKey()}", $clientArray)
            ->seeStatusCode(Illuminate\Http\Response::HTTP_NO_CONTENT)
            ->seeInDatabase('clients', $clientArray);
    }

    public function testShouldDestroyClientRequest()
    {
        $client = App\Client::factory()->create();
        $clientArray = $this->convertObjectToArray($client);
        $this->json('DELETE', "/api/clients/{$client->getKey()}")
            ->seeStatusCode(Illuminate\Http\Response::HTTP_NO_CONTENT)
            ->seeInDatabase('clients', $clientArray);
    }

    public function testShouldCreateContactOnClient()
    {
        $client = App\Client::factory()->create();
        $contact = App\Contact::factory()->make();
        $contactArray = $this->convertObjectToArray($contact);
        $this->json('POST', "/api/clients/{$client->getKey()}/contacts", $contactArray)
            ->seeStatusCode(Illuminate\Http\Response::HTTP_CREATED)
            ->seeInDatabase('contacts', $contactArray);
    }

    public function testShouldUpdateContactOnClient()
    {
        $contact = App\Contact::factory()->make();
        $client = App\Client::factory()->create();
        $contactId = $client->contacts()->save($contact)->getKey();
        $updatedCityName = 'Gothan Test City';
        $contactArray = $this->convertObjectToArray($contact);
        $contactArray[App\Contact::CITY] = $updatedCityName;
        $this->json('PUT', "/api/clients/{$client->getKey()}/contacts/{$contactId}", $contactArray)
            ->seeStatusCode(Illuminate\Http\Response::HTTP_NO_CONTENT)
            ->seeInDatabase('contacts', [App\Contact::CITY => $updatedCityName]);
    }

    public function testShouldDeleteContactOnClient()
    {
        $contact = App\Contact::factory()->make();
        $client = App\Client::factory()->create();
        $contactId = $client->contacts()->save($contact)->getKey();
        $this->json('DELETE', "/api/clients/{$client->getKey()}/contacts/{$contactId}")
            ->seeStatusCode(Illuminate\Http\Response::HTTP_NO_CONTENT)
            ->notSeeInDatabase('contacts', ['id' => $contactId]);
    }

}
