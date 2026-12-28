<?php

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Sabre\CalDAV;
use Sabre\DAV;
use Sabre\DAVACL;

/**
 * Guzzle handler of the online demo: sabre/dav, the CalDAV server library used
 * by Baikal, answers the requests in the same PHP process, without a network
 */
class CalDavHandler
{
    public function __construct(private string $database)
    {
    }

    public function __invoke(RequestInterface $request, array $options): PromiseInterface
    {
        $server = $this->createServer();
        $server->httpRequest = new \Sabre\HTTP\Request(
            $request->getMethod(),
            $request->getRequestTarget(),
            $request->getHeaders(),
            (string) $request->getBody()
        );
        $server->start();
        $response = $server->httpResponse;

        return Create::promiseFor(new Response(
            $response->getStatus(),
            $response->getHeaders(),
            $response->getBodyAsString()
        ));
    }

    private function createServer(): DAV\Server
    {
        $pdo = new \PDO('sqlite:' . $this->database);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $principals = new DAVACL\PrincipalBackend\PDO($pdo);

        $server = new DAV\Server([
            new CalDAV\Principal\Collection($principals),
            new CalDAV\CalendarRoot($principals, new CalDAV\Backend\PDO($pdo)),
        ]);
        $server->setBaseUri('/');
        // Do not print the response, it is returned to Guzzle
        $server->sapi = new class() extends \Sabre\HTTP\Sapi {
            public static function sendResponse(\Sabre\HTTP\ResponseInterface $response)
            {
            }
        };

        $auth = new DAV\Auth\Backend\BasicCallBack(fn ($user, $password) => $user === 'demo' && $password === 'demo');
        $server->addPlugin(new DAV\Auth\Plugin($auth));
        $server->addPlugin(new DAVACL\Plugin());
        $server->addPlugin(new CalDAV\Plugin());

        return $server;
    }
}
