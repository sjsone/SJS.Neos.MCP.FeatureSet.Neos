<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\FeatureSet\Neos\WorkspaceFeatureSet;

use Neos\ContentRepository\Core\SharedModel\Workspace\WorkspaceName;
use Neos\Flow\Annotations as Flow;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use Neos\Neos\Domain\Service\WorkspaceService;
use Neos\Neos\FrontendRouting\SiteDetection\SiteDetectionResult;
use Psr\Log\LoggerInterface;
use SJS\Flow\MCP\Domain\MCP\Tool;
use SJS\Flow\MCP\Domain\MCP\ToolConstructor;
use SJS\Flow\MCP\Domain\MCP\Tool\Annotations;
use SJS\Flow\MCP\Domain\MCP\Tool\Content;
use SJS\Flow\MCP\FeatureSet\FeatureSetInterface;
use SJS\Flow\MCP\JsonSchema\ObjectSchema;
use SJS\Flow\MCP\JsonSchema\StringSchema;


class DeleteWorkspaceTool extends Tool implements ToolConstructor
{
    #[Flow\Inject]
    protected WorkspaceService $workspaceService;

    #[Flow\Inject]
    protected LoggerInterface $logger;

    public function __construct(FeatureSetInterface $featureSet)
    {
        parent::__construct(
            name: 'delete_workspace',
            description: 'Delete a workspace',
            inputSchema: new ObjectSchema(properties: [
                'name' => (new StringSchema(description: "technical name of the workspace to be deleted"))->required(),
            ]),
            annotations: new Annotations(
                title: 'Delete Workspace',
                destructiveHint: true
            ),
            featureSet: $featureSet
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    public function run(ServerContext $serverContext, array $input): Content
    {
        $workspaceName = $this->retrieveName($input);

        $siteDetection = SiteDetectionResult::fromRequest($serverContext->request->getHttpRequest());

        $this->workspaceService->deleteWorkspace(
            $siteDetection->contentRepositoryId,
            WorkspaceName::fromString($workspaceName)
        );

        return Content::structuredWithFallback([
            'status' => 'success',
            'message' => "Workspace '{$workspaceName}' deleted successfully",
        ]);
    }

    /**
     * @param array<string,mixed> $input
     */
    public function retrieveName(array $input): string
    {
        $name = $input["name"];
        return $name;
    }
}
