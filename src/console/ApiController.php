<?php
/**
 * HiAPI Yii2 base project for building API
 *
 * @link      https://github.com/hiqdev/hiapi
 * @package   hiapi
 * @license   BSD-3-Clause
 * @copyright Copyright (c) 2017, HiQDev (http://hiqdev.com/)
 */

namespace hiapi\console;

use hiapi\bus\ApiCommandsBusInterface;
use yii\base\Module;
use yii\console\Controller;
use yii\helpers\Inflector;

/**
 * Class ApiController
 *
 * @author Andrii Vasyliev <sol@hiqdev.com>
 *
 * @extends Controller<Module>
 */
class ApiController extends Controller
{

    public function __construct(
        string $id,
        Module $module,
        private readonly ApiCommandsBusInterface $autoBus,
        array $config = []
    ) {
        parent::__construct($id, $module, $config);
    }

    #[\Override]
    public function runAction($id, $params = [])
    {
        $args = [$params[0], $params['_aliases'] ?? []];

        return \yii\base\Controller::runAction($id, $args);
    }

    public function actionCommand($route, $args)
    {
        [$resource, $action] = explode('/', (string) $route, 2);
        $result = $this->autoBus->runCommand($this->buildCommandName($resource, $action), $args);

        echo print_r($result, true);
    }

    private function buildCommandName($resource, $action)
    {
        return $resource . ucfirst(Inflector::id2camel($action));
    }
}
