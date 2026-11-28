<?php


namespace hiapi\endpoints\Module\InOutControl;

use hiapi\endpoints\EndpointConfiguration;
use hiapi\endpoints\EndpointConfigurationInterface;
use hiapi\endpoints\Exception\EndpointBuildingException;

/**
 * Trait InOutControlBuilderTrait
 *
 * @author Dmytro Naumenko <d.naumenko.a@gmail.com>
 */
trait InOutControlBuilderTrait
{
    /**
     * @psalm-var class-string|object
     */
    protected $take;

    /**
     * @psalm-var class-string|object
     */
    protected $return;

    /**
     * @psalm-var boolean
     */
    protected $returnIsNullable = false;

    /**
     * @psalm-param class-string|object $classNameOrObject
     * @return $this
     */
    public function take($classNameOrObject): self
    {
        $this->take = $classNameOrObject;

        return $this;
    }

    /**
     * @psalm-param class-string|object $classNameOrObject
     * @return $this
     */
    public function return($classNameOrObject): self
    {
        $this->return = $classNameOrObject;

        return $this;
    }

    /**
     * @psalm-param class-string|object $classNameOrObject
     * @return $this
     */
    public function returnNullable($classNameOrObject): self
    {
        $this->return($classNameOrObject);
        $this->returnIsNullable = true;

        return $this;
    }

    /**
     * @param EndpointConfigurationInterface $config
     * @return $this
     * @throws EndpointBuildingException
     */
    protected function buildInOutParameters(EndpointConfigurationInterface $config)
    {
        if (empty($this->take) || empty($this->return)) {
            // TODO: think how to include command name in the exception text
            throw EndpointBuildingException::fromBuilder('Both input and output MUST be specified', $this);
        }
        $config->set('inputType', $this->take);
        $config->set('returnType', $this->return);
        $config->set('returnIsNullable', $this->returnIsNullable);

        return $this;
    }
}
