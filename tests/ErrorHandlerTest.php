<?php

class ErrorHandlerTest extends TestCase
{

    public function testShouldKeepTheStatusForAClientThatDoesNotAskForJson()
    {
        $this->call('GET', '/api/no-such-route');

        $this->assertResponseStatus(404);
        $this->seeJson(['status' => 404, 'message' => 'Not found']);
    }

}
