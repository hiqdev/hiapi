<?php
/**
 * HiAPI Yii2 base project for building API
 *
 * @link      https://github.com/hiqdev/hiapi
 * @package   hiapi
 * @license   BSD-3-Clause
 * @copyright Copyright (c) 2017, HiQDev (http://hiqdev.com/)
 */

namespace hiapi\controllers;

use hiqdev\yii\compat\yii;
use yii\helpers\Inflector;

/**
 * @extends \yii\web\Controller<\yii\base\Module>
 */
abstract class BaseController extends \yii\web\Controller
{
    #[\Override]
    public function behaviors()
    {
        return [
            [
                'class' => \hiapi\filters\ContentNegotiator::class,
            ],
        ];
    }

    protected $_actions;

    #[\Override]
    public function actions()
    {
        if ($this->_actions === null) {
            $this->_actions = $this->findActions();
        }

        return $this->_actions;
    }

    public function findActions()
    {
        $actions = [];
        foreach ($this->commands() as $name => $config) {
            $actions[$name] = [
                'class' => CommandAction::class,
                'command' => $config ?: $this->getCommandClass($name),
            ];
        }

        return $actions;
    }

    protected $_scannedCommands;

    public function commands()
    {
        if ($this->_scannedCommands === null) {
            $this->_scannedCommands = $this->scanCommands($this->getCommandNamespace());
        }

        return $this->_scannedCommands;
    }

    public function scanCommands($namespace)
    {
        $dir = yii::getAlias('@' . strtr($namespace, '\\', '/'));
        if (!is_dir($dir)) {
            return [];
        }

        $commands = [];
        $files = scandir($dir);
        foreach ($files as $file) {
            if (str_ends_with($file, 'Command.php')) {
                $command = Inflector::camel2id(substr(basename($file), 0, -11));
                $commands[$command] = '';
            }
        }

        return $commands;
    }

    public function getCommandClass($name)
    {
        return $this->getCommandNamespace() . '\\' . Inflector::id2camel($name) . 'Command';
    }

    protected $_commandNamespace;

    public function getCommandNamespace()
    {
        if ($this->_commandNamespace === null) {
            $this->_commandNamespace = $this->findCommandNamespace();
        }

        return $this->_commandNamespace;
    }

    public function findCommandNamespace()
    {
        $nss = explode('\\', static::class);
        array_pop($nss);
        array_pop($nss);
        array_push($nss, 'commands');
        array_push($nss, $this->id);

        return implode('\\', $nss);
    }

    protected $entityClass;

    public function getEntityClass()
    {
        return $this->entityClass;
    }
}
