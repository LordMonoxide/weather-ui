<?php declare(strict_types = 1);

use Medoo\Medoo;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use Weather\Ui\Sensor;

require __DIR__ . '/../vendor/autoload.php';

date_default_timezone_set('America/Halifax');

$app = AppFactory::create();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true);

$app->get('/', function(Request $request, Response $response, $args) {
  ob_start();
  include(__DIR__ . "/../views/weather.php");
  $output = ob_get_clean();

  $response->getBody()->write($output);
  return $response;
});

$app->get('/power', function(Request $request, Response $response, $args) {
  ob_start();
  include(__DIR__ . "/../views/power.php");
  $output = ob_get_clean();

  $response->getBody()->write($output);
  return $response;
});

$app->run();
