<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\Neos\FlowFeatureSet;

use Neos\Flow\Annotations as Flow;
use Neos\Flow\Configuration\ConfigurationManager;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Flow\MCP\Domain\MCP\Tool;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\ToolConstructor;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;
use SJS\Flow\MCP\JsonSchema\StringSchema;

class ListConfigurationTreeTool extends Tool implements ToolConstructor
{
    #[Flow\Inject]
    protected ConfigurationManager $configurationManager;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'list_configuration_tree',
            description: 'Returns the merged Flow configuration tree for a given type and optional path. Types: Settings, Routes, Policy, Caches, Objects.',
            inputSchema: new ObjectSchema(
                properties: [
                    'type' => new StringSchema(
                        description: 'Configuration type: Settings, Routes, Policy, Caches, Objects',
                        default: 'Settings'
                    ),
                    'path' => new StringSchema(
                        description: 'Dot-separated configuration path to narrow results, e.g. "Neos.Neos" or "SJS.Neos.MCP.server"'
                    ),
                ]
            ),
            annotations: new Annotations(
                title: 'List Configuration Tree',
                readOnlyHint: true
            ),
            featureSet: $featureSet
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    public function run(ServerContext $serverContext, array $input): Content
    {
        $type = $input['type'] ?? ConfigurationManager::CONFIGURATION_TYPE_SETTINGS;
        $path = $input['path'] ?? null;

        $availableTypes = $this->configurationManager->getAvailableConfigurationTypes();

        if (!\in_array($type, $availableTypes, true)) {
            return Content::text(
                "Unknown configuration type '{$type}'. Available types: " . \implode(', ', $availableTypes)
            );
        }

        $configuration = $this->configurationManager->getConfiguration($type, $path);

        if ($configuration === null) {
            return Content::text("No configuration found for type '{$type}'" . ($path ? " at path '{$path}'" : '') . '.');
        }

        if (\is_array($configuration)) {
            $result = array_is_list($configuration) ? ['_items' => $configuration] : $configuration;
        } else {
            $result = ['_value' => $configuration];
        }

        return Content::structuredWithFallback($result);
    }
}
